# Vocab Rush

A gamified vocabulary quiz app: timed, sudden-death, multiple-choice quizzes. Built from the spec in [`docs/quiz-prd-v2.pdf`](docs/quiz-prd-v2.pdf). Where the spec left something open, the choice is recorded in [`docs/spec-decisions.md`](docs/spec-decisions.md).

**Stack:** Laravel 13, Inertia 3, Vue 3.5 + TypeScript, Tailwind 4, Wayfinder, PostgreSQL 18. Pest feature tests run on in-memory SQLite.

## Setup

You only need Docker. PHP 8.5 and Node 26 both run inside the `app` container.

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec app npm ci
docker compose exec app npm run build
```

Open <http://localhost:8000>.

For hot reload while developing, run `docker compose exec app npm run dev`. The Vite dev server runs inside `app`, because Wayfinder's plugin calls `php artisan`.

## Checks

```bash
docker compose exec app php artisan test     # Pest feature tests (SQLite in memory)
docker compose exec app composer ci:check    # lint, format, TypeScript, PHPStan, tests
```
