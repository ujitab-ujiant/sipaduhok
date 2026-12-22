package flusher

import (
	"bytes"
	"context"
	"encoding/json"
	"fmt"
	"io"
	"net/http"
	"strconv"
	"sync"
	"time"

	"sipaduhok/cbt-engine/internal/auth"
	"sipaduhok/cbt-engine/internal/buffer"
)

type Flusher struct {
	store    *buffer.Store
	client   *http.Client
	url      string
	secret   string
	interval time.Duration
	flushMu  sync.Mutex
}

func New(store *buffer.Store, url, secret string, interval, timeout time.Duration) *Flusher {
	return &Flusher{
		store: store,
		client: &http.Client{
			Timeout: timeout,
		},
		url:      url,
		secret:   secret,
		interval: interval,
	}
}

func (f *Flusher) Run(ctx context.Context) {
	ticker := time.NewTicker(f.interval)
	defer ticker.Stop()

	for {
		select {
		case <-ctx.Done():
			return
		case <-ticker.C:
			_, _ = f.FlushNow(ctx)
		}
	}
}

func (f *Flusher) FlushNow(ctx context.Context) (int, error) {
	f.flushMu.Lock()
	defer f.flushMu.Unlock()

	payload := f.store.DrainSnapshot()
	if payload.IsEmpty() {
		return 0, nil
	}

	raw, err := json.Marshal(payload)
	if err != nil {
		f.store.Requeue(payload)
		f.store.RecordFlushError()
		return 0, err
	}

	ts := time.Now().Unix()
	sig := auth.SignCallback(ts, raw, f.secret)

	req, err := http.NewRequestWithContext(ctx, http.MethodPost, f.url, bytes.NewReader(raw))
	if err != nil {
		f.store.Requeue(payload)
		f.store.RecordFlushError()
		return 0, err
	}
	req.Header.Set("Content-Type", "application/json")
	req.Header.Set("Accept", "application/json")
	req.Header.Set("X-CBT-Timestamp", strconv.FormatInt(ts, 10))
	req.Header.Set("X-CBT-Signature", sig)

	resp, err := f.client.Do(req)
	if err != nil {
		f.store.Requeue(payload)
		f.store.RecordFlushError()
		return 0, err
	}
	defer resp.Body.Close()
	_, _ = io.Copy(io.Discard, io.LimitReader(resp.Body, 4096))

	if resp.StatusCode < 200 || resp.StatusCode >= 300 {
		f.store.Requeue(payload)
		f.store.RecordFlushError()
		return 0, fmt.Errorf("laravel flush returned HTTP %d", resp.StatusCode)
	}

	total := len(payload.Answers) + len(payload.Statuses) + len(payload.Sessions) + len(payload.Events)
	f.store.RecordFlushed(int64(total))
	return total, nil
}
