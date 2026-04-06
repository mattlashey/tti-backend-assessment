# Patient Reported Outcomes (PRO) API

This project implements a RESTful API for managing Patient Reported Outcomes (PROs). Built with Laravel 11, it allows patients to submit structured symptom and quality-of-life reports tied to their treatment.

## Setup Instructions

Ensure you have Docker and Docker Compose installed on your local machine.

1. **Start the Docker environment:**
   ```bash
   docker-compose up -d --build
   ```

2. **Install PHP dependencies:**
   ```bash
   docker-compose exec app composer install
   ```

3. **Set up environment variables and generate application key:**
   ```bash
   docker-compose exec app cp .env.example .env
   docker-compose exec app php artisan key:generate
   ```

4. **Run database migrations and seed the database:**
   ```bash
   docker-compose exec app php artisan migrate --seed
   ```
   *(This will create the necessary tables and populate the database with sample patients, instruments, questions, and test submissions.)*

5. **Run tests:**
   ```bash
   docker-compose exec app php artisan test
   ```

6. **API Documentation (Postman):**
   A Postman collection is included in the project locally to make testing the API endpoints easier.
   - Open Postman and click **Import**.
   - Select the `.json` collection file located in your project directory.
   - You can now easily execute the pre-configured requests to test the API endpoints.

## Design Decisions & Trade-offs

1. **Service-Repository Pattern:**
   Business logic is decoupled from Controllers via Services (e.g. `PatientService`, `SubmissionService`). This keeps the Controllers thin and separates HTTP request boundaries from the underlying data management.

2. **The `value` column in answers:** 
   Because answers can be integers, booleans, or strings, storing them as a single `TEXT` column (or `VARCHAR`) is the most common approach. In Laravel, you can easily cast this data on the fly or handle it via SQL (e.g. `CAST(value AS UNSIGNED)` for the `scale_1_5` aggregation in the summary endpoint). This simplifies the database schema and model insertion logic.

3. **Complex Validation on FormRequests:**
   Requests like `StoreSubmissionRequest` implement sophisticated validation logic within the `withValidator` method to ensure all questions belong to the specified instrument and answers strictly match their respective `response_type` (`scale_1_5`, `yes_no`, etc.), preventing invalid data from reaching the database.

4. **Validation & Custom Error Handling:**
   All incoming requests utilize Laravel's `FormRequest` classes to map to strict validation rules (like unique MRNs and mandatory arrays). If validation fails, it intercepts the request and instantly returns a standardized `422 Unprocessable Entity` JSON format with custom, user-friendly error messages designed to gracefully and safely communicate exactly what issues exist, without exposing stack traces.

5. **Eager Loading:**
   To ensure fast response times and avoid the common N+1 query problem, related models (such as loading associated questions when fetching an instrument) are explicitly eager loaded using Eloquent.

## Future Improvements

If I had more time, I would consider the following additions and improvements:

1. **Alternative Approach for Answers Storage:** 
   If we anticipate millions of rows and want strictly optimized mathematical aggregations for the summary endpoint, we could use three distinct nullable columns (`value_int`, `value_bool`, `value_text`) and populate only the one corresponding to the `response_type`. This avoids casting in SQL during expensive aggregation queries. However, for a 3-4 hour project, a single value column is much cleaner to implement and maintain.

2. **API Documentation:** 
   Integrate automated API documentation (e.g., OpenAPI/Swagger) to allow frontend developers to easily test and integrate with the exposed endpoints visually without needing Postman.

3. **Rate Limiting & Authentication:**
   Implement API rate limiting or authentication scaffolding (using Laravel Sanctum, Passport, or Auth0) to protect sensitive healthcare data, ensuring patients or clinicians can only access records securely and legitimately.

4. **Database-Level Aggregation:**
   Refactoring the current Application-Level collections aggregation (which calculates data in PHP memory) to optimized Database-Level SQL aggregations to handle immense patient scale.

5. **Caching Mechanism:**
   Caching the generated summary responses. Since historical patient answers do not change, caching these responses for future requests avoids expensive database lookups and re-computation.