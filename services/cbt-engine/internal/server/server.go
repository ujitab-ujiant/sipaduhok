package server

import (
	"context"
	"encoding/json"
	"errors"
	"fmt"
	"io"
	"net"
	"net/http"
	"strings"
	"sync"
	"time"
	"unicode/utf8"

	"sipaduhok/cbt-engine/internal/auth"
	"sipaduhok/cbt-engine/internal/buffer"
	"sipaduhok/cbt-engine/internal/config"
	"sipaduhok/cbt-engine/internal/flusher"
	"sipaduhok/cbt-engine/internal/hub"
)

const maxAnswerRunes = 50000

type Server struct {
	cfg     config.Config
	store   *buffer.Store
	hub     *hub.Hub
	flusher *flusher.Flusher
	limiter *sessionLimiter
	mux     *http.ServeMux
	nowFn   func() time.Time
}

func New(cfg config.Config, store *buffer.Store, h *hub.Hub, f *flusher.Flusher) *Server {
	s := &Server{
		cfg:     cfg,
		store:   store,
		hub:     h,
		flusher: f,
		limiter: newSessionLimiter(cfg.MaxReqPerMinute),
		mux:     http.NewServeMux(),
		nowFn:   time.Now,
	}

	s.mux.HandleFunc("GET /api/cbt/v1/health", s.handleHealth)
	s.mux.HandleFunc("POST /api/cbt/v1/autosave", s.handleAutosave)
	s.mux.HandleFunc("POST /api/cbt/v1/monitoring", s.handleMonitoring)
	s.mux.HandleFunc("POST /api/cbt/v1/flush", s.handleFlush)
	s.mux.HandleFunc("GET /api/cbt/v1/proctor/stream", s.handleProctorStream)
	s.mux.HandleFunc("OPTIONS /api/cbt/", s.handlePreflight)

	return s
}

func (s *Server) Handler() http.Handler {
	return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		w.Header().Set("X-Content-Type-Options", "nosniff")
		w.Header().Set("Cache-Control", "no-store")
		s.applyCORS(w, r)
		if r.Method == http.MethodOptions {
			w.WriteHeader(http.StatusNoContent)
			return
		}
		s.mux.ServeHTTP(w, r)
	})
}

func (s *Server) applyCORS(w http.ResponseWriter, r *http.Request) {
	if s.cfg.AllowedOrigin == "" {
		return
	}
	origin := r.Header.Get("Origin")
	if origin != "" && (s.cfg.AllowedOrigin == origin) {
		w.Header().Set("Access-Control-Allow-Origin", origin)
		w.Header().Set("Vary", "Origin")
		w.Header().Set("Access-Control-Allow-Headers", "Authorization, Content-Type, Accept")
		w.Header().Set("Access-Control-Allow-Methods", "GET, POST, OPTIONS")
	}
}

func (s *Server) handlePreflight(w http.ResponseWriter, r *http.Request) {
	w.WriteHeader(http.StatusNoContent)
}

func (s *Server) handleHealth(w http.ResponseWriter, r *http.Request) {
	writeJSON(w, http.StatusOK, map[string]any{
		"status":  "ok",
		"service": "cbt-engine",
		"metrics": map[string]any{
			"store":              s.store.Metrics(),
			"active_subscribers": s.hub.ActiveSubscribers(),
		},
	})
}

type autosaveRequest struct {
	SoalID    int64  `json:"soal_id"`
	Jawaban   string `json:"jawaban"`
	NomorSoal int    `json:"nomor_soal"`
}

func (s *Server) handleAutosave(w http.ResponseWriter, r *http.Request) {
	now := s.nowFn()
	claims, err := s.authenticate(r, "student", now)
	if err != nil {
		writeJSON(w, http.StatusUnauthorized, map[string]any{"success": false, "message": err.Error()})
		return
	}
	if claims.IsPastDeadline(now) {
		writeJSON(w, http.StatusForbidden, map[string]any{"success": false, "time_up": true, "message": "Waktu ujian sudah habis"})
		return
	}
	if !s.limiter.Allow(claims.UjianSiswaID, now) {
		writeJSON(w, http.StatusTooManyRequests, map[string]any{"success": false, "message": "Terlalu banyak permintaan"})
		return
	}

	var req autosaveRequest
	if err := s.decodeJSON(w, r, &req); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "message": "Payload tidak valid"})
		return
	}
	if req.SoalID <= 0 || !claims.HasSoal(req.SoalID) {
		writeJSON(w, http.StatusNotFound, map[string]any{"success": false, "message": "Soal tidak valid"})
		return
	}
	if utf8.RuneCountInString(req.Jawaban) > maxAnswerRunes {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{"success": false, "message": "Jawaban melebihi batas maksimal"})
		return
	}

	unixNow := now.Unix()
	jawaban := req.Jawaban
	if strings.TrimSpace(jawaban) == "" {
		jawaban = "-"
	}

	s.store.PutAnswer(buffer.AnswerEntry{
		UjianSiswaID:  claims.UjianSiswaID,
		SoalID:        req.SoalID,
		Jawaban:       jawaban,
		UpdatedAtUnix: unixNow,
	})
	s.store.PutStatus(buffer.SoalStatusEntry{
		UjianSiswaID:  claims.UjianSiswaID,
		SoalID:        req.SoalID,
		NomorSoal:     req.NomorSoal,
		IsVisited:     true,
		IsAnswered:    isJawabanTerisi(req.Jawaban),
		UpdatedAtUnix: unixNow,
	})
	s.store.PutSession(buffer.SessionHeartbeat{
		UjianSiswaID:      claims.UjianSiswaID,
		CurrentSoalID:     req.SoalID,
		CurrentNomorSoal:  req.NomorSoal,
		LastActivityUnix:  unixNow,
		LastHeartbeatUnix: unixNow,
	})

	s.hub.Publish(claims.UjianID, hub.Event{
		Type:          "answer_saved",
		UjianID:       claims.UjianID,
		UjianSiswaID:  claims.UjianSiswaID,
		SiswaID:       claims.SiswaID,
		CurrentSoalID: req.SoalID,
		CurrentNomor:  req.NomorSoal,
		EventType:     "answer_saved",
		TimestampUnix: unixNow,
	})

	writeJSON(w, http.StatusOK, map[string]any{
		"success":     true,
		"buffered":    true,
		"server_time": unixNow,
	})
}

type monitoringStatusInput struct {
	SoalID     int64 `json:"soal_id"`
	NomorSoal  int   `json:"nomor_soal"`
	IsVisited  bool  `json:"is_visited"`
	IsAnswered bool  `json:"is_answered"`
	IsDoubt    bool  `json:"is_doubt"`
}

type monitoringRequest struct {
	EventType        string                  `json:"event_type"`
	CurrentSoalID    *int64                  `json:"current_soal_id"`
	CurrentNomorSoal int                     `json:"current_nomor_soal"`
	Statuses         []monitoringStatusInput `json:"statuses"`
	Metadata         map[string]any          `json:"metadata"`
}

var allowedMonitoringEvents = map[string]bool{
	"heartbeat":       true,
	"question_opened": true,
	"answer_saved":    true,
	"doubt_updated":   true,
	"focus_lost":      true,
	"focus_returned":  true,
}

func (s *Server) handleMonitoring(w http.ResponseWriter, r *http.Request) {
	now := s.nowFn()
	claims, err := s.authenticate(r, "student", now)
	if err != nil {
		writeJSON(w, http.StatusUnauthorized, map[string]any{"success": false, "message": err.Error()})
		return
	}
	if claims.IsPastDeadline(now) {
		writeJSON(w, http.StatusForbidden, map[string]any{"success": false, "time_up": true, "message": "Waktu ujian sudah habis"})
		return
	}
	if !s.limiter.Allow(claims.UjianSiswaID, now) {
		writeJSON(w, http.StatusTooManyRequests, map[string]any{"success": false, "message": "Terlalu banyak permintaan"})
		return
	}

	var req monitoringRequest
	if err := s.decodeJSON(w, r, &req); err != nil {
		writeJSON(w, http.StatusBadRequest, map[string]any{"success": false, "message": "Payload tidak valid"})
		return
	}
	if !allowedMonitoringEvents[req.EventType] {
		writeJSON(w, http.StatusUnprocessableEntity, map[string]any{"success": false, "message": "event_type tidak valid"})
		return
	}

	unixNow := now.Unix()
	var currentSoalID int64
	if req.CurrentSoalID != nil && claims.HasSoal(*req.CurrentSoalID) {
		currentSoalID = *req.CurrentSoalID
	}

	for _, st := range req.Statuses {
		if !claims.HasSoal(st.SoalID) {
			continue
		}
		isVisited := st.IsVisited || (currentSoalID > 0 && st.SoalID == currentSoalID)
		nomor := st.NomorSoal
		if nomor <= 0 && st.SoalID == currentSoalID {
			nomor = req.CurrentNomorSoal
		}
		s.store.PutStatus(buffer.SoalStatusEntry{
			UjianSiswaID:  claims.UjianSiswaID,
			SoalID:        st.SoalID,
			NomorSoal:     nomor,
			IsVisited:     isVisited,
			IsAnswered:    st.IsAnswered,
			IsDoubt:       st.IsDoubt,
			UpdatedAtUnix: unixNow,
		})
	}

	hb := buffer.SessionHeartbeat{
		UjianSiswaID:     claims.UjianSiswaID,
		CurrentSoalID:    currentSoalID,
		CurrentNomorSoal: req.CurrentNomorSoal,
		LastActivityUnix: unixNow,
	}
	if req.EventType == "heartbeat" {
		hb.LastHeartbeatUnix = unixNow
	}
	s.store.PutSession(hb)

	if req.EventType == "focus_lost" || req.EventType == "focus_returned" || req.EventType == "question_opened" || req.EventType == "doubt_updated" {
		meta := req.Metadata
		if meta == nil {
			meta = map[string]any{}
		}
		if req.CurrentNomorSoal > 0 {
			meta["nomor_soal"] = req.CurrentNomorSoal
		}
		s.store.AppendEvent(buffer.ProctorLogEntry{
			UjianSiswaID:   claims.UjianSiswaID,
			EventType:      req.EventType,
			Metadata:       meta,
			IPAddress:      clientIP(r),
			UserAgent:      truncate(r.UserAgent(), 500),
			OccurredAtUnix: unixNow,
		})
	}

	s.hub.Publish(claims.UjianID, hub.Event{
		Type:          "monitoring",
		UjianID:       claims.UjianID,
		UjianSiswaID:  claims.UjianSiswaID,
		SiswaID:       claims.SiswaID,
		CurrentSoalID: currentSoalID,
		CurrentNomor:  req.CurrentNomorSoal,
		EventType:     req.EventType,
		TimestampUnix: unixNow,
	})

	writeJSON(w, http.StatusOK, map[string]any{
		"success":    true,
		"monitoring": true,
		"buffered":   true,
	})
}

func (s *Server) handleFlush(w http.ResponseWriter, r *http.Request) {
	now := s.nowFn()
	if _, err := s.authenticate(r, "student", now); err != nil {
		writeJSON(w, http.StatusUnauthorized, map[string]any{"success": false, "message": err.Error()})
		return
	}

	ctx, cancel := context.WithTimeout(r.Context(), s.cfg.FlushTimeout)
	defer cancel()

	flushed, err := s.flusher.FlushNow(ctx)
	if err != nil {
		writeJSON(w, http.StatusBadGateway, map[string]any{
			"success": false,
			"message": "Flush sementara gagal, data tetap tersimpan di buffer",
		})
		return
	}

	writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"flushed": flushed,
	})
}

func (s *Server) handleProctorStream(w http.ResponseWriter, r *http.Request) {
	now := s.nowFn()
	claims, err := s.authenticate(r, "proctor", now)
	if err != nil {
		writeJSON(w, http.StatusUnauthorized, map[string]any{"success": false, "message": err.Error()})
		return
	}

	rc := http.NewResponseController(w)
	_ = rc.SetWriteDeadline(time.Time{})

	flusher, ok := w.(http.Flusher)
	if !ok {
		writeJSON(w, http.StatusInternalServerError, map[string]any{"success": false, "message": "Streaming tidak didukung"})
		return
	}

	w.Header().Set("Content-Type", "text/event-stream")
	w.Header().Set("Cache-Control", "no-cache")
	w.Header().Set("Connection", "keep-alive")
	w.Header().Set("X-Accel-Buffering", "no")

	ch, unsubscribe := s.hub.Subscribe(claims.UjianID)
	defer unsubscribe()

	_, _ = fmt.Fprintf(w, "event: connected\ndata: {\"ujian_id\":%d}\n\n", claims.UjianID)
	flusher.Flush()

	ping := time.NewTicker(20 * time.Second)
	defer ping.Stop()

	ctx := r.Context()
	for {
		select {
		case <-ctx.Done():
			return
		case <-ping.C:
			_, _ = w.Write([]byte(": ping\n\n"))
			flusher.Flush()
		case evt, open := <-ch:
			if !open {
				return
			}
			raw, err := json.Marshal(evt)
			if err != nil {
				continue
			}
			_, _ = fmt.Fprintf(w, "event: update\ndata: %s\n\n", raw)
			flusher.Flush()
		}
	}
}

func (s *Server) authenticate(r *http.Request, requiredRole string, now time.Time) (*auth.Claims, error) {
	token := ""
	authHeader := strings.TrimSpace(r.Header.Get("Authorization"))
	if strings.HasPrefix(strings.ToLower(authHeader), "bearer ") {
		token = strings.TrimSpace(authHeader[7:])
	} else if requiredRole == "proctor" {
		// Browser EventSource cannot attach custom Authorization headers.
		token = strings.TrimSpace(r.URL.Query().Get("token"))
	}

	if token == "" {
		return nil, errors.New("token tidak ditemukan")
	}

	claims, err := auth.Verify(token, s.cfg.Secret, now)
	if err != nil {
		return nil, errors.New("token tidak valid atau kedaluwarsa")
	}
	if claims.Role != requiredRole {
		return nil, errors.New("role token tidak sesuai")
	}
	if requiredRole == "student" && (claims.UjianSiswaID <= 0 || claims.UjianID <= 0) {
		return nil, errors.New("klaim sesi siswa tidak lengkap")
	}
	if requiredRole == "proctor" && claims.UjianID <= 0 {
		return nil, errors.New("klaim pengawas tidak lengkap")
	}
	return claims, nil
}

func (s *Server) decodeJSON(w http.ResponseWriter, r *http.Request, dst any) error {
	limited := http.MaxBytesReader(w, r.Body, s.cfg.MaxBodyBytes)
	defer limited.Close()
	dec := json.NewDecoder(limited)
	if err := dec.Decode(dst); err != nil {
		return err
	}
	if err := dec.Decode(&struct{}{}); err != io.EOF {
		return errors.New("unexpected trailing JSON data")
	}
	return nil
}

func isJawabanTerisi(raw string) bool {
	trimmed := strings.TrimSpace(raw)
	if trimmed == "" || trimmed == "-" || trimmed == "[]" || trimmed == "{}" {
		return false
	}
	return true
}

func clientIP(r *http.Request) string {
	host, _, err := net.SplitHostPort(r.RemoteAddr)
	if err != nil {
		return truncate(r.RemoteAddr, 45)
	}
	return truncate(host, 45)
}

func truncate(s string, max int) string {
	if len(s) <= max {
		return s
	}
	return s[:max]
}

func writeJSON(w http.ResponseWriter, status int, data any) {
	w.Header().Set("Content-Type", "application/json; charset=utf-8")
	w.WriteHeader(status)
	_ = json.NewEncoder(w).Encode(data)
}

type sessionWindow struct {
	windowStart time.Time
	count       int
}

type sessionLimiter struct {
	mu      sync.Mutex
	maxPer  int
	windows map[int64]sessionWindow
}

func newSessionLimiter(maxPerMinute int) *sessionLimiter {
	return &sessionLimiter{
		maxPer:  maxPerMinute,
		windows: make(map[int64]sessionWindow),
	}
}

func (l *sessionLimiter) Allow(sessionID int64, now time.Time) bool {
	l.mu.Lock()
	defer l.mu.Unlock()

	win, ok := l.windows[sessionID]
	if !ok || now.Sub(win.windowStart) >= time.Minute {
		l.windows[sessionID] = sessionWindow{windowStart: now, count: 1}
		return true
	}
	if win.count >= l.maxPer {
		return false
	}
	win.count++
	l.windows[sessionID] = win
	return true
}
