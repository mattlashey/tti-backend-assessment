# Swagger / OpenAPI Documentation

API documentation is available at **/api/documentation** (Swagger UI).

## Setup

1. Run `composer install` (includes `darkaonline/l5-swagger`)
2. Run `php artisan l5-swagger:generate` to generate docs
3. Set `L5_SWAGGER_GENERATE_ALWAYS=true` in `.env` for auto-regeneration in development

## Try it out

The Swagger UI "Try it out" button sends requests to `L5_SWAGGER_CONST_HOST` (default: `APP_URL`). Set this to your API base URL, e.g. `http://localhost:8000` for local development.
