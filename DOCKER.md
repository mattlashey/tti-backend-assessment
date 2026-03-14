# Docker Setup

## Prerequisites

- Docker
- Docker Compose

## Quick Start

```bash
# Build and start
docker compose up --build -d

# Seed sample data (run once)
docker compose exec app php artisan db:seed
```

API base URL: **http://localhost:8000/api**

## Services

| Service | Port | Description |
|---------|------|-------------|
| app    | 8000 | Laravel API (PHP 8.4) |
| mysql  | 3306 | MySQL 8.4 |

## Useful Commands

```bash
# Run migrations
docker compose exec app php artisan migrate --force

# Run seeders
docker compose exec app php artisan db:seed

# Access MySQL
docker compose exec mysql mysql -u pro_user -ppro_password pro_api
```

## Environment

MySQL credentials (for app connection):
- Database: `pro_api`
- User: `pro_user`
- Password: `pro_password`
- Host: `mysql` (internal Docker network)
