FROM composer:2 AS dependencies

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader

FROM php:8.3-apache

WORKDIR /var/www/html

RUN apt-get update \
    && apt-get install -y --no-install-recommends libcurl4-openssl-dev \
    && docker-php-ext-install mysqli curl \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod rewrite

COPY . /var/www/html
COPY --from=dependencies /app/vendor/ /var/www/html/vendor/

RUN printf '%s\n' \
    '<Directory /var/www/html>' \
    '    AllowOverride All' \
    '    Require all granted' \
    '</Directory>' \
    'DirectoryIndex Tugas.html index.php index.html' \
    > /etc/apache2/conf-available/zz-app.conf \
    && a2enconf zz-app \
    && mkdir -p /var/www/html/uploads/resep \
    && chown -R www-data:www-data /var/www/html/uploads

EXPOSE 8080

CMD ["sh", "-c", "port=\"${PORT:-8080}\"; sed -ri \"s/^Listen 80$/Listen ${port}/\" /etc/apache2/ports.conf; sed -ri \"s/\\*:80/*:${port}/\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
