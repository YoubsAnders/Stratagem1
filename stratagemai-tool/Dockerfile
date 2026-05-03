# Multi-stage build for production
# Updated base image to PHP 8.3 to meet maennchen/zipstream-php requirement
FROM php:8.3-fpm-alpine AS base

# Install system dependencies
RUN apk add --no-cache \
    postgresql-dev \
    libpq \
    libzip-dev \
    zip \
    unzip \
    git \
    supervisor \
    bash \
    curl \
    autoconf  \
    make \
    libtool \
    openssl-dev \
    # Dependencies for GD extension
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    && rm -rf /var/cache/apk/*

# Install PHP extensions
# Added 'gd' extension for phpoffice/phpspreadsheet
RUN docker-php-ext-install \
    pdo \
    pdo_pgsql \
    bcmath \
    opcache \
    zip \
    pcntl \
    gd # Added GD extension

# Install Redis extension
RUN pecl install redis && docker-php-ext-enable redis

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Production build stage
FROM base AS production

# Set working directory
WORKDIR /var/www/html

# Copy PHP-FPM configuration
COPY docker/php/php-fpm.conf /usr/local/etc/php-fpm.d/zzz-custom.conf
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-custom.ini

# Copy supervisor configuration
COPY docker/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# Create app user
RUN adduser -D -u 1000 -g 1000 appuser

# Copy composer files first for better caching
COPY --chown=appuser:appuser stratagemai-tool/composer.json stratagemai-tool/composer.lock ./

# Install PHP dependencies (production optimized)
RUN composer install \
    --no-dev \
    --no-scripts \
    --no-autoloader \
    --optimize-autoloader \
    --prefer-dist \
    --no-interaction

# Copy application code
COPY --chown=appuser:appuser stratagemai-tool/. .

# Generate autoloader
RUN composer dump-autoload --optimize --classmap-authoritative

# Create necessary directories and set permissions
RUN mkdir -p storage/logs storage/framework/{cache,sessions,views} bootstrap/cache \
    && chown -R appuser:appuser storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Create startup script
COPY docker/scripts/start.sh /start.sh
RUN chmod 755 /start.sh

# Create the directory for Supervisor logs and set appropriate permissions
RUN mkdir -p /var/log/supervisor && chmod 755 /var/log/supervisor

# Health check (this is an internal Dockerfile healthcheck, docker-compose.yml uses its own)
HEALTHCHECK --interval=30s --timeout=10s --start-period=5s --retries=3 \
    CMD php artisan tinker --execute="echo 'OK';" || exit 1

# Switch to non-root user (UNCOMMENTED)
# USER appuser

# Expose port
EXPOSE 9000

# Start services
CMD ["/start.sh"]