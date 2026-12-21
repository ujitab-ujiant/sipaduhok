# SIPADUHOK Engineering Standards & Guardrails

Adopted from `everything-gemini` patterns (deterministic guardrails, scoped verification, learned instincts, and Graphify-first navigation), tailored for SIPADUHOK's **Laravel 13.48 + Vite 7.3.8 + Go 1.27 CBT Sidecar** hybrid architecture.

## 1. Mandatory Verification Gate
Before closing any phase or PR (enforced automatically by `.github/workflows/ci.yml`):
- **Backend**: `composer audit --no-interaction` (**0 advisories**), `php artisan route:cache && php artisan route:clear`, `php artisan test --compact` (all green; add regression tests for every bug/security fix).
- **Frontend**: `npm audit` (**0 vulnerabilities**), `npm run build` (Vite 7 clean build).
- **Go CBT Engine**: `cd services/cbt-engine && go vet ./... && go test -v ./... && go build ./cmd/cbt-engine`.
- **Linting / Syntax**: `php -l` on modified PHP files (and `vendor/bin/pint --test` when available).

## 2. Deterministic Security Guardrails (`GeminiShield` Rules)
- **Dependency Integrity**: NEVER re-add `"block-insecure": false` to `composer.json`.
- **TLS Verification**: NEVER disable TLS verification (`'verify' => false` or cURL equivalent). Always use `ai_http()` for external AI calls.
- **Private Document Storage**: Sensitive files (`pembayaran/bukti`, `presensi/bukti`, `tugas/jawaban`, unreleased `soal-images`, uploaded rapor PDFs) MUST be stored on a private disk (`local` or private S3/R2 bucket) and served via authorized routes / signed URLs.
- **Upload & URL Validation**: Validate type, MIME, extension allowlist (reject `.html`, `.svg`, `.php`), and max size. Validate user-supplied URLs with `url:http,https`.
- **Frontend XSS Safety**: Never inject raw `localStorage` content or AI-returned HTML into `innerHTML`/`insertAdjacentHTML`. Validate client link schemes strictly against `/^(\/(?!\/)|https?:\/\/)/i` (`isSafeClientUrl()` in `ai-chatbot.js`).
- **Secrets at Rest**: API keys (Paywuz, Groq, Gemini) MUST be encrypted at rest (`ai_encrypt_secret()` / `Crypt::encryptString()`), masked in UI, never echoed verbatim.
- **Concurrency & Ownership**: CBT exam transitions (`mulai`, `submit`, `retake`) and financial mutations (`pembayaran`, `validasi`, `tagihan`) MUST run inside `DB::transaction()` with `lockForUpdate()` and strict ownership checks.
- **Carbon 3 Safety**: Always use `abs()` (or `max(0, ...)` when signed) with `diffInSeconds()` / `diffInMinutes()` / `diffInHours()`, and call `->copy()` before mutating Eloquent datetime attributes.
- **AI Prompt Safety**: Wrap untrusted student answers and uploaded text in explicit XML delimiters (`<student_answer>...</student_answer>`).
- **Stateless Callbacks**: `POST /payments/paywuz/webhook` and `POST /internal/cbt/batch-flush` live in `routes/stateless.php` (no DB session creation) and MUST verify HMAC-SHA256 + timestamp replay window.

## 3. aaPanel & Cloud-Scale Dual Compatibility
- Existing production runs **Nginx + PHP-FPM + MySQL on aaPanel** (non-Docker).
- All 5 cloud/scale pillars are strictly `.env`-driven with safe single-VPS defaults:
  - **Deploy / CI-CD**: `.github/workflows/ci.yml`, manual SSH `.github/workflows/deploy.yml`, optional `docker/Dockerfile` + `docker-compose.yml`, and `deploy/aapanel-nginx-tuning.conf`.
  - **Load Balancer**: `TRUSTED_PROXIES` (default `127.0.0.1,::1`), `SESSION_SECURE_COOKIE`, stateless `/health` + webhook routes (`routes/stateless.php`).
  - **DB Cache & Replica**: Optional `DB_READ_HOST` / `DB_WRITE_HOST` + `DB_STICKY=true` in `config/database.php`; cached `TahunAjaran::activeCached()`, `AppSetting::getCached()`, `LandingPage`, `Berita`, and `NotificationService::getUnreadCount()` with automatic invalidation.
  - **CDN & Object Storage**: `ASSET_URL`, `FILESYSTEM_PUBLIC_DISK`, `PUBLIC_DISK_URL`, and `league/flysystem-aws-s3-v3` (with legacy `public/img/berita/` fallback).
  - **Auto-Scaling & Realtime Offload**: `LOG_CHANNEL=stderr_json`, `onOneServer()` scheduler locks, Octane-safe request-scoped `Tampil`, and optional Go 1.27 CBT sidecar (`CBT_ENGINE_ENABLED=false` default).

## 4. Learned Instincts (Project Gotchas)
- **Chatbot Knowledge Base**: Runtime role KB lives in `resources/knowledge-base/*.md` (tracked in Git), NOT gitignored `docs/flow/`.
- **Groq Cloud Models**: Keep `config/ai-models.php` as the single source of truth; use `php artisan ai:check-models` to verify availability and rate-limit cooldowns.
- **SQL Portability**: Never use double-quoted string literals inside raw SQL (`status = "hadir"`); always use single quotes `'hadir'` inside double-quoted PHP strings or bindings.
- **CSS Architecture**: Bootstrap 5, Boxicons, Bootstrap Icons, and Sneat are **removed**. All views use Tailwind 3 + CleanFlow. Use `Paginator::useTailwind()` globally.

## 5. Graphify-First Workflow
- Before large refactors or cross-module changes, inspect `graphify-out/GRAPH_REPORT.md` or query `graphify-out/graph.json`.
- After major structural changes, refresh the AST graph via `graphify` (see `.agents/skills/sipaduhok-ops/SKILL.md`).
