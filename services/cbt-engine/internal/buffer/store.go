package buffer

import (
	"sync"
	"sync/atomic"
)

type answerKey struct {
	UjianSiswaID int64
	SoalID       int64
}

type AnswerEntry struct {
	UjianSiswaID  int64  `json:"ujian_siswa_id"`
	SoalID        int64  `json:"soal_id"`
	Jawaban       string `json:"jawaban"`
	UpdatedAtUnix int64  `json:"updated_at_unix"`
}

type SoalStatusEntry struct {
	UjianSiswaID  int64 `json:"ujian_siswa_id"`
	SoalID        int64 `json:"soal_id"`
	NomorSoal     int   `json:"nomor_soal,omitempty"`
	IsVisited     bool  `json:"is_visited"`
	IsAnswered    bool  `json:"is_answered"`
	IsDoubt       bool  `json:"is_doubt"`
	UpdatedAtUnix int64 `json:"updated_at_unix"`
}

type SessionHeartbeat struct {
	UjianSiswaID      int64 `json:"ujian_siswa_id"`
	CurrentSoalID     int64 `json:"current_soal_id,omitempty"`
	CurrentNomorSoal  int   `json:"current_nomor_soal,omitempty"`
	LastActivityUnix  int64 `json:"last_activity_at_unix"`
	LastHeartbeatUnix int64 `json:"last_heartbeat_at_unix,omitempty"`
}

type ProctorLogEntry struct {
	UjianSiswaID   int64          `json:"ujian_siswa_id"`
	EventType      string         `json:"event_type"`
	Description    string         `json:"description,omitempty"`
	Metadata       map[string]any `json:"metadata,omitempty"`
	IPAddress      string         `json:"ip_address,omitempty"`
	UserAgent      string         `json:"user_agent,omitempty"`
	OccurredAtUnix int64          `json:"occurred_at_unix"`
}

type BatchPayload struct {
	Answers  []AnswerEntry      `json:"answers"`
	Statuses []SoalStatusEntry  `json:"statuses"`
	Sessions []SessionHeartbeat `json:"sessions"`
	Events   []ProctorLogEntry  `json:"events"`
}

func (b BatchPayload) IsEmpty() bool {
	return len(b.Answers) == 0 && len(b.Statuses) == 0 && len(b.Sessions) == 0 && len(b.Events) == 0
}

type StoreMetrics struct {
	BufferedAnswers  int   `json:"buffered_answers"`
	BufferedStatuses int   `json:"buffered_statuses"`
	BufferedSessions int   `json:"buffered_sessions"`
	BufferedEvents   int   `json:"buffered_events"`
	TotalFlushed     int64 `json:"total_flushed"`
	FlushErrors      int64 `json:"flush_errors"`
}

type Store struct {
	mu       sync.Mutex
	answers  map[answerKey]AnswerEntry
	statuses map[answerKey]SoalStatusEntry
	sessions map[int64]SessionHeartbeat
	events   []ProctorLogEntry

	totalFlushed atomic.Int64
	flushErrors  atomic.Int64
}

func NewStore() *Store {
	return &Store{
		answers:  make(map[answerKey]AnswerEntry),
		statuses: make(map[answerKey]SoalStatusEntry),
		sessions: make(map[int64]SessionHeartbeat),
		events:   make([]ProctorLogEntry, 0, 128),
	}
}

func (s *Store) PutAnswer(entry AnswerEntry) {
	s.mu.Lock()
	defer s.mu.Unlock()
	k := answerKey{UjianSiswaID: entry.UjianSiswaID, SoalID: entry.SoalID}
	if prev, ok := s.answers[k]; !ok || entry.UpdatedAtUnix >= prev.UpdatedAtUnix {
		s.answers[k] = entry
	}
}

func (s *Store) PutStatus(entry SoalStatusEntry) {
	s.mu.Lock()
	defer s.mu.Unlock()
	k := answerKey{UjianSiswaID: entry.UjianSiswaID, SoalID: entry.SoalID}
	if prev, ok := s.statuses[k]; !ok || entry.UpdatedAtUnix >= prev.UpdatedAtUnix {
		s.statuses[k] = entry
	}
}

func (s *Store) PutSession(entry SessionHeartbeat) {
	s.mu.Lock()
	defer s.mu.Unlock()
	prev, ok := s.sessions[entry.UjianSiswaID]
	if !ok {
		s.sessions[entry.UjianSiswaID] = entry
		return
	}
	if entry.LastActivityUnix >= prev.LastActivityUnix {
		if entry.CurrentSoalID > 0 {
			prev.CurrentSoalID = entry.CurrentSoalID
		}
		if entry.CurrentNomorSoal > 0 {
			prev.CurrentNomorSoal = entry.CurrentNomorSoal
		}
		prev.LastActivityUnix = entry.LastActivityUnix
	}
	if entry.LastHeartbeatUnix > prev.LastHeartbeatUnix {
		prev.LastHeartbeatUnix = entry.LastHeartbeatUnix
	}
	s.sessions[entry.UjianSiswaID] = prev
}

func (s *Store) AppendEvent(evt ProctorLogEntry) {
	s.mu.Lock()
	defer s.mu.Unlock()
	s.events = append(s.events, evt)
}

func (s *Store) DrainSnapshot() BatchPayload {
	s.mu.Lock()
	defer s.mu.Unlock()

	if len(s.answers) == 0 && len(s.statuses) == 0 && len(s.sessions) == 0 && len(s.events) == 0 {
		return BatchPayload{}
	}

	payload := BatchPayload{
		Answers:  make([]AnswerEntry, 0, len(s.answers)),
		Statuses: make([]SoalStatusEntry, 0, len(s.statuses)),
		Sessions: make([]SessionHeartbeat, 0, len(s.sessions)),
		Events:   s.events,
	}
	for _, a := range s.answers {
		payload.Answers = append(payload.Answers, a)
	}
	for _, st := range s.statuses {
		payload.Statuses = append(payload.Statuses, st)
	}
	for _, sess := range s.sessions {
		payload.Sessions = append(payload.Sessions, sess)
	}

	s.answers = make(map[answerKey]AnswerEntry)
	s.statuses = make(map[answerKey]SoalStatusEntry)
	s.sessions = make(map[int64]SessionHeartbeat)
	s.events = make([]ProctorLogEntry, 0, 128)

	return payload
}

// Requeue merges a failed flush payload back without overwriting newer student entries.
func (s *Store) Requeue(payload BatchPayload) {
	s.mu.Lock()
	defer s.mu.Unlock()

	for _, a := range payload.Answers {
		k := answerKey{UjianSiswaID: a.UjianSiswaID, SoalID: a.SoalID}
		if curr, exists := s.answers[k]; !exists || a.UpdatedAtUnix > curr.UpdatedAtUnix {
			s.answers[k] = a
		}
	}
	for _, st := range payload.Statuses {
		k := answerKey{UjianSiswaID: st.UjianSiswaID, SoalID: st.SoalID}
		if curr, exists := s.statuses[k]; !exists || st.UpdatedAtUnix > curr.UpdatedAtUnix {
			s.statuses[k] = st
		}
	}
	for _, sess := range payload.Sessions {
		if curr, exists := s.sessions[sess.UjianSiswaID]; !exists {
			s.sessions[sess.UjianSiswaID] = sess
		} else {
			if sess.LastActivityUnix > curr.LastActivityUnix {
				curr.LastActivityUnix = sess.LastActivityUnix
				if sess.CurrentSoalID > 0 {
					curr.CurrentSoalID = sess.CurrentSoalID
				}
				if sess.CurrentNomorSoal > 0 {
					curr.CurrentNomorSoal = sess.CurrentNomorSoal
				}
			}
			if sess.LastHeartbeatUnix > curr.LastHeartbeatUnix {
				curr.LastHeartbeatUnix = sess.LastHeartbeatUnix
			}
			s.sessions[sess.UjianSiswaID] = curr
		}
	}
	if len(payload.Events) > 0 {
		s.events = append(payload.Events, s.events...)
	}
}

func (s *Store) RecordFlushed(count int64) {
	s.totalFlushed.Add(count)
}

func (s *Store) RecordFlushError() {
	s.flushErrors.Add(1)
}

func (s *Store) Metrics() StoreMetrics {
	s.mu.Lock()
	defer s.mu.Unlock()
	return StoreMetrics{
		BufferedAnswers:  len(s.answers),
		BufferedStatuses: len(s.statuses),
		BufferedSessions: len(s.sessions),
		BufferedEvents:   len(s.events),
		TotalFlushed:     s.totalFlushed.Load(),
		FlushErrors:      s.flushErrors.Load(),
	}
}
