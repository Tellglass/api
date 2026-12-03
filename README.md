# Tellglass API

CodeIgniter 4 + MySQL/MariaDB submission API.

Replaces the Sting9 Go API (`api.sting9.org`). Contract: [OPTION_B_CI4.md](../OPTION_B_CI4.md).

## Parity vs Go

**HTTP routes:** full match, plus `GET /api/v1/health` for the email worker.

**Middleware (aligned with Go):**

| Layer | Behavior |
| --- | --- |
| Request ID | `X-Request-ID` (echo or generate) |
| Secure headers | nosniff, DENY frame, XSS, HSTS, CSP, Referrer-Policy, Permissions-Policy |
| CORS | origins from env; exposes `X-RateLimit-*`, `X-Request-ID` |
| Rate limit | IP + role token bucket (`RATE_LIMIT_PUBLIC/RESEARCHER/PARTNER`) |
| JSON body | POST/PUT/PATCH require `Content-Type: application/json` (415 otherwise) |
| JWT | HS256; default TTL **168h** (`JWT_TTL=604800`) |

**Intentional Option B deltas (not Go clones):**

- Public register creates `researcher` only
- Login requires `verified` **and** `approved` for every role
- Store anonymized content only (no `raw_content`, no submitter IP)
- Verification tokens stored hashed; never logged
- Bulk submissions are implemented (Go stubbed them)
- Login persists `api_tokens` row; revoked rows are rejected

**Health shapes:**

- `GET /health` → `{"status":"ok"}` (Go)
- `GET /api/v1/health` → `{"status":"healthy"}` (email-worker)
- `GET /ready` → `{"status":"ready"}` or `503` `{"status":"not ready","error":"database unavailable"}`

## Requirements

- PHP 8.2+ with `intl`, `mbstring`, `openssl`, `mysqli`
- Composer
- MySQL or MariaDB (`tellglass` database)

## Quick start (MySQL)

Create the database/user, then:

```bash
composer install
cp env.example .env
# edit database.default.* (hostname, username, password)
php spark key:generate
php spark migrate
php spark serve --host localhost --port 8080
```

Example `.env` database block:

```
database.default.DBDriver = MySQLi
database.default.hostname = 127.0.0.1
database.default.database = tellglass
database.default.username = tellglass
database.default.password = secret
database.default.port = 3306
```

Smoke:

```bash
curl http://localhost:8080/health
curl http://localhost:8080/api/v1/health
curl -X POST http://localhost:8080/api/v1/submissions -H "Content-Type: application/json" -d "{\"type\":\"email\",\"content\":\"Please verify your account immediately\"}"
curl http://localhost:8080/api/v1/stats
curl http://localhost:8080/api/v1/leaderboard
```

## Tests

```bash
vendor/bin/phpunit --filter ApiParityTest
```

## Apache (Windows)

Vhosts live in `C:\Tellglass\Apache\conf\extra\httpd-vhosts.conf` (included from `httpd.conf`). There is no `sites-available`.

- Site: `ServerName tellglass.org` → `${SRVROOT}/htdocs/tellglass.org/public`
- API: `ServerName api.tellglass.org` → `${SRVROOT}/htdocs/api.tellglass.org/public`

Deploy the CI4 tree so `public/` is that DocumentRoot (`SRVROOT` is `c:/Apache24`). Certs: `conf/tellglass.pem` + `conf/tellglass.key`.

## Cloudflare tunnel

Public traffic uses tunnel **tellglass-webserver** (`https://127.0.0.1`, `noTLSVerify`):

- `tellglass.org`
- `api.tellglass.org` (DNS CNAME → tunnel, proxied)

## Attribution

Logic ported from Sting9 Research Initiative API (CC BY-NC-SA 4.0).
