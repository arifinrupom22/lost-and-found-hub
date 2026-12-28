# Lost & Found Hub — production container (PHP 8.3 + Apache + MySQL PDO + Clerk SDK)
# Works on Railway, Render, or any Docker host.

FROM php:8.3-apache

# PHP extensions + Apache modules
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip libcurl4-openssl-dev libonig-dev \
    && docker-php-ext-install pdo_mysql curl mbstring \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# App-wide PHP settings (uploads up to 8 MB, hide errors, Dhaka timezone)
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini

# Apache site config (document root = project root, blocked private folders)
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf

# Start script: makes Apache listen on the platform's PORT variable
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Install PHP dependencies (Clerk Backend SDK) before copying the app
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader --no-scripts

# Application files
COPY --chown=www-data:www-data . /var/www/html

# Writable folders (uploaded photos and optional runtime data)
RUN mkdir -p /var/www/html/assets/uploads /var/www/html/data \
    && chown -R www-data:www-data /var/www/html/assets/uploads /var/www/html/data \
    && chmod -R 775 /var/www/html/assets/uploads /var/www/html/data

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
