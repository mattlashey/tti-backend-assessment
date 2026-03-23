# TTI Backend Engineer Assessment

Laravel API for managing patients, instruments, submissions, and patient summary reporting.

## Requirements

- PHP 8.2+
- PHP extension: `pdo_mysql`
- Composer
- Docker / Docker Compose

## Local Setup

### 1. Install dependencies

```bash
composer install
```

### 2. Configure environment

Copy `.env.example` to `.env` if `.env` does not already exist:

```bash
Windows:
copy .env.example .env

macOS/Linux:
cp .env.example .env
```

Then make sure the database settings match:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3307
DB_DATABASE=tti_assessment
DB_USERNAME=root
DB_PASSWORD=root
SESSION_DRIVER=file
CACHE_STORE=file
```

### 3. Start MySQL

```bash
docker compose up -d
```

### 4. Generate app key

```bash
php artisan key:generate
```

### 5. Run migrations and seed demo data

```bash
php artisan migrate
php artisan db:seed
```

### 6. Start the API

```bash
php artisan serve
```

API base URL:

```text
http://127.0.0.1:8000/api
```

## Quick Verification

After starting the API, you can verify the app quickly with:

```bash
php artisan test
```

Or hit the seeded summary endpoint directly after `php artisan migrate:fresh --seed`:

```text
GET http://127.0.0.1:8000/api/patients/1/summary?instrument_id=1
```

Expected seeded data after a fresh reset:

- 3 patients
- 1 instrument
- 8 submissions

## Reset the Database

```bash
php artisan migrate:fresh --seed
```

## Run Feature Tests

Run all tests:

```bash
php artisan test
```

Run feature tests only:

```bash
php artisan test tests/Feature
```

## Endpoints

- `POST /api/patients`
- `POST /api/instruments`
- `POST /api/patients/{patient}/submissions`
- `GET /api/patients/{patient}/submissions`
- `GET /api/patients/{patient}/submissions/{submission}`
- `GET /api/patients/{patient}/summary?instrument_id={id}`

## Sample Payloads

Create patient:

```json
{
	"name": "Jane Doe",
	"date_of_birth": "1990-05-12",
	"mrn": "MRN-5001"
}
```

Create instrument:

```json
{
	"title": "Pain Intake",
	"description": "Initial questionnaire",
	"questions": [
		{ "prompt": "Rate your pain", "question_order": 1, "response_type": "scale_1_5" },
		{ "prompt": "Did you sleep well?", "question_order": 2, "response_type": "yes_no" },
		{ "prompt": "Any comments?", "question_order": 3, "response_type": "free_text" }
	]
}
```

Create submission:

```json
{
	"instrument_id": 5,
	"submitted_at": "2026-03-22T18:00:00Z",
	"answers": [
		{ "instrument_question_id": 9, "value": 4 },
		{ "instrument_question_id": 10, "value": true },
		{ "instrument_question_id": 11, "value": "Feeling better this week" }
	]
}
```

## Postman

Postman files are included in `postman/`.

Import:
- `postman/tti-backend-assessment.postman_collection.json`
- `postman/tti-backend-assessment.postman_environment.json`

In Postman:
1. Click `Import`
2. Import the collection JSON
3. Import the environment JSON
4. Select the `TTI Backend Assessment Local` environment in the top-right dropdown
5. Confirm `base_url` is set to `http://127.0.0.1:8000/api`

Recommended request order:
1. `Create Patient`
2. `Create Instrument`
3. `Create Submission`
4. `List Patient Submissions`
5. `Get Single Submission`
6. `Patient Summary`

The create requests automatically save returned ids into the Postman environment so the later requests can be reused without manually editing ids each time.

## Notes

- MySQL runs in Docker on port `3307`
- session and cache use file drivers to keep setup simple
- demo seed data includes sample patients, one instrument, and multiple submissions for summary testing
- submission answers are stored in typed columns:
	- `answer_integer`
	- `answer_boolean`
	- `answer_text`

## Summary Endpoint

The summary endpoint returns:
- total submissions
- earliest and latest submission date
- per-question aggregates for one patient and one instrument

Aggregation rules:
- `scale_1_5` -> average score
- `yes_no` -> percentage of yes responses
- `free_text` -> count of non-empty responses

## Possible Next Improvements

- add Swagger / OpenAPI docs
- move summary aggregation further into SQL for larger datasets
- containerize entire app
- implement proper auth within routes
