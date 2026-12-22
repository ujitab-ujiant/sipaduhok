package config

import (
	"fmt"
	"os"
	"strconv"
	"strings"
	"time"
)

type Config struct {
	Addr             string
	Secret           string
	LaravelFlushURL  string
	FlushInterval    time.Duration
	FlushTimeout     time.Duration
	AllowedOrigin    string
	MaxBodyBytes     int64
	MaxReqPerMinute  int
}

func Load() (Config, error) {
	cfg := Config{
		Addr:            envOr("CBT_ENGINE_ADDR", ":8090"),
		Secret:          strings.TrimSpace(os.Getenv("CBT_ENGINE_SECRET")),
		LaravelFlushURL: envOr("CBT_LARAVEL_FLUSH_URL", "http://127.0.0.1:8000/internal/cbt/batch-flush"),
		FlushInterval:   time.Duration(envInt("CBT_FLUSH_INTERVAL_MS", 2000)) * time.Millisecond,
		FlushTimeout:    time.Duration(envInt("CBT_FLUSH_TIMEOUT_MS", 5000)) * time.Millisecond,
		AllowedOrigin:   strings.TrimSpace(os.Getenv("CBT_ALLOWED_ORIGIN")),
		MaxBodyBytes:    int64(envInt("CBT_MAX_BODY_BYTES", 65536)),
		MaxReqPerMinute: envInt("CBT_RATE_LIMIT_PER_MINUTE", 120),
	}

	if len(cfg.Secret) < 16 {
		return Config{}, fmt.Errorf("CBT_ENGINE_SECRET must be set and at least 16 characters long")
	}
	if cfg.FlushInterval < 250*time.Millisecond {
		cfg.FlushInterval = 250 * time.Millisecond
	}
	if cfg.FlushTimeout < time.Second {
		cfg.FlushTimeout = time.Second
	}
	if cfg.MaxBodyBytes < 1024 {
		cfg.MaxBodyBytes = 65536
	}
	if cfg.MaxReqPerMinute < 10 {
		cfg.MaxReqPerMinute = 120
	}

	return cfg, nil
}

func envOr(key, fallback string) string {
	if val := strings.TrimSpace(os.Getenv(key)); val != "" {
		return val
	}
	return fallback
}

func envInt(key string, fallback int) int {
	val := strings.TrimSpace(os.Getenv(key))
	if val == "" {
		return fallback
	}
	n, err := strconv.Atoi(val)
	if err != nil {
		return fallback
	}
	return n
}
