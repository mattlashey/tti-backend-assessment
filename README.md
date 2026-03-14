# PRO API — Patient Reported Outcomes

**Wave Health** — A RESTful API for submitting and retrieving Patient Reported Outcomes (PROs): structured symptom and quality-of-life reports tied to patient treatment.

**Stack:** PHP 8.4+, Laravel 12, MySQL 8+

---

## What We're Evaluating — Implementation Details

### 1. Database Design

| Criterion | Implementation |
|-----------|----------------|
| **Normalized schema** | Separate tables for `patients`, `instruments`, `questions`, `submissions`, `submission_answers`, `users`. Proper foreign keys; no denormalized JSON blobs for answers. |
| **Appropriate indexes** | `submissions(patient_id, instrument_id, submitted_at)`, `questions(instrument_id, order)`, `submission_answers(question_id)`, unique `mrn` on patients, `email` on patients. |
| **Relationships** | Patient→submissions, Instrument→questions, Instrument→submissions, Submission→answers, Question→submissionAnswers, User→patient. |
| **Migrations** | All schema changes in migrations; `php artisan migrate:fresh --seed` resets cleanly. |

### 2. API Design

| Criterion | Implementation |
|-----------|----------------|
| **RESTful conventions** | Resource-based URLs (`/patients`, `/patients/{id}/submissions`), correct HTTP methods (GET, POST, PATCH, DELETE). |
| **Consistent response structure** | All responses via API Resources (`PatientResource`, `SubmissionResource`, `SummaryResource`); JSON shape is consistent. |
| **Proper HTTP status codes** | 200, 201, 401, 403, 404, 422, 429 applied correctly (auth, authorization, validation, rate limit). |

### 3. Laravel Proficiency

| Criterion | Implementation |
|-----------|----------------|
| **Eloquent** | Models with relationships, scopes, casts; `$fillable` for mass assignment; factories for tests. |
| **Form Requests** | `StorePatientRequest`, `StoreInstrumentRequest`, `StoreSubmissionRequest`, `CompletePatientProfileRequest`, `UpdatePatientStatusRequest` with validation rules and `prepareForValidation`. |
| **Resources** | `PatientResource`, `InstrumentResource`, `QuestionResource`, `SubmissionResource`, `SummaryResource` for response shaping. |
| **Patterns** | Service layer, Policies, Observers, middleware; request lifecycle: Route → Form Request → Controller → Service → Model → Resource. |

### 4. Validation & Error Handling

| Criterion | Implementation |
|-----------|----------------|
| **Robust input validation** | Form Requests for required fields, types, exists rules; `SubmissionService` validates answer types (scale_1_5, yes_no, free_text) per question. |
| **Graceful error responses** | Custom exception handler in `bootstrap/app.php`: 404, 401, 403, 422 (validation), 429 (rate limit) with JSON `{"message": "...", "errors": {...}}`. |
| **Edge cases** | Duplicate MRN, invalid instrument/question IDs, missing required answers, invalid answer values; all return clear 422 messages. |

### 5. Code Quality

| Criterion | Implementation |
|-----------|----------------|
| **Clean, readable code** | Clear naming, single responsibility; controllers delegate to services. |
| **Separation of concerns** | Controllers (HTTP), Services (business logic), Models (data), Policies (authorization), Resources (response shape). |
| **SOLID** | See [SOLID principles](#solid-principles-short) below. |

### 6. Security Awareness

| Criterion | Implementation |
|-----------|----------------|
| **Data sensitivity** | Bearer token auth required; policies enforce admin vs patient access. |
| **Mass assignment protection** | All models use `$fillable`; no `$guarded = []`. |
| **Input sanitization** | `trim()` on user strings in form requests; type checks on submission answers; validation on all inputs. |
| **Safe delete** | Patient deactivation via `is_active=false`; no hard deletes of patient records. |

#### SOLID principles (short)

| Principle | Implementation |
|-----------|----------------|
| **S**ingle responsibility | Controllers handle HTTP only; services hold business logic; models handle data; policies handle authorization. |
| **O**pen/closed | Form Requests are extended per endpoint; policies can be extended without modifying controllers. |
| **L**iskov substitution | Services depend on interfaces/abstractions; models are swappable via Eloquent. |
| **I**nterface segregation | Small, focused Form Requests and policies; no fat interfaces. |
| **D**ependency inversion | Controllers and services receive dependencies via constructor injection; Laravel resolves them. |

---

## Bonus (Implemented)

| Bonus | Implementation |
|-------|----------------|
| **Automated tests** | Feature tests for auth, patients, instruments, submissions, authorization; trait for authenticated requests. Run: `php artisan test` |
| **API documentation** | Swagger/OpenAPI via l5-swagger; UI at `http://localhost:8000/api/documentation`. |
| **Docker Compose** | `docker-compose.yml` with app + MySQL 8.4; see [DOCKER.md](DOCKER.md). |
| **Rate limiting & auth** | Named API rate limiter (60/min); Sanctum + Google OAuth. |
| **Performance** | Summary caching (5 min TTL); eager loading; query indexes; single-query summary aggregation. |

---

## Extra (Above and Beyond)

| Feature | Implementation |
|---------|----------------|
| **Role-based authorization** | `PatientPolicy` and `InstrumentPolicy`; admin vs patient access; patients can only access their own record. |
| **OAuth patient auto-creation** | On first Google login, patient-role users get a Patient record (email + system-generated MRN) and `user.patient_id` linked. |
| **Complete profile flow** | `POST /patients/complete-profile` — patient submits name, date_of_birth, email; matches existing record, returns MRN. |
| **Audit logging** | `AuditLog` model; request-level logging via `AuditRequestMiddleware`; model Observers for create/update/delete on patients, instruments, submissions. |
| **Safe patient deactivation** | `PATCH /patients/{id}/status` and `DELETE /patients/{id}` set `is_active=false` instead of hard delete. |
| **Custom exception handling** | `bootstrap/app.php` — consistent JSON for 401, 403, 404, 422, 429. |

---

## Setup Instructions

### Prerequisites

- PHP 8.4+ with extensions: pdo_mysql, mbstring, xml, zip, json
- Composer
- MySQL 8+ (or SQLite for local dev)

### Local Setup (without Docker)

```bash
# Clone and enter the project
cd tti-backend-assessment

# Install dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure database in .env (MySQL example)
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=pro_api
# DB_USERNAME=root
# DB_PASSWORD=your_password

# Run migrations
php artisan migrate --force

# Seed sample data
php artisan db:seed

# Start the server
php artisan serve
```

API base URL: **http://localhost:8000/api**

### Local Setup (with Docker)

```bash
# Build and start
docker compose up --build -d

# Seed sample data (run once)
docker compose exec app php artisan db:seed
```

API base URL: **http://localhost:8000/api**

See [DOCKER.md](DOCKER.md) for more Docker details.

---

## Authentication (Sanctum + Google OAuth)

All protected PRO API endpoints require a Sanctum bearer token. Auth is **Google OAuth only** (no email/password login):

1. `GET /api/auth/google/redirect` — returns a redirect URL
2. User visits that URL, signs in with Google
3. Google redirects to `GET /api/auth/google/callback?code=...` — returns `access_token`

Use the token in the `Authorization` header:
```
Authorization: Bearer <access_token>
```

**Auth Endpoints:** `POST /auth/logout` | `GET /auth/me` | `GET /auth/google/redirect` | `GET /auth/google/callback`

Configure in `.env`:
- `GOOGLE_CLIENT_ID`
- `GOOGLE_CLIENT_SECRET`
- `GOOGLE_REDIRECT_URI` (e.g. `http://localhost:8000/api/auth/google/callback`)
- `GOOGLE_ADMIN_EMAILS` — comma-separated list of admin emails (e.g. `rucha.nandgirikar.cs@gmail.com`). All other Google users get the `patient` role.

---

## API Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/patients` | Create a patient (admin only) |
| POST | `/api/patients/complete-profile` | Submit name, date_of_birth, email; match by email, return MRN |
| POST | `/api/instruments` | Create an instrument with questions (admin only) |
| POST | `/api/patients/{id}/submissions` | Submit a completed instrument |
| GET | `/api/patients/{id}/submissions` | List submissions (paginated) |
| GET | `/api/patients/{id}/submissions/{submissionId}` | Get a single submission |
| GET | `/api/patients/{id}/summary?instrument_id={id}` | Aggregate summary for an instrument |

**Swagger UI:** [http://localhost:8000/api/documentation](http://localhost:8000/api/documentation) (after running `php artisan l5-swagger:generate`)

---

## Running Tests

```bash
php artisan test
# or specific suite
php artisan test tests/Feature/
```

---

## Implementation Approach

The implementation follows a request lifecycle of:
**Route -> Form Request -> Controller -> Service -> Model/DB -> Resource/JSON**.

- Controllers are intentionally thin and delegate business logic to services.
- Validation is split between Form Requests (shape/rules) and `SubmissionService` (question-type-aware checks).
- Summary aggregation is computed in one query flow and cached for performance.
- Authentication uses Sanctum tokens, with optional Google OAuth bootstrap via Socialite.

---

## Design Decisions & Trade-offs

### Schema
- **Normalized `submission_answers` table** instead of JSON: allows aggregation for the summary endpoint (average, percentage) and keeps querying simple. Trade-off: extra joins.
- **`is_active` flags** on patients, instruments, questions: supports soft retirement without deleting data. Not yet enforced in queries.
- **Single `value` column (TEXT)** for answers: flexible across scale_1_5, yes_no, and free_text. Values are validated and cast in PHP.
- **Targeted query indexes** on `submissions`, `questions`, and `submission_answers` to support summary/submission lookup patterns at scale.

### Architecture
- **Service layer** for business logic: controllers stay thin; submission validation and summary aggregation live in services. Makes testing and caching easier.
- **Form Requests** for input validation; submission-specific rules (e.g., answer types) are in `SubmissionService` because they depend on instrument questions.
- **API Resources** for response shaping: consistent JSON and clear separation from models.

### Performance
- **Summary endpoint cached** (5 min TTL) to reduce aggregation cost. Cache is cleared on new submissions.
- **Eager loading** for submissions (`instrument`, `answers.question`) to prevent N+1.
- **Single query** for summary answers instead of per-question queries.
- **Composite and lookup indexes**:
  - `submissions(patient_id, instrument_id, submitted_at)`
  - `questions(instrument_id, order)`
  - `submission_answers(question_id)`

### Security
- **Sanctum token auth** for protected API routes, plus optional Google OAuth sign-in.
- **Rate limiting** via named API limiter keyed by user ID or client IP.
- **Audit logging** for API requests and key model events (patients, submissions, instruments).
- **Mass assignment** guarded via `$fillable` on models.
- **Validation + normalization** on inputs (trimmed request fields, type checks, and submission answer validation).
- **Safe delete strategy** by deactivating patients (`is_active=false`) instead of hard-deleting patient records.

---

## Patterns Used

- **MVC** for route/controller/model separation.
- **Service Layer pattern** for core domain logic (`PatientService`, `SubmissionService`, `SummaryService`, `InstrumentService`).
- **Observer pattern** for model-level audit events.
- **Middleware as cross-cutting concern** for request-level audit logging.
- **Resource pattern** for consistent API response shaping.
- **BFF-style auth callback handling** for OAuth token exchange at backend boundary.

---

## Features Implemented

- Full PRO API endpoints for patients, instruments, submissions, and summaries.
- Summary aggregation logic by response type:
  - scale_1_5 average
  - yes_no yes-percentage
  - free_text non-empty count
- Safe patient deactivation endpoints (`PATCH /patients/{id}/status`, `DELETE /patients/{id}` as soft/safe delete).
- Input normalization and sanitization for user-provided strings.
- Authentication and session model:
  - Sanctum token auth
  - Google OAuth login via Socialite
- API rate limiting and audit logging.
- Swagger/OpenAPI docs and feature test coverage.

---

## Authorization (Role & Patient ID)

Access is enforced by `PatientPolicy` and `InstrumentPolicy`:

- **Admin** (from `GOOGLE_ADMIN_EMAILS`): Full access to all endpoints.
- **Patient**: Can only access their own record. A patient user must have `patient_id` set (linking them to a `Patient`). They can:
  - Create submissions for themselves
  - View their own submissions and summary
  - **Cannot** create patients, instruments, or access other patients' data.

---

## What I Would Improve With More Time

- **Patient–user linking:** Mechanism for admins to link patient users (`patient_id`) to `Patient` records (e.g. invite flow).
- **Global exception handler:** Expand to include consistent unauthorized/forbidden and policy failure formats.
- **API versioning:** Use `/api/v1/...` to allow future breaking changes.
- **Pagination metadata:** Ensure list responses consistently include links and meta for clients.
- **OpenAPI schemas:** Add reusable `@OA\Schema` definitions for request/response bodies.
- **CI/CD:** Add GitHub Actions for tests and static analysis on PRs.
