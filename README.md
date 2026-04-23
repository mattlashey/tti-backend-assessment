# PRO API — Patient Reported Outcomes

RESTful API for Patient Reported Outcomes (PRO) submissions and summaries, built with **PHP 8.4 + Laravel 11 + MySQL 8** and containerized with Docker.

---

## Implemented scope

- Create patients
- Create instruments with ordered questions
- Submit instrument responses for a patient
- List patient submissions (paginated, newest first)
- Fetch a single submission with all answers
- Aggregate a patient summary by instrument

---

## Prerequisites

- Docker Desktop (or Docker Engine + Compose plugin)
- Nothing else — PHP, Composer, and MySQL all run inside containers

---

## Quick start

```bash
# Build and start (first run downloads images and installs dependencies — ~2 min)
docker compose up -d

# Tail logs to watch the startup sequence
docker compose logs -f app
```

The API is ready when you see:

```
==> API ready at http://localhost:8000/api
```

Sample seeded data is loaded on first start for local exploration.

---

## Make targets

| Command | Description |
|---|---|
| `make up` | Start all containers in the background |
| `make down` | Stop all containers |
| `make build` | Rebuild images from scratch |
| `make logs` | Tail the app container logs |
| `make shell` | Open a shell in the app container |
| `make fresh` | Drop all tables, re-migrate, re-seed |
| `make test` | Run the test suite (no running stack required) |
| `make artisan CMD="route:list"` | Run any artisan command |

Feature tests cover the core happy paths, validation failures, and summary behavior.

---

## API Reference

All routes are prefixed with `/api`.

### Patients

#### `POST /api/patients`

```json
{
  "name": "Jane Doe",
  "date_of_birth": "1990-06-15",
  "mrn": "MRN-003"
}
```

Returns `201` with the created patient.

---

### Instruments

#### `POST /api/instruments`

```json
{
  "title": "Pain Tracker",
  "description": "Weekly pain assessment",
  "questions": [
    { "prompt": "Rate your pain today.", "response_type": "scale_1_5" },
    { "prompt": "Did you take medication?", "response_type": "yes_no" },
    { "prompt": "Describe any symptoms.", "response_type": "free_text" }
  ]
}
```

Returns `201` with the instrument and its questions.  
`response_type` must be one of: `scale_1_5`, `yes_no`, `free_text`.

---

### Submissions

#### `POST /api/patients/{id}/submissions`

Answers must cover every question in the instrument exactly once.  
Values must match the question's response type:

| Type | Expected JSON value |
|---|---|
| `scale_1_5` | integer 1–5 |
| `yes_no` | boolean `true` / `false` |
| `free_text` | string (may be empty) |

Use the `id` values returned by the patient and instrument creation calls.

```json
{
  "instrument_id": 1,
  "submitted_at": "2024-02-01T09:00:00Z",
  "answers": [
    { "question_id": 1, "value": 3 },
    { "question_id": 2, "value": false },
    { "question_id": 3, "value": "Mild headache in the afternoon." }
  ]
}
```

*(This example matches the 3-question instrument from the POST /api/instruments example above.)*

Returns `201`.

---

#### `GET /api/patients/{id}/submissions`

Paginated list, newest first. Supports `?page=N`.

---

#### `GET /api/patients/{id}/submissions/{submission_id}`

Full submission with all answers and question prompts.

---

#### `GET /api/patients/{id}/summary?instrument_id={id}`

Aggregated view of the patient's responses to a specific instrument:

- `scale_1_5` → `average` across all submissions
- `yes_no` → `yes_percentage`
- `free_text` → `non_empty_count`

Includes `total_submissions` and `date_range`.

---

## Design decisions

**Single `value` text column for answers** — The three response types need different storage semantics (`int`, `bool`, `string`). Rather than a polymorphic column-per-type design, a single `TEXT` column keeps the schema simple and avoids nullable columns multiplying with each new type. Booleans are stored as `'1'`/`'0'` and cast back to PHP booleans by the resource layer. The trade-off is that database-level type constraints are replaced by application-level validation.

**SQL aggregation for the summary endpoint** — The summary endpoint uses two queries: a `COUNT/MIN/MAX` for overall stats and a single `GROUP BY` with conditional `AVG`/`SUM(CASE WHEN ...)` for per-question aggregates. No submission rows are loaded into PHP regardless of history length.

**`submitted_at` is explicit, not `created_at`** — Allows importing historical data or back-filling without distorting the audit trail.

**Composite indexes on `submissions`** — Two covering indexes (`patient_id, submitted_at`) and (`patient_id, instrument_id`) directly serve the two read-heavy queries (paginated list and summary filter) without full table scans.

**Consistent summary reads via transaction** — The summary endpoint issues two queries (overall stats, then per-question aggregates). Both run inside a single `REPEATABLE READ` transaction so they see the same snapshot. Without this, a submission inserted between the two reads would cause `total_submissions` to disagree with the aggregate values.

**`ConvertEmptyStringsToNull` exempted for API routes** — Laravel 11 applies this middleware globally by default, which is appropriate for HTML form submissions but wrong for a JSON API where `""` and `null` are semantically distinct values. The middleware is explicitly exempted for `api/*` in `bootstrap/app.php`, preserving the JSON contract: a `free_text` answer of `""` is a valid empty response, not a null.

**Submission ownership enforced at the query level** — `GET /patients/{patient}/submissions/{submission}` explicitly checks `submission.patient_id === patient.id` and returns 404 if they disagree. This prevents cross-patient data exposure via ID enumeration even if a valid submission ID is guessed.

**`php artisan serve` instead of nginx + php-fpm** — Appropriate for a local development / assessment environment. Production would use nginx + php-fpm (or Laravel Octane with Swoole/RoadRunner).

---

## What I'd add with more time

- Authentication (Sanctum tokens tied to a `clinician` model; patients only reachable through their assigned clinician)
- Rate limiting (`ThrottleRequests` middleware on the API group)
- OpenAPI spec (L5-Swagger or Scramble) auto-generated from the code
- Soft deletes on patients and submissions to support GDPR-style data removal workflows
- Idempotency keys on submission creation (`Idempotency-Key` request header, stored as a unique column on `submissions`) to handle mobile client retries on flaky networks — without this, a timeout-and-retry produces duplicate submissions that skew every aggregate

---

## Try it out

The commands below use the seeded data and work immediately after `docker compose up -d`.  
Run `make fresh` first if you've been experimenting and want a clean slate.

```bash
# Verify the API is up
http://localhost:8000/up

# ── Patients ──────────────────────────────────────────────────────────────────

# Create a new patient
curl -s -X POST http://localhost:8000/api/patients \
  -H "Content-Type: application/json" \
  -d '{"name":"Jane Doe","date_of_birth":"1990-06-15","mrn":"MRN-100"}' | jq

# ── Instruments ───────────────────────────────────────────────────────────────

# Create an instrument with three question types
curl -s -X POST http://localhost:8000/api/instruments \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Weekly Check-in",
    "description": "Short weekly symptom review",
    "questions": [
      {"prompt": "Rate your pain level.",       "response_type": "scale_1_5"},
      {"prompt": "Did you experience nausea?",  "response_type": "yes_no"},
      {"prompt": "Any other comments?",         "response_type": "free_text"}
    ]
  }' | jq

# ── Submissions ───────────────────────────────────────────────────────────────

# Submit a response for Alice (patient 1) against the seeded instrument (instrument 1, questions 1–4)
curl -s -X POST http://localhost:8000/api/patients/1/submissions \
  -H "Content-Type: application/json" \
  -d '{
    "instrument_id": 1,
    "answers": [
      {"question_id": 1, "value": 3},
      {"question_id": 2, "value": false},
      {"question_id": 3, "value": 4},
      {"question_id": 4, "value": "Feeling a little better this week."}
    ]
  }' | jq

# List Alice's submissions (paginated, newest first)
curl -s http://localhost:8000/api/patients/1/submissions | jq

# Fetch a single submission with all answers
curl -s http://localhost:8000/api/patients/1/submissions/1 | jq

# ── Summary ───────────────────────────────────────────────────────────────────

# Aggregate Alice's responses to the Weekly Symptom Check (instrument 1)
curl -s "http://localhost:8000/api/patients/1/summary?instrument_id=1" | jq

# ── Validation errors ─────────────────────────────────────────────────────────

# Duplicate MRN → 422
curl -s -X POST http://localhost:8000/api/patients \
  -H "Content-Type: application/json" \
  -d '{"name":"Dupe","date_of_birth":"1980-01-01","mrn":"MRN-001"}' | jq

# Scale value out of range → 422
curl -s -X POST http://localhost:8000/api/patients/1/submissions \
  -H "Content-Type: application/json" \
  -d '{
    "instrument_id": 1,
    "answers": [
      {"question_id": 1, "value": 9},
      {"question_id": 2, "value": false},
      {"question_id": 3, "value": 3},
      {"question_id": 4, "value": ""}
    ]
  }' | jq

# Missing a question → 422
curl -s -X POST http://localhost:8000/api/patients/1/submissions \
  -H "Content-Type: application/json" \
  -d '{"instrument_id":1,"answers":[{"question_id":1,"value":3}]}' | jq
```
