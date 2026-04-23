#!/bin/sh
set -e

echo "==> Waiting for MySQL at ${DB_HOST}:${DB_PORT}..."
until php -r "
try {
    new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s', getenv('DB_HOST'), getenv('DB_PORT') ?: '3306', getenv('DB_DATABASE')),
        getenv('DB_USERNAME'),
        getenv('DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (Exception \$e) {
    exit(1);
}
" 2>/dev/null; do
    printf '    still waiting...\n'
    sleep 2
done

echo "==> Generating application key..."
php artisan key:generate --force --quiet

echo "==> Running migrations..."
php artisan migrate --force --quiet

# Seed only when the patients table is empty (idempotent on restart).
PATIENT_COUNT=$(php artisan tinker --execute="echo \App\Models\Patient::count();" 2>/dev/null | grep -E '^[0-9]+$' || echo "0")
if [ "$PATIENT_COUNT" = "0" ]; then
    echo "==> Seeding database..."
    php artisan db:seed --force --quiet
else
    echo "==> Database already seeded, skipping."
fi

echo "==> API ready at http://localhost:8000/api"
exec php artisan serve --host=0.0.0.0 --port=8000
