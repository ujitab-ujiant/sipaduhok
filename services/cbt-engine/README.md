# SIPADUHOK CBT Realtime & Proctoring Engine (Go 1.27)

Sidecar opsional berketergantungan **nol library eksternal** (pure Go stdlib → 0 third-party CVEs) untuk menangani lonjakan trafik autosave jawaban, heartbeat, dan live proctoring SSE saat ujian serentak.

## Build & Run

```bash
cd services/cbt-engine
go build -o bin/cbt-engine ./cmd/cbt-engine

export CBT_ENGINE_ADDR=":8090"
export CBT_ENGINE_SECRET="ganti-dengan-secret-minimal-32-karakter-acak"
export CBT_LARAVEL_FLUSH_URL="http://127.0.0.1:8000/internal/cbt/batch-flush"
export CBT_FLUSH_INTERVAL_MS="2000"
./bin/cbt-engine
```

Aktifkan di `.env` Laravel hanya setelah service berjalan:

```env
CBT_ENGINE_ENABLED=true
CBT_ENGINE_PUBLIC_URL=/api/cbt
CBT_ENGINE_INTERNAL_URL=http://127.0.0.1:8090
CBT_ENGINE_SECRET=ganti-dengan-secret-minimal-32-karakter-acak
```

Jika `CBT_ENGINE_ENABLED=false` (default), SIPADUHOK berjalan penuh lewat Laravel/Nginx aaPanel tanpa perlu proses Go.

## Snippet Reverse Proxy Nginx (aaPanel)

Tambahkan di dalam blok `server { ... }` site SIPADUHOK:

```nginx
location /api/cbt/ {
    proxy_pass http://127.0.0.1:8090;
    proxy_http_version 1.1;
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_buffering off;
    proxy_cache off;
    proxy_read_timeout 3600s;
}
```

## Pengujian

```bash
go vet ./...
go test -v ./...
```
