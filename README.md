# Tellglass API

CodeIgniter 4 + SQLite (local) / MariaDB (production) submission API.

Replaces the Sting9 Go API. Contract: see sibling workspace [OPTION_B_CI4.md](../OPTION_B_CI4.md).

## Requirements

- PHP 8.2+ with `intl`, `mbstring`, `openssl`, `sqlite3` (local) or `mysqli` (production)
- Composer

## Quick start (local SQLite)

```bash
composer install
cp env.example .env   # or use the committed .env template values
php spark key:generate
php spark migrate
php spark serve --host localhost --port 8080
```

Smoke:

```bash
curl http://localhost:8080/health
curl http://localhost:8080/api/v1/health
curl -X POST http://localhost:8080/api/v1/submissions -H "Content-Type: application/json" -d "{\"type\":\"email\",\"content\":\"Please verify your account immediately\"}"
curl http://localhost:8080/api/v1/stats
curl http://localhost:8080/api/v1/leaderboard
```

## Production MariaDB

In `.env`:

```
database.default.DBDriver = MySQLi
database.default.hostname = 127.0.0.1
database.default.database = tellglass
database.default.username = tellglass
database.default.password = secret
database.default.port = 3306
```

Then `php spark migrate`.

## Policy

- Public register creates `researcher` only
- Login requires `verified` and `approved` for every role
- Stores anonymized content only (no raw message, no submitter IP)
- Never logs verification tokens

## Attribution

Logic ported from Sting9 Research Initiative API (CC BY-NC-SA 4.0).
