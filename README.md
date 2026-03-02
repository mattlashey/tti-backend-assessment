# TTI Backend Assessment - Patient Questionnaire API

A robust, RESTful API built with Laravel 12 to manage patients, dynamically structured questionnaires (instruments), and track patient submissions over time.

This project was built with a strong focus on data integrity, performance optimization (avoiding N+1 queries, leveraging SQL aggregates), and seamless developer experience.

## 🚀 Quick Start (Docker Environment)

This project uses Laravel / Docker Compose for a reproducible local development environment containing Nginx, PHP-FPM, and MySQL.

**1. Clone the repository and navigate into the directory:**

```bash
git clone https://github.com/sumedhTirodkar1508/tti-backend-assessment.git
cd tti-backend-assessment
git checkout feature/pro-api
```

**2. Set up your environment variables:**

```bash
cp .env.example .env
```

**3. Boot up the Docker containers:**

```bash
docker compose up -d --build
```

**4. Install dependencies and generate the app key:**

```bash
docker compose exec app composer install
docker compose exec app php artisan key:generate
```

**5. Run migrations and seed the database:**
This will create sample patients and a default PHQ-9 Depression Screener instrument for easy testing.

```bash
docker compose exec app php artisan migrate:fresh --seed
```

## 📚 API Documentation (OpenAPI v3)

This project embraces an API-First Design approach.

A complete OpenAPI v3 specification is located in the root directory: openapi.yaml.
To view the interactive documentation:

- Option A: Copy the contents of openapi.yaml and paste it into editor.swagger.io.

- Option B: Import the file TTI_Assessment.postman_collection.json directly into Postman.

## 🧪 Automated Testing

The application includes a suite of PHPUnit Feature Tests covering both the "Happy Path" and "Sad Path" of the core endpoints. To ensure the tests run lightning-fast and do not mutate the local MySQL database, they are configured to run in an isolated, in-memory SQLite database.

Run the test suite:

```bash
docker compose exec -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: app php artisan test
```

## 🏗️ Design Decisions & Trade-offs

1. Database Normalization & Flexibility
   Instead of lazily dumping submission answers into a JSON column, the submission_answers table is strictly normalized with value_int, value_bool, and value_text columns. This enforces strict data types at the database level and allows for lightning-fast SQL aggregations.

    Composite indexes (patient_id, instrument_id, submitted_at) were added to ensure the Summary endpoint remains performant even with millions of rows.

2. High-Performance Aggregations
   The GET /patients/{patient}/summary endpoint anticipates that patients will submit the same instrument multiple times. Instead of retrieving all records and looping through them in PHP (which consumes massive memory), the API uses raw SQL AVG() and SUM() aggregates. The database engine crunches the math, keeping the API stateless and incredibly fast.

3. Eager Loading (Preventing N+1)
   To prevent the classic N+1 query problem, endpoints returning collections utilize Eloquent's eager loading (->with(['instrument'])), ensuring that returning 100 submissions only ever requires exactly 2 database queries.

4. Robust Validation & Custom Error Handling
    - Dynamic Validation: Form Requests strictly validate incoming answers against the response_type defined in the database for that specific question (e.g., ensuring a scale_1_5 question receives an integer between 1 and 5). Free text responses are securely capped at 5,000 characters to prevent database overflow.
    - Clean Exception Rendering: Laravel's default stack traces are intercepted in bootstrap/app.php to return clean, industry-standard JSON responses (e.g., returning {"message": "Patient not found."} instead of a generic HTML page).

5. Security & Rate Limiting
    - Mass Assignment: All models explicitly define their $fillable attributes.
    - Rate Limiting: The API is protected by a dynamic rate limiter. The limit can be adjusted on the fly without changing code by updating the API_RATE_LIMIT variable in the .env file.

## 🔮 What I'd Add With More Time

- Clinical Cooldowns (Time Limits): Implementing business logic to prevent a patient from submitting the same instrument too frequently (e.g., locking a specific questionnaire for 7 days after submission) to align with clinical best practices.

- Advanced Redis Caching: Instruments (questionnaires) are read-heavy but rarely change. Caching the GET /instruments payloads in Redis would drastically reduce database load. Furthermore, caching the Patient Summary results and only invalidating that cache upon a new submission would optimize reporting.

- Authentication Scaffolding: Implementing Laravel Sanctum token-based authentication to secure endpoints, ensuring only authorized clinical staff can submit or view sensitive patient data.

- CI/CD Pipeline: A GitHub Actions workflow to automatically run PHPUnit tests and static analysis (PHPStan) on every pull request.
