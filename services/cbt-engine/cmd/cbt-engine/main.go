package main

import (
	"context"
	"errors"
	"log"
	"net/http"
	"os"
	"os/signal"
	"syscall"
	"time"

	"sipaduhok/cbt-engine/internal/buffer"
	"sipaduhok/cbt-engine/internal/config"
	"sipaduhok/cbt-engine/internal/flusher"
	"sipaduhok/cbt-engine/internal/hub"
	"sipaduhok/cbt-engine/internal/server"
)

func main() {
	cfg, err := config.Load()
	if err != nil {
		log.Fatalf("cbt-engine config error: %v", err)
	}

	store := buffer.NewStore()
	h := hub.New()
	f := flusher.New(store, cfg.LaravelFlushURL, cfg.Secret, cfg.FlushInterval, cfg.FlushTimeout)
	srv := server.New(cfg, store, h, f)

	httpServer := &http.Server{
		Addr:              cfg.Addr,
		Handler:           srv.Handler(),
		ReadHeaderTimeout: 5 * time.Second,
		ReadTimeout:       15 * time.Second,
		IdleTimeout:       60 * time.Second,
		// WriteTimeout is intentionally 0 so long-lived SSE streams stay open.
	}

	ctx, stop := signal.NotifyContext(context.Background(), os.Interrupt, syscall.SIGTERM)
	defer stop()

	go f.Run(ctx)

	go func() {
		log.Printf("sipaduhok cbt-engine listening on %s (flush every %s -> %s)", cfg.Addr, cfg.FlushInterval, cfg.LaravelFlushURL)
		if err := httpServer.ListenAndServe(); err != nil && !errors.Is(err, http.ErrServerClosed) {
			log.Fatalf("http server error: %v", err)
		}
	}()

	<-ctx.Done()
	log.Println("shutdown signal received; draining SSE streams and flushing buffered CBT state...")

	h.CloseAll()

	shutdownCtx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
	defer cancel()

	if err := httpServer.Shutdown(shutdownCtx); err != nil {
		log.Printf("http shutdown error: %v", err)
	}
	if flushed, err := f.FlushNow(shutdownCtx); err != nil {
		log.Printf("final flush error: %v", err)
	} else {
		log.Printf("final flush complete (%d entries committed)", flushed)
	}
}
