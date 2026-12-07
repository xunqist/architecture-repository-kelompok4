FROM php:8.3-apache

# Ekstensi PHP yang dibutuhkan Laravel + MySQL
RUN apt-get update && apt-get install -y git unzip libzip-dev libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring zip \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Hanya satu MPM (prefork) yang boleh aktif, karena PHP berjalan sebagai modul Apache
RUN rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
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

# Pengerasan: sembunyikan versi PHP/Apache dan detail galat
RUN printf 'expose_php=Off\ndisplay_errors=Off\n' > "$PHP_INI_DIR/conf.d/99-hardening.ini" \
    && sed -i 's/^ServerTokens .*/ServerTokens Prod/; s/^ServerSignature .*/ServerSignature Off/' /etc/apache2/conf-available/security.conf

EXPOSE 80

# Tidak ada config:cache, route:cache, view:cache di sini.
# Sebelum Apache jalan: buang MPM lain, pastikan prefork aktif, cetak daftar MPM.
CMD ["sh", "-c", "rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*; a2enmod mpm_prefork >/dev/null 2>&1 || true; mkdir -p /var/www/html/storage/app/public/foto-anggota /var/www/html/storage/app/public/cover-buku; chown -R www-data:www-data /var/www/html/storage/app/public; php artisan storage:link || true; exec apache2-foreground"]
