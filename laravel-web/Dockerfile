FROM node:22-alpine AS assets
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

FROM php:8.3-apache
WORKDIR /var/www/html

RUN apt-get update && apt-get install -y --no-install-recommends \
    libzip-dev unzip git curl libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring zip bcmath \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY . .
COPY --from=assets /app/public/build ./public/build

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views bootstrap/cache database public/downloads \
    && touch database/database.sqlite \
    && chown -R www-data:www-data storage bootstrap/cache database \
    && printf "upload_max_filesize=20M\npost_max_size=25M\nmemory_limit=256M\n" > /usr/local/etc/php/conf.d/kurma.ini

# Configure Apache DocumentRoot to /var/www/html/public, AllowOverride All (.htaccess), and dynamic Render PORT
RUN sed -i 's|/var/www/html|/var/www/html/public|g' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && printf '#!/bin/sh\nset -e\nPORT_VAL=${PORT:-8000}\nsed -i "s/80/${PORT_VAL}/g" /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf\nphp artisan migrate --force || true\nphp artisan config:cache\nphp artisan route:cache\nphp artisan view:cache\nexec apache2-foreground\n' > /usr/local/bin/start-render.sh \
    && chmod +x /usr/local/bin/start-render.sh

EXPOSE 8000
CMD ["/usr/local/bin/start-render.sh"]
