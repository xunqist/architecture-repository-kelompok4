FROM php:8.3-apache

# Ekstensi PHP yang dibutuhkan Laravel + MySQL
RUN apt-get update && apt-get install -y git unzip libzip-dev libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

RUN a2dismod mpm_event mpm_worker || true \
    && a2enmod mpm_prefork

# Apache membaca folder public/
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80

# Tidak ada config:cache, route:cache, view:cache di sini.
CMD ["sh", "-c", "echo '--- MPM aktif ---'; ls /etc/apache2/mods-enabled | grep -i mpm; grep -rn 'LoadModule mpm' /etc/apache2 2>/dev/null; echo '--- variabel APACHE ---'; env | grep -i '^APACHE'; php artisan storage:link || true; apache2-foreground"]
