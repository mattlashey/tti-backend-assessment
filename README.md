# Patient Reported Outcomes (PRO) API

A RESTful API built with Laravel 11, PHP 8.4, and MySQL 8 that allows patients to submit and retrieve Patient Reported Outcomes tied to their treatment.

---

## Setup Instructions

### Prerequisites

- PHP 8.4+
- Composer
- MySQL 8+
- Node (optional, for asset compilation)

### Local Setup (Without Docker)

```bash
# 1. Clone the repository and enter the project directory
git clone <your-repo-url>
cd pro-api

# 2. Install PHP dependencies
composer install

# 3. Copy the environment file
cp .env.example .env

# 4. Generate the application key
php artisan key:generate

# 5. Configure your database in .env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pro_api
DB_USERNAME=root
DB_PASSWORD=your_password

# 6. Run migrations
php artisan migrate

# 7. Seed the database with sample data
php artisan db:seed

# 8. Start the development server
php artisan serve
```

### Local Setup (With Docker)

```bash
# 1. Clone and enter the project
git clone <your-repo-url>
cd pro-api

# 2. Copy env file
cp .env.example .env

# 3. Start the containers
docker-compose up -d

# 4. Install dependencies inside the app container
docker-compose exec app composer install

# 5. Generate app key
docker-compose exec app php artisan key:generate

# 6. Run migrations and seeders
docker-compose exec app php artisan migrate --seed
```

The API will be available at `http://localhost:8000`.

---

## API Endpoints

### Patients

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/patients` | Create a new patient |

**Create Patient — Request Body:**
```json
{
    "name": "Jane Doe",
    "date_of_birth": "1990-04-15",
    "mrn": "MRN-00123"
}
```

---

### Instruments

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/instruments` | Create an instrument with questions |

**Create Instrument — Request Body:**
```json
{
    "title": "Weekly Symptom Check",
    "description": "Track weekly treatment side effects",
    "questions": [
        {
            "prompt": "How would you rate your energy level?",
            "response_type": "scale_1_5",
            "order": 1
        },
        {
            "prompt": "Did you experience nausea today?",
            "response_type": "yes_no",
            "order": 2
        },
        {
            "prompt": "Please describe any other symptoms.",
            "response_type": "free_text",
            "order": 3
        }
    ]
}
```

---

### Submissions

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/patients/{id}/submissions` | Submit a completed instrument |
| GET | `/api/patients/{id}/submissions` | List all submissions (paginated, newest first) |
| GET | `/api/patients/{id}/submissions/{submission_id}` | Get a single submission with all answers |

**Submit — Request Body:**
```json
{
    "instrument_id": 1,
    "submitted_at": "2025-06-01T10:30:00",
    "answers": [
        { "question_id": 1, "value": 4 },
        { "question_id": 2, "value": true },
        { "question_id": 3, "value": "Mild headache in the evening." }
    ]
}
```

---

### Summary

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/patients/{id}/summary?instrument_id={id}` | Aggregated summary for a patient + instrument |

**Sample Response:**
```json
{
    "data": {
        "patient_id": 1,
        "instrument_id": 2,
        "total_submissions": 5,
        "date_range": {
            "earliest": "2025-05-01T09:00:00",
            "latest": "2025-06-01T10:30:00"
        },
        "questions": [
            {
                "question_id": 1,
                "prompt": "How would you rate your energy level?",
                "response_type": "scale_1_5",
                "average_score": 3.4
            },
            {
                "question_id": 2,
                "prompt": "Did you experience nausea today?",
                "response_type": "yes_no",
                "yes_percentage": 40.0
            },
            {
                "question_id": 3,
                "prompt": "Please describe any other symptoms.",
                "response_type": "free_text",
                "non_empty_count": 3
            }
        ]
    }
}
```

---

## Design Decisions & Trade-offs

### Schema Design

I kept the schema normalized and straightforward. The `answers` table stores the raw value as a `TEXT` column rather than splitting into typed columns (e.g., `integer_value`, `boolean_value`). This keeps inserts simple and lets the application layer interpret values based on `response_type`. For a production system with heavy analytics, typed columns or a JSONB approach might be worth considering.

I added a `order` column to `questions` so instrument designers can control the display order of prompts without relying on insertion order or primary key sorting.

### Validation

I used Laravel Form Requests for all input validation. The submission validator performs a cross-field check: it ensures that every question in the referenced instrument is answered, and that each answer's value matches the expected `response_type`. Partial answers (missing questions) are rejected with a clear per-question error message.

### Resources & Response Consistency

All responses go through Laravel API Resources so the shape of the data is consistent and decoupled from the Eloquent models. This also makes it straightforward to version the API later.

### Error Handling

I registered a custom exception handler in `bootstrap/app.php` to catch `ModelNotFoundException` and return clean 404 JSON responses rather than Laravel's default HTML error pages. Validation errors return 422 with a structured `errors` map.

### Security

- `$fillable` is set explicitly on every model (no `$guarded = []` shortcuts).
- MRN uniqueness is enforced at both the database level (unique index) and the validation layer.
- No raw SQL — all queries go through Eloquent or the query builder with bound parameters.

---

## What I Would Improve With More Time

1. **Authentication** — Add Laravel Sanctum to issue tokens and scope submissions to authenticated users/clinicians.
2. **Full Test Suite** — I included feature tests for the core happy-path flows. With more time I'd add edge-case and unit tests (e.g., each validation rule, the summary aggregation logic in isolation).
3. **OpenAPI Docs** — Generate a Swagger spec using `l5-swagger` so consumers can explore the API interactively.
4. **Caching the Summary** — The summary endpoint runs several aggregation queries. These are good candidates for short-lived cache entries invalidated on new submissions.
5. **Soft Deletes** — Patients and instruments should probably be soft-deleted to preserve historical submission integrity.
6. **Pagination on summary** — If an instrument has hundreds of questions, the summary payload could get large; streaming or pagination per question group might be worth adding.
