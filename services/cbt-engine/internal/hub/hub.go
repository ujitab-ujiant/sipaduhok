package hub

import "sync"

type Event struct {
	Type           string `json:"type"`
	UjianID        int64  `json:"ujian_id"`
	UjianSiswaID   int64  `json:"ujian_siswa_id"`
	SiswaID        int64  `json:"siswa_id"`
	CurrentSoalID  int64  `json:"current_soal_id,omitempty"`
	CurrentNomor   int    `json:"current_nomor_soal,omitempty"`
	EventType      string `json:"event_type,omitempty"`
	TimestampUnix  int64  `json:"timestamp_unix"`
}

type Hub struct {
	mu      sync.RWMutex
	clients map[int64]map[chan Event]struct{}
	closed  bool
}

func New() *Hub {
	return &Hub{
		clients: make(map[int64]map[chan Event]struct{}),
	}
}

func (h *Hub) Subscribe(ujianID int64) (chan Event, func()) {
	ch := make(chan Event, 64)

	h.mu.Lock()
	if h.closed {
		close(ch)
		h.mu.Unlock()
		return ch, func() {}
	}
	if h.clients[ujianID] == nil {
		h.clients[ujianID] = make(map[chan Event]struct{})
	}
	h.clients[ujianID][ch] = struct{}{}
	h.mu.Unlock()

	var once sync.Once
	unsubscribe := func() {
		once.Do(func() {
			h.mu.Lock()
			defer h.mu.Unlock()
			if subs, ok := h.clients[ujianID]; ok {
				if _, exists := subs[ch]; exists {
					delete(subs, ch)
					close(ch)
				}
				if len(subs) == 0 {
					delete(h.clients, ujianID)
				}
			}
		})
	}
	return ch, unsubscribe
}

func (h *Hub) Publish(ujianID int64, evt Event) {
	h.mu.RLock()
	defer h.mu.RUnlock()
	if h.closed {
		return
	}
	subs := h.clients[ujianID]
	for ch := range subs {
		select {
		case ch <- evt:
		default:
			// Slow consumer dropped to keep student autosave non-blocking.
		}
	}
}

func (h *Hub) ActiveSubscribers() int {
	h.mu.RLock()
	defer h.mu.RUnlock()
	total := 0
	for _, subs := range h.clients {
		total += len(subs)
	}
	return total
}

func (h *Hub) CloseAll() {
	h.mu.Lock()
	defer h.mu.Unlock()
	h.closed = true
	for ujianID, subs := range h.clients {
		for ch := range subs {
			close(ch)
		}
		delete(h.clients, ujianID)
	}
}
