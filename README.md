# TTI Backend Assessment

A Laravel 11 + PHP 8.4 + MySQL 8 API for managing patient-reported outcomes (PROs).

## Tech Stack

* PHP 8.4
* Laravel 11
* MySQL 8
* Docker / Docker Compose

## Prerequisites

Make sure you have installed:

* Docker Desktop
* Git

## Setup

### 1. Clone the repository

```bash
git clone <repo-url>
cd tti-backend-assessment
```

### 2. Start the containers

```bash
docker compose up -d --build
```

### 3. Install dependencies

```bash
docker compose exec app composer install
```

### 4. Generate the Laravel application key

```bash
docker compose exec app php artisan key:generate
```

### 5. Run migrations and seed sample data

```bash
docker compose exec app php artisan migrate:fresh --seed
```

## Run the API

* Health check: `http://localhost:8080/api/health`

## Important API Testing Note

When testing with Postman or `curl`, always send these headers:

* `Accept: application/json`
* `Content-Type: application/json`

This ensures validation errors are returned as JSON instead of HTML redirects.

## Database Access

Use the following connection details if you want to inspect the database locally:

* Host: `127.0.0.1`
* Port: `3307`
* Database: `pro_api`
* Username: `pro`
* Password: `pro`

You can also connect from inside Docker:

```bash
docker compose exec db mysql -u pro -p pro_api
```

Password:

```text
pro
```

## Available Endpoints

### Create a patient

`POST /api/patients`

### Create an instrument with questions

`POST /api/instruments`

### Submit a completed instrument for a patient

`POST /api/patients/{patient}/submissions`

### List submissions for a patient

`GET /api/patients/{patient}/submissions`

### Get a single submission with all answers

`GET /api/patients/{patient}/submissions/{submission}`

### Get aggregate summary for a patient and instrument

`GET /api/patients/{patient}/summary?instrument_id={id}`

## Validation Rules

The API enforces the following rules:

* `medical_record_number` must be unique across patients
* submissions must reference a valid patient and instrument
* all questions in the selected instrument must be answered
* answers must match the question response type:

  * `scale_1_5`: integer between 1 and 5
  * `yes_no`: boolean
  * `free_text`: string (may be empty)

## Response Behavior

### Success

* `200 OK` for successful GET requests
* `201 Created` for successful POST requests

### Errors

* `422 Unprocessable Entity` for validation failures
* `404 Not Found` for missing resources

Validation errors are returned as JSON with:

* `message`
* `errors`

## Project Structure

```text
app/
  Http/
    Controllers/
    Requests/
    Resources/
  Models/
  Repositories/
  Services/

database/
  migrations/
  seeders/

routes/
  api.php
```

## Useful Commands

### Show all registered routes

```bash
docker compose exec app php artisan route:list
```

### Reset the database and reseed

```bash
docker compose exec app php artisan migrate:fresh --seed
```

### Clear Laravel caches

```bash
docker compose exec app php artisan optimize:clear
```

### View application logs

```bash
docker compose exec app tail -n 200 storage/logs/laravel.log
```

## Notes

* The project uses a normalized relational schema with separate tables for patients, instruments, questions, submissions, and answers.
* Answers are stored in typed columns:

  * `value_number`
  * `value_boolean`
  * `value_text`
* Submission creation is wrapped in a database transaction to keep writes atomic.
