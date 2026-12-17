
#!/bin/sh
set -eu

# Use Render's assigned port
PORT="${PORT:-10000}"

sed -i "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

cd /var/www/html
# Clear Laravel cached configuration and routes
php artisan config:clear
php artisan route:clear

echo "Laravel configuration and routes cleared."

# Create Laravel storage directories
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/app/google \
    bootstrap/cache

# Load Google service account credentials when configured
if [ -n "${GOOGLE_SHEETS_CREDENTIALS_BASE64:-}" ]; then
    printf '%s' "$GOOGLE_SHEETS_CREDENTIALS_BASE64" \
        | base64 -d > storage/app/google/service-account.json
    chmod 600 storage/app/google/service-account.json
fi

# Set Laravel permissions
chown -R www-data:www-data storage bootstrap/cache

# Prepare production application
php artisan config:clear

# Run database migrations
php artisan migrate --force

# Create dispatch administrator if not already present
php artisan db:seed --force

# Cache compiled Blade views
php artisan view:cache

# Start Apache
exec apache2-foreground
