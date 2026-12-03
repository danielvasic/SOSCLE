# SOSCLE na CodeIgniteru 3.1.13 i PHP-u 8.3 (do 3.12.2026. CodeIgniter 2.1.2 na PHP-u 5.6).
FROM php:8.3-apache
RUN apt-get update \
 && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
 && docker-php-ext-configure gd --with-jpeg --with-freetype \
 && docker-php-ext-install gd mysqli \
 && rm -rf /var/lib/apt/lists/*
COPY php.ini /usr/local/etc/php/conf.d/soscle.ini
COPY apache.conf /etc/apache2/conf-enabled/soscle.conf
RUN a2enmod rewrite headers proxy proxy_http
