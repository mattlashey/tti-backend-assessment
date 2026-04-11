# Wave Health API - Clinical Data Tracking System

This repository contains a robust, scalable API built with **PHP 8.4** and **Laravel 11** to manage patients, instruments, submissions, and clinical analytics.

---

## 1. Setup Instructions

The project is fully containerized using **Docker** to ensure a consistent environment across all development machines.

### Prerequisites
* **Docker** and **Docker Compose** installed.
* Ports **8000** (Nginx) and **3306** (MySQL) must be available.

### Installation Steps
1. **Clone and Enter the Directory:**
   `git clone <repository-url>`
2. **Environment Setup:**
   `cp .env.example .env`
3. **Start the Containers:**
   `docker-compose up -d --build`
4. **Install Dependencies & Initialize:**
   `docker-compose exec app composer install`
   `docker-compose exec app php artisan key:generate`
   `docker-compose exec app php artisan migrate --seed`
5. **Run Tests:**
   `docker-compose exec app php artisan test`

---

## 2. Code Quality & Linting

To maintain a consistent coding style (PSR-12) and ensure clean, readable code, the project uses **Laravel Pint**.

* **Run Style Check:** `docker-compose exec app composer lint`
* **Format Code Automatically:** `docker-compose exec app ./vendor/bin/pint`

---

## 3. API Documentation (Swagger)

The API is documented using the OpenAPI 3.0.0 specification. You can find the raw specification in `openapi.json`.

### How to View Visually
1. Open [Swagger Editor](https://editor.swagger.io/).
2. File > Import File > Select `openapi.json` from this project.
3. Use the **"Try it out"** feature to test endpoints directly against `http://localhost:8000/api`.

### Core Endpoints
* **POST** `/instruments`: Create survey structures.
* **POST** `/patients/{id}/submissions`: Record patient data.
* **GET** `/patients/{id}/summary`: View clinical analytics.

---

## 4. Design Decisions & Trade-offs

### 3NF Relational Database Schema
Separating `instruments`, `questions`, and `answers` guarantees **referential integrity**. While joins are required, indexing ensures high performance for medical data consistency.

### Repository Pattern
All SQL logic lives in `DatabaseSubmissionRepository`. This decouples the database from the Controller, making the app testable and database-agnostic.

### Server-Side Analytics Math
Calculations are performed in **SQL** (`CASE`/`AVG`). This prevents "Out of Memory" errors in PHP by letting the database handle the heavy lifting for large datasets.

---

## 5. Future Improvements & Roadmap

* **Caching:** Integrate **Redis** to cache summary results.
* **Soft Deletes:** Enable `SoftDeletes` for medical record auditability.
* **API Versioning:** Implement `/api/v1/` for backward compatibility.