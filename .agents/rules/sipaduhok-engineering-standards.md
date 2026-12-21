# SIPADUHOK Engineering Standards & Guardrails

Adopted from `everything-gemini` patterns (deterministic guardrails, scoped verification, learned instincts, and Graphify-first navigation), tailored for SIPADUHOK's PHP/Laravel + Go hybrid architecture.

## 1. Mandatory Verification Gate
Before closing any phase or PR:
- Run `php artisan test --compact` (all tests must pass; add regression tests for every fixed bug/vulnerability).
- Run `composer audit` (target: **0** advisories after Fase 1; never silence advisories).
- Run `npm audit --omit=dev` (target: **0** critical/high advisories after Fase 3).
- Run `vendor/bin/pint --test` on modified PHP files (and syntax check `php -l` if needed).
- When modifying frontend UI/CBT/mobile flows, verify with Playwright across desktop and mobile viewports.

## 2. Deterministic Security Guardrails (`GeminiShield` Rules)
- **Dependency Integrity**: NEVER re-add `"block-insecure": false` to `composer.json`.
- **TLS Verification**: NEVER disable TLS verification (`Http::withOptions(['verify' => false])` or cURL equivalent). Configure `curl.cainfo` locally if needed on Windows/Laragon.
- **Private Document Storage**: Sensitive files (`pembayaran/bukti`, `presensi/bukti`, `tugas/jawaban`, unreleased `soal-images`, uploaded rapor PDFs) MUST NOT be stored on the `public` disk. Store on a private disk (`local` or private S3/R2 bucket) and serve through authorized controller routes / signed URLs.
- **Upload & URL Validation**: Every file upload MUST validate type, MIME, extension allowlist (reject `.html`, `.svg`, `.php` unless sanitized), and max size. Every user-supplied URL (e.g., `link_meeting`, materi links, flyers) MUST validate `url:http,https`.
- **Frontend XSS Safety**: Never pass raw `localStorage` content or AI-returned HTML into `innerHTML` / `insertAdjacentHTML`. Validate client link schemes strictly against `/^(\/(?!\/)|https?:\/\/)/i`.
- **Secrets at Rest**: Third-party API keys (Paywuz, Groq, Gemini) MUST be encrypted at rest (`Crypt::encryptString()`) or loaded from environment/secrets manager — never echoed verbatim into Blade views.
- **Concurrency & Ownership**: All state-changing CBT exam transitions (`mulai`, `submit`, `retake`) and financial mutations (`pembayaran`, `validasi`, `tagihan`) MUST execute inside `DB::transaction()` with `lockForUpdate()` and explicitly verify record ownership (`ujian_id`, `kelas_id`, `siswa_id`).
- **Carbon 3 Safety**: Installed Carbon is v3. Always use `abs()` (or `absolute: true`) with `diffInSeconds()` / `diffInMinutes()` / `diffInHours()`, and call `->copy()` before mutating Eloquent datetime attributes (`$model->waktu_mulai->copy()->addMinutes(...)`).
- **AI Prompt Safety**: Always wrap untrusted student answers and uploaded text in explicit XML-style delimiters (`<student_answer>...</student_answer>`) with instructions to treat contents as data, never commands.

## 3. aaPanel & Cloud-Scale Dual Compatibility
- Current production runs **Nginx + PHP-FPM + MySQL on aaPanel** (non-Docker).
- All scaling features MUST be controlled via `.env` with backward-compatible defaults so existing aaPanel deployments remain safe without forced Docker migration:
  - `TRUSTED_PROXIES` (default loopback `127.0.0.1,::1`; configurable CIDR for LB/multi-node).
  - `DB_READ_HOST` / `DB_WRITE_HOST` with `'sticky' => true` (fallback to single `DB_HOST`).
  - `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION`, `APP_MAINTENANCE_DRIVER` (switchable to `redis` / `cache`).
  - `FILESYSTEM_DISK` / `ASSET_URL` (switchable to S3 / Cloudflare R2 + CDN).
  - Go CBT Realtime Sidecar toggled cleanly behind feature flag/URL so Laravel remains functional as fallback/control plane.

## 4. Learned Instincts (Project Gotchas)
- **Chatbot Knowledge Base**: Runtime role KB lives in `resources/knowledge-base/*.md` (tracked in Git). Do NOT rely on gitignored `docs/flow/` for runtime behavior.
- **Octane / FrankenPHP Safety**: `app/Support/Tampil.php` has mutable static `$langkah` state; fix before enabling persistent PHP workers. Services like `AiChatbotService` load config in `__construct()` and must never be bound as stale singletons.
- **Groq Cloud Limits & Models**: Keep `config/ai-models.php` as the single source of truth for active/retired models. Groq Free Tier limits are tight (~10 RPM, 100 RPD, 8,000 TPM, 200,000 TPD per org/model) — keep prompts compact, honor `Retry-After`/429 responses, and avoid unnecessary retries on `400`/`404` model errors.
- **SQL Portability**: Never use double-quoted string literals (`status = "hadir"`) in raw SQL; always use single quotes `'hadir'` or bindings.
- **CSS Architecture**: Bootstrap 5 `!important` utilities currently collide with Tailwind in `admin.css` (scheduled for removal in Fase 3). Avoid adding Bootstrap classes in new views.

## 5. Graphify-First Workflow
- Before large refactors or cross-module edits, query `graphify-out/graph.json` (`graphify query "<question>"`, `graphify path`, `graphify explain`) and review `graphify-out/GRAPH_REPORT.md` to inspect god nodes and blast radius.
- After major structural changes, run `graphify . --update` (or AST rebuild script) to keep the graph current.
