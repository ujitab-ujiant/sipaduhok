---
name: sipaduhok-ops
description: "Operational runbook for SIPADUHOK: full verification gates, aaPanel vs Docker deployment, Go 1.27 CBT sidecar operation, Groq AI model checks, and Graphify knowledge graph refreshes."
---

# SIPADUHOK Operations Skill

Use this skill when verifying releases, deploying to aaPanel or containers, enabling the Go CBT engine, checking AI model health, or refreshing the codebase knowledge graph.

## 1. Full Verification Gate
Run from repository root (`c:\laragon\www\sipaduhok`):
```powershell
composer audit --no-interaction
npm audit
npm run build
php artisan route:cache; php artisan route:clear
php artisan test --compact
Push-Location services/cbt-engine; go vet ./...; go test -v ./...; Pop-Location
```

## 2. Deployment Modes

### aaPanel (Default Single-VPS)
- Keep `CBT_ENGINE_ENABLED=false` until the Go binary is running under Supervisor/systemd.
- Keep `TRUSTED_PROXIES=127.0.0.1,::1`, `DB_READ_HOST` unset, `FILESYSTEM_PUBLIC_DISK=public`.
- Apply Nginx cache & security tuning from `deploy/aapanel-nginx-tuning.conf`.
- Enable `ext-imagick` in PHP 8.3 aaPanel extensions for PDF thumbnail rendering (`spatie/pdf-to-image` v3).

### Enabling the Go 1.27 CBT Sidecar
```bash
cd services/cbt-engine
go build -o bin/cbt-engine ./cmd/cbt-engine
```
Configure `.env`:
```env
CBT_ENGINE_ENABLED=true
CBT_ENGINE_PUBLIC_URL=/api/cbt
CBT_ENGINE_INTERNAL_URL=http://127.0.0.1:8090
CBT_ENGINE_SECRET=<32+ random chars>
```
Uncomment the `location /api/cbt/` block in `deploy/aapanel-nginx-tuning.conf` and reload Nginx.

### Container / Multi-Node Cloud Scaling
- Use `docker-compose.yml` + `docker/Dockerfile` + `docker/nginx.conf`.
- Set `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`, `LOG_CHANNEL=stderr_json`, `APP_MAINTENANCE_DRIVER=cache`.
- Point `DB_READ_HOST` to read replicas, `DB_WRITE_HOST` to primary, `FILESYSTEM_PUBLIC_DISK=s3`, and `ASSET_URL` to your CDN domain.
- Point load-balancer health probes to `GET /health` (stateless, no DB session writes).

## 3. AI Model Health Check (Groq Cloud)
```bash
php artisan ai:check-models
```
Checks configured models in `config/ai-models.php`, validates active endpoints, and reports rate-limit cooldowns.

## 4. Refreshing Graphify Knowledge Graph
Inspect `graphify-out/graph.html` (visual map) and `graphify-out/GRAPH_REPORT.md` (summary).
To rebuild after major refactors:
```powershell
& "C:\Users\Shendelzare\AppData\Roaming\uv\tools\graphifyy\Scripts\python.exe" -m graphify . --update --code-only
```
(Output stays in gitignored `graphify-out/`.)
