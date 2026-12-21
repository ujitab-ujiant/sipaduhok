package server

import (
	"bufio"
	"bytes"
	"context"
	"encoding/json"
	"io"
	"net/http"
	"net/http/httptest"
	"strconv"
	"strings"
	"sync"
	"sync/atomic"
	"testing"
	"time"

	"sipaduhok/cbt-engine/internal/auth"
	"sipaduhok/cbt-engine/internal/buffer"
	"sipaduhok/cbt-engine/internal/config"
	"sipaduhok/cbt-engine/internal/flusher"
	"sipaduhok/cbt-engine/internal/hub"
)

const testSecret = "super-secret-cbt-key-32-bytes-ok!"

func newTestEnv(t *testing.T, flushHandler http.HandlerFunc) (*Server, *buffer.Store, *hub.Hub, *flusher.Flusher, *httptest.Server) {
	t.Helper()
	laravel := httptest.NewServer(flushHandler)
	t.Cleanup(laravel.Close)

	cfg := config.Config{
		Addr:            ":0",
		Secret:          testSecret,
		LaravelFlushURL: laravel.URL,
		FlushInterval:   5 * time.Second,
		FlushTimeout:    3 * time.Second,
		MaxBodyBytes:    65536,
		MaxReqPerMinute: 120,
	}
	store := buffer.NewStore()
	h := hub.New()
	f := flusher.New(store, cfg.LaravelFlushURL, cfg.Secret, cfg.FlushInterval, cfg.FlushTimeout)
	srv := New(cfg, store, h, f)
	return srv, store, h, f, laravel
}

func TestAutosaveValidationAndBatchFlushHMAC(t *testing.T) {
	var received atomic.Int64
	var lastPayload buffer.BatchPayload

	srv, store, _, f, _ := newTestEnv(t, func(w http.ResponseWriter, r *http.Request) {
		raw, _ := io.ReadAll(r.Body)
		tsHeader := r.Header.Get("X-CBT-Timestamp")
		sigHeader := r.Header.Get("X-CBT-Signature")
		ts, err := strconv.ParseInt(tsHeader, 10, 64)
		if err != nil {
			t.Errorf("invalid timestamp header: %q", tsHeader)
			w.WriteHeader(http.StatusUnauthorized)
			return
		}
		if expected := auth.SignCallback(ts, raw, testSecret); sigHeader != expected {
			t.Errorf("signature mismatch: got %q want %q", sigHeader, expected)
			w.WriteHeader(http.StatusUnauthorized)
			return
		}
		if err := json.Unmarshal(raw, &lastPayload); err != nil {
			t.Errorf("invalid batch json: %v", err)
			w.WriteHeader(http.StatusBadRequest)
			return
		}
		received.Add(int64(len(lastPayload.Answers)))
		w.WriteHeader(http.StatusOK)
	})

	now := time.Now()
	studentToken, err := auth.Sign(auth.Claims{
		Role:         "student",
		UjianID:      1,
		UjianSiswaID: 10,
		SiswaID:      99,
		ValidSoalIDs: []int64{101, 102},
		DeadlineUnix: now.Add(30 * time.Minute).Unix(),
		IssuedAt:     now.Unix(),
		ExpiresAt:    now.Add(45 * time.Minute).Unix(),
	}, testSecret)
	if err != nil {
		t.Fatal(err)
	}

	expiredDeadlineToken, _ := auth.Sign(auth.Claims{
		Role:         "student",
		UjianID:      1,
		UjianSiswaID: 11,
		SiswaID:      100,
		ValidSoalIDs: []int64{101},
		DeadlineUnix: now.Add(-5 * time.Second).Unix(),
		IssuedAt:     now.Add(-60 * time.Minute).Unix(),
		ExpiresAt:    now.Add(15 * time.Minute).Unix(),
	}, testSecret)

	// 1. Unauthorized rejected
	req := httptest.NewRequest(http.MethodPost, "/api/cbt/v1/autosave", strings.NewReader(`{"soal_id":101,"jawaban":"A"}`))
	rec := httptest.NewRecorder()
	srv.Handler().ServeHTTP(rec, req)
	if rec.Code != http.StatusUnauthorized {
		t.Fatalf("expected 401, got %d", rec.Code)
	}

	// 2. Foreign soal_id rejected
	req = httptest.NewRequest(http.MethodPost, "/api/cbt/v1/autosave", strings.NewReader(`{"soal_id":999,"jawaban":"A"}`))
	req.Header.Set("Authorization", "Bearer "+studentToken)
	rec = httptest.NewRecorder()
	srv.Handler().ServeHTTP(rec, req)
	if rec.Code != http.StatusNotFound {
		t.Fatalf("expected 404 for foreign soal_id, got %d", rec.Code)
	}

	// 3. Past deadline rejected with time_up
	req = httptest.NewRequest(http.MethodPost, "/api/cbt/v1/autosave", strings.NewReader(`{"soal_id":101,"jawaban":"A"}`))
	req.Header.Set("Authorization", "Bearer "+expiredDeadlineToken)
	rec = httptest.NewRecorder()
	srv.Handler().ServeHTTP(rec, req)
	if rec.Code != http.StatusForbidden || !strings.Contains(rec.Body.String(), `"time_up":true`) {
		t.Fatalf("expected 403 time_up, got %d %s", rec.Code, rec.Body.String())
	}

	// 4. Valid autosave (twice on same soal coalesces to latest answer)
	for _, ans := range []string{"A", "C"} {
		body, _ := json.Marshal(map[string]any{"soal_id": 101, "jawaban": ans, "nomor_soal": 1})
		req = httptest.NewRequest(http.MethodPost, "/api/cbt/v1/autosave", bytes.NewReader(body))
		req.Header.Set("Authorization", "Bearer "+studentToken)
		rec = httptest.NewRecorder()
		srv.Handler().ServeHTTP(rec, req)
		if rec.Code != http.StatusOK {
			t.Fatalf("expected 200, got %d %s", rec.Code, rec.Body.String())
		}
	}

	if store.Metrics().BufferedAnswers != 1 {
		t.Fatalf("expected coalesced buffered_answers=1, got %d", store.Metrics().BufferedAnswers)
	}

	if _, err := f.FlushNow(context.Background()); err != nil {
		t.Fatalf("FlushNow failed: %v", err)
	}
	if received.Load() != 1 || lastPayload.Answers[0].Jawaban != "C" {
		t.Fatalf("expected flushed answer C, got count=%d payload=%+v", received.Load(), lastPayload.Answers)
	}
}

func TestRequeuePreservesNewerAnswerOnFlushFailure(t *testing.T) {
	store := buffer.NewStore()
	failed := buffer.BatchPayload{
		Answers: []buffer.AnswerEntry{
			{UjianSiswaID: 1, SoalID: 101, Jawaban: "OLD", UpdatedAtUnix: 100},
			{UjianSiswaID: 2, SoalID: 101, Jawaban: "KEEP", UpdatedAtUnix: 100},
		},
	}
	store.PutAnswer(buffer.AnswerEntry{UjianSiswaID: 1, SoalID: 101, Jawaban: "NEW", UpdatedAtUnix: 200})
	store.Requeue(failed)

	snap := store.DrainSnapshot()
	if len(snap.Answers) != 2 {
		t.Fatalf("expected 2 answers, got %d", len(snap.Answers))
	}
	for _, a := range snap.Answers {
		if a.UjianSiswaID == 1 && a.Jawaban != "NEW" {
			t.Fatalf("expected newer answer preserved, got %q", a.Jawaban)
		}
		if a.UjianSiswaID == 2 && a.Jawaban != "KEEP" {
			t.Fatalf("expected failed answer restored, got %q", a.Jawaban)
		}
	}
}

func TestProctorSSEStreamReceivesStudentEvent(t *testing.T) {
	srv, _, _, _, _ := newTestEnv(t, func(w http.ResponseWriter, r *http.Request) {
		w.WriteHeader(http.StatusOK)
	})
	ts := httptest.NewServer(srv.Handler())
	defer ts.Close()

	now := time.Now()
	proctorToken, _ := auth.Sign(auth.Claims{
		Role:      "proctor",
		UjianID:   55,
		GuruID:    3,
		IssuedAt:  now.Unix(),
		ExpiresAt: now.Add(time.Hour).Unix(),
	}, testSecret)
	studentToken, _ := auth.Sign(auth.Claims{
		Role:         "student",
		UjianID:      55,
		UjianSiswaID: 500,
		SiswaID:      77,
		ValidSoalIDs: []int64{301},
		DeadlineUnix: now.Add(time.Hour).Unix(),
		IssuedAt:     now.Unix(),
		ExpiresAt:    now.Add(time.Hour).Unix(),
	}, testSecret)

	ctx, cancel := context.WithTimeout(context.Background(), 3*time.Second)
	defer cancel()

	sseReq, _ := http.NewRequestWithContext(ctx, http.MethodGet, ts.URL+"/api/cbt/v1/proctor/stream?token="+proctorToken, nil)
	sseResp, err := http.DefaultClient.Do(sseReq)
	if err != nil {
		t.Fatalf("SSE connect failed: %v", err)
	}
	defer sseResp.Body.Close()

	reader := bufio.NewReader(sseResp.Body)
	// Read initial connected event
	if line, err := reader.ReadString('\n'); err != nil || !strings.Contains(line, "connected") {
		t.Fatalf("expected connected event, got %q err=%v", line, err)
	}
	_, _ = reader.ReadString('\n')
	_, _ = reader.ReadString('\n')

	// Trigger student focus_lost event
	req := httptest.NewRequest(http.MethodPost, "/api/cbt/v1/monitoring", strings.NewReader(`{"event_type":"focus_lost","current_soal_id":301,"current_nomor_soal":1}`))
	req.Header.Set("Authorization", "Bearer "+studentToken)
	rec := httptest.NewRecorder()
	srv.Handler().ServeHTTP(rec, req)
	if rec.Code != http.StatusOK {
		t.Fatalf("monitoring returned %d", rec.Code)
	}

	evLine, err := reader.ReadString('\n')
	if err != nil || !strings.Contains(evLine, "event: update") {
		t.Fatalf("expected update event, got %q err=%v", evLine, err)
	}
	dataLine, err := reader.ReadString('\n')
	if err != nil || !strings.Contains(dataLine, `"focus_lost"`) {
		t.Fatalf("expected focus_lost payload, got %q err=%v", dataLine, err)
	}
}

func TestConcurrent1000StudentsAutosaveAndFlush(t *testing.T) {
	var flushedAnswers atomic.Int64
	srv, _, _, f, _ := newTestEnv(t, func(w http.ResponseWriter, r *http.Request) {
		var payload buffer.BatchPayload
		if err := json.NewDecoder(r.Body).Decode(&payload); err != nil {
			t.Errorf("decode error: %v", err)
			w.WriteHeader(http.StatusBadRequest)
			return
		}
		flushedAnswers.Add(int64(len(payload.Answers)))
		w.WriteHeader(http.StatusOK)
	})

	const students = 1000
	now := time.Now()
	tokens := make([]string, students)
	for i := 0; i < students; i++ {
		tok, _ := auth.Sign(auth.Claims{
			Role:         "student",
			UjianID:      9,
			UjianSiswaID: int64(1000 + i),
			SiswaID:      int64(i + 1),
			ValidSoalIDs: []int64{101},
			DeadlineUnix: now.Add(time.Hour).Unix(),
			IssuedAt:     now.Unix(),
			ExpiresAt:    now.Add(time.Hour).Unix(),
		}, testSecret)
		tokens[i] = tok
	}

	start := time.Now()
	var wg sync.WaitGroup
	wg.Add(students)
	for i := 0; i < students; i++ {
		go func(idx int) {
			defer wg.Done()
			req := httptest.NewRequest(http.MethodPost, "/api/cbt/v1/autosave", strings.NewReader(`{"soal_id":101,"jawaban":"B","nomor_soal":1}`))
			req.Header.Set("Authorization", "Bearer "+tokens[idx])
			rec := httptest.NewRecorder()
			srv.Handler().ServeHTTP(rec, req)
			if rec.Code != http.StatusOK {
				t.Errorf("student %d got status %d", idx, rec.Code)
			}
		}(i)
	}
	wg.Wait()
	elapsed := time.Since(start)

	if _, err := f.FlushNow(context.Background()); err != nil {
		t.Fatalf("flush error: %v", err)
	}
	if flushedAnswers.Load() != students {
		t.Fatalf("expected %d flushed answers, got %d", students, flushedAnswers.Load())
	}
	t.Logf("1,000 concurrent student autosaves + single batch flush completed in %s (0 lost)", elapsed)
}
