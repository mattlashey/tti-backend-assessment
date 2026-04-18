# TTI Backend Engineer Assessment

## Patient Reported Outcomes (PRO) API

### Overview

Build a RESTful API that allows patients to submit and retrieve Patient Reported Outcomes (PROs); structured symptom and quality-of-life reports tied to their treatment. This exercise reflects the kind of work you would do on the Wave Health platform.

**Time expectation:** 3–4 hours. We respect your time. Focus on quality over quantity. A well-architected subset is better than a rushed complete solution.

**Stack:** PHP 8.4+, Laravel 11+, MySQL 8+

### Background

Wave Health helps patients with chronic conditions track their treatment experiences. Patients periodically complete questionnaires (called "instruments") that capture symptoms, side effects, and quality of life. Clinicians use this data to monitor patients remotely.

### Requirements

#### Data Model

Design and implement a schema to support the following:

- **Patients** — A patient has a name, date of birth, and a medical record number (MRN)
- **Instruments** — A questionnaire template with a title, description, and a set of ordered questions. Each question has a prompt and a response type (one of: `scale_1_5`, `yes_no`, `free_text`)
- **Submissions** — A completed instance of an instrument by a patient at a specific date/time, containing the patient's answers to each question

#### API Endpoints

Implement the following endpoints:

| Method | Endpoint                              | Description                                                  |
| ------ | ------------------------------------- | ------------------------------------------------------------ |
| `POST` | `/api/patients`                       | Create a new patient                                         |
| `POST` | `/api/instruments`                    | Create a new instrument with questions                       |
| `POST` | `/api/patients/{id}/submissions`      | Submit a completed instrument for a patient                  |
| `GET`  | `/api/patients/{id}/submissions`      | List all submissions for a patient (paginated, newest first) |
| `GET`  | `/api/patients/{id}/submissions/{id}` | Get a single submission with all answers                     |
| `GET`  | `/api/patients/{id}/summary`          | Aggregate summary (see below)                                |

#### Summary Endpoint

`GET /api/patients/{id}/summary?instrument_id={id}`

Returns an aggregated view of a patient's responses to a specific instrument over time:

- For `scale_1_5` questions: return the **average score** across all submissions
- For `yes_no` questions: return the **percentage of "yes" responses**
- For `free_text` questions: return the **count of submissions** with a non-empty response
- Include the **total number of submissions** and the **date range** (earliest to latest)

#### Validation Rules

- Submissions must reference a valid patient and instrument
- All questions in the instrument must be answered
- Answers must match the question's response type:
  - `scale_1_5`: integer between 1 and 5
  - `yes_no`: boolean
  - `free_text`: string (may be empty)
- MRN must be unique across patients
- Return appropriate error responses with clear messages

### What We're Evaluating

| Area                            | What We're Looking For                                                                   |
| ------------------------------- | ---------------------------------------------------------------------------------------- |
| **Database Design**             | Normalized schema, appropriate indexes, well-thought-out relationships and migrations    |
| **API Design**                  | RESTful conventions, consistent response structures, proper HTTP status codes            |
| **Laravel Proficiency**         | Effective use of Eloquent, Form Requests, Resources, and other Laravel patterns          |
| **Validation & Error Handling** | Robust input validation, graceful error responses, edge case handling                    |
| **Code Quality**                | Clean, readable code with clear naming, separation of concerns, and SOLID principles     |
| **Security Awareness**          | Consideration for data sensitivity; mass assignment protection, input sanitization, etc. |

### Bonus (Not Required)

- Automated tests (Feature or Unit) for key endpoints
- API documentation (e.g., OpenAPI/Swagger or a simple markdown doc)
- Docker Compose setup for local development
- Rate limiting or authentication scaffolding
- Any performance considerations (query optimization, eager loading, caching)

### Submission Instructions

1. **Fork** the repository
2. Complete the exercise on a feature branch
3. Open a **Pull Request** back to the original repository with:
    - A clear PR description summarizing your approach
    - A `README.md` that includes:
        - Setup instructions (we should be able to run it locally)
        - Any design decisions or trade-offs you made
        - What you would improve or add with more time
4. Include database migrations and a seeder with sample data

### Notes

- This is a simplified version of a real domain we work in. Don't overthink it — we want to see how you approach the problem, not a production-ready system.
- If you have questions or need clarification, email <armando@tti.care>. Asking good questions is a positive signal.
- We will review your submission before the technical interview and use it as a starting point for discussion. Be prepared to walk through your design decisions and talk about how you'd extend it.

---

## Setup Instructions

### Prerequisites

- Docker and Docker Compose
- PHP 8.4+
- Composer

### Install & Setup

```bash
# 1. Clone the repository and install dependencies
composer install

# 2. Copy the environment file and generate an app key
cp .env.example .env
php artisan key:generate

# 3. Start MySQL via Docker
docker compose up -d

# 4. Run migrations and seed sample data
php artisan migrate --seed

# 5. Start the development server
php artisan serve
```

The API will be available at `http://localhost:8000/api`.

Interactive API docs (Scramble) are at `http://localhost:8000/docs/api`.

### Running Tests

Tests run against a dedicated `tti_backend_assessment_test` MySQL database (configured in `phpunit.xml`).

```bash
# Create the test database (first time only)
docker exec tti-backend-assessment-mysql-1 \
  mysql -u root -proot -e \
  "CREATE DATABASE IF NOT EXISTS tti_backend_assessment_test; \
   GRANT ALL ON tti_backend_assessment_test.* TO 'laravel'@'%';"

php artisan test
```

### Authentication

All endpoints except `POST /api/auth/register` and `POST /api/auth/login` require a Bearer token.
Pass the returned token as `Authorization: Bearer <token>` on subsequent requests.

---

## Design Decisions & Trade-offs

### Role-based access via a `role` enum column

Rather than a full RBAC table, I added a `role` column (`clinician | patient`) directly on `users`. This is suffcient for this project, but a proper roles/permissions table would be warranted if the role set were expected to grow.

### Typed answer columns instead of a polymorphic value column

The `answers` table stores responses in three nullable columns — `value_integer`, `value_boolean`, `value_text` — rather than a single `value` column cast at the application layer. This keeps the schema honest: the DB enforces the type and aggregation queries (`AVG`, `COUNT`) run against typed columns without casting.

### Policies

`InstrumentPolicy` (clinicians only) and `PatientPolicy` (clinicians or the patient's own linked user) keep authorization logic in one place and out of the controllers.

### Eager loading

Every controller that returns related data (questions, answers, instrument) calls `->load()` or `->with()` to avoid N+1 queries.

### OpenAPI

Scramble auto-generates an OpenAPI spec from route definitions, FormRequest rules, and Resource return types. UI is at `/docs/api`.

### Logic in Controllers

Due to scope of project, leaving logic in controllers instead of using services and dependecy injection.

---

## What I Would Improve or Add with More Time

- **Pagination on instruments and patients** — currently list endpoints return all records; large datasets would need cursor-based pagination and support filtering.
- **Soft deletes** — patients and instruments should be soft-deleted to preserve submission history when a record is "removed."
- **Instrument versioning** — if an instrument's questions change after submissions exist, historical answers become ambiguous. Snapshotting the instrument version at submission time (or locking instruments once submitted against) would resolve this.
- **Extract logic to services** - currently logic in controllers.
