# Database Configuration

## Primary Application Database (MySQL)

`AI Builds My Website` targets **MySQL** as the primary application database.

- Default connection in `config/database.php`: `env('DB_CONNECTION', 'mysql')`
- Environment variables (documented in `.env.example`):
  - `DB_CONNECTION=mysql`
  - `DB_HOST=127.0.0.1`
  - `DB_PORT=3306`
  - `DB_DATABASE=ai_builds_my_website`
  - `DB_USERNAME=root`
  - `DB_PASSWORD=` (supply via local `.env`, never commit credentials)

## Preserved SQLite Configuration

- The `sqlite` connection in `config/database.php` and `database/database.sqlite` are preserved for optional local fallback.
- Automated Pest feature tests run in complete isolation against in-memory SQLite (`phpunit.xml`: `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) so production/local database records are never modified during test runs.
