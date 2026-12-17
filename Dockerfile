
# =====================================================
# ROSEWELL LOGISTICS
# Laravel 12 | PHP 8.2 | Render | PostgreSQL
# =====================================================

FROM php:8.2-apache-bookworm

# Environment configuration
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /var/www/html

# 1. Install system dependencies and PHP extensions
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libcurl4-openssl-dev \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libicu-dev \
        libonig-dev \
        libpq-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j2 \
        bcmath \
        curl \
        exif \
        gd \
        intl \
        mbstring \
        opcache \
        pcntl \
        pdo_pgsql \
        zip \
    && a2enmod rewrite headers \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' \
        'upload_max_filesize=30M' \
        'post_max_size=35M' \
        'memory_limit=512M' \
        'max_execution_time=300' \
        'display_errors=Off' \
        'log_errors=On' \
        'opcache.enable=1' \
        'opcache.memory_consumption=128' \
        'opcache.max_accelerated_files=10000' \
        'opcache.validate_timestamps=0' \
        > "$PHP_INI_DIR/conf.d/rosewell.ini" \
    && rm -rf /var/lib/apt/lists/*

# 2. Verify required extensions
RUN php -r 'foreach (["bcmath","curl","dom","exif","gd","intl","mbstring","pdo_pgsql","simplexml","xml","xmlreader","xmlwriter","zip"] as $e) { if (!extension_loaded($e)) { fwrite(STDERR, "Missing PHP extension: ".$e.PHP_EOL); exit(1); } }' \
    && php -m | grep -qi 'Zend OPcache' \
    && echo "All required PHP extensions verified successfully."

# 3. Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# 4. Copy Laravel application
COPY . .

# 5. Install production Composer dependencies
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-progress

# 6. Create Laravel storage directories
RUN mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        storage/app/google \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

# 7. Apache configuration
COPY docker/000-default.conf \
    /etc/apache2/sites-available/000-default.conf

# 8. Render startup script
COPY docker/render-entrypoint.sh \
    /usr/local/bin/render-entrypoint

RUN chmod +x /usr/local/bin/render-entrypoint

# 9. Render port
EXPOSE 10000

# 10. Start Laravel application
CMD ["/usr/local/bin/render-entrypoint"]
