# Development image for Kafala backend (Laravel 13, PHP 8.3) — includes ffmpeg for video thumbnails.
FROM php:8.3-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libicu-dev ffmpeg \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_mysql zip gd intl bcmath pcntl \
    && rm -rf /var/lib/apt/lists/*

# Large chunked uploads (tus PATCH 2MB chunks) and PDF rendering
RUN { echo "upload_max_filesize=64M"; echo "post_max_size=64M"; echo "memory_limit=512M"; } > /usr/local/etc/php/conf.d/kafala.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
EXPOSE 8000
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000"]
