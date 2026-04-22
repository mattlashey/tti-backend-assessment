# Wave Health PRO API

A RESTful API for collecting and aggregating **Patient Reported Outcomes (PRO)**, structured symptom questionnaires ("instruments") that patients complete over time.

Built as a submission for the TTI Backend Engineer Assessment.

- **Stack:** PHP 8.4, Laravel 13, MySQL 8, Sanctum
- **Docs:** [`docs/openapi.yaml`](docs/openapi.yaml). Paste into [editor.swagger.io](https://editor.swagger.io/) for rendered docs.

---

## Requirements

- PHP 8.4+
- Composer 2
- MySQL 8+ (or Docker)

---

## Setup

Two supported paths: Docker (recommended, zero host setup) or local PHP/MySQL.

### Docker

```bash
git clone <repo-url> wave-pro
cd wave-pro
cp .env.example .env

docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

API is available at `http://localhost:8000`.

### Local (no Docker)

The default `.env.example` is tuned for Docker (`DB_HOST=db`). For a local MySQL instance, change the DB block to point at `127.0.0.1` with your own credentials: 

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tti_pro
DB_USERNAME=<your-user>
DB_PASSWORD=<your-password>
```

then:

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

### Authentication

All endpoints except `POST /api/auth/token` require a Sanctum bearer token. The seeder creates a default clinician for local testing: `clinician@wavehealth.test` / `password`. See `docs/openapi.yaml` for the token flow.

### Tests

```bash
php artisan test
```

Tests run against in-memory SQLite. To verify against MySQL, see the commented block in the `phpunit.xml`.

---

## Endpoints

| Method | Path | Description |
|---|---|---|
| `POST` | `/api/auth/token` | Issue a bearer token |
| `POST` | `/api/auth/logout` | Revoke the current token |
| `POST` | `/api/patients` | Create a patient |
| `POST` | `/api/instruments` | Create an instrument with ordered questions |
| `POST` | `/api/patients/{patient}/submissions` | Submit a completed instrument |
| `GET` | `/api/patients/{patient}/submissions` | List submissions (paginated, newest first) |
| `GET` | `/api/patients/{patient}/submissions/{submission}` | Get a submission with answers |
| `GET` | `/api/patients/{patient}/summary?instrument_id=X` | Aggregated summary for an instrument |

Full request/response schemas and error shapes are in `docs/openapi.yaml`.

---

## Design decisions

- **Service + Repository + Interface layering.** Controllers are thin (validate, delegate, return a resource). Business logic lives in services. Data access sits behind repository interfaces bound in `AppServiceProvider`.

- **Typed answer columns over JSON blob.** `submission_answers` uses three nullable columns (`value_int`, `value_bool`, `value_text`), one populated per answer based on the question's response type. This makes SQL level aggregation straightforward and lets the database enforce integrity.

- **`response_type` as string + PHP enum cast.** MySQL `ENUM` is the conventional choice but painful to evolve. Storing as string with `QuestionType` controlling the allowed values, enforced by Eloquent casts and `FormRequest` validation, keeps type safety without migration pain.

- **SQL-level aggregation in the summary endpoint.** Averages, percentages, and counts are computed in the database, not in PHP. A composite `[patient_id, instrument_id, submitted_at]` index on `submissions` keeps it fast as submission volume grows.

- **Eager loading and column-scoped relations.** Every endpoint that returns related data loads it explicitly (e.g. `with('instrument:id,title')` on the submission list) to avoid N+1 and to skip unused columns.

- **Transactional writes.** `SubmissionService::create` wraps the submission plus its answers in `DB::transaction` so partial writes can't leave a questionnaire half-persisted.

- **Nested route-model binding with `scopeBindings()`.** `/patients/{patient}/submissions/{submission}` returns 404 when a submission belongs to another patient, without leaking that the submission exists.

- **Unified JSON 404 handler.** `bootstrap/app.php` catches both `ModelNotFoundException` (route-bound model missing) and `NotFoundHttpException` (unknown URL) for anything under `/api/*`, returning `{"message":"Resource not found."}`. Without it, unknown routes return Laravel's HTML error page to JSON clients.

- **Auth on every endpoint.** Since the API handles patient data, all read and write endpoints require a token. Only `POST /auth/token` is public.

---

## Project structure

```
app/
  Enums/              QuestionType enum
  Http/
    Controllers/     
      Api/            AuthController + 4 domain controllers
    Requests/         FormRequest validation per endpoint
    Resources/        API response shapes
  Models/             Eloquent models with relationships and casts
  Providers/          Service bindings, rate limiter
  Repositories/
    Contracts/        Repository interfaces
    *Repository.php   Eloquent-backed implementations
  Services/           Business logic
database/
  factories/          Model factories
  migrations/         Domain migrations with composite indexes
  seeders/            Default clinician + sample patients/instruments/submissions
docs/
  openapi.yaml        Full API specification
tests/
  Feature/            Feature test suite covering all endpoints and auth flows
```

---

## What I'd improve with more time

- **Audit logging for PHI access.** HIPAA requires knowing who read which patient's data and when. Not implemented today.
- **Per-role authorization.** Auth is all-or-nothing; clinician / admin / read-only researcher roles via policies would be the next layer.
- **Instrument versioning.** If an instrument is edited after submissions exist, historical summaries become ambiguous. Submissions should snapshot the instrument version they answered against.
- **CI pipeline.** Run the test suite against both SQLite and MySQL on every push.
- **Cache the summary endpoint.** Keyed on `patient_id + instrument_id + latest_submission_id`, invalidated on new submissions.
