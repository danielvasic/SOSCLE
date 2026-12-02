# SOSCLE: CodeIgniter 2.1.2 s izravnim mysql_* pozivima, zato PHP 5.6 (stretch je u arhivi).
# Stretch arhiv je potpisan i istekim stretch kljucevima i vazecim buster/bullseye kljucevima:
# te uzimamo iz bullseye slike, pa apt i dalje provjerava potpis.
FROM debian:bullseye-slim AS keys

FROM php:5.6-apache
COPY --from=keys /etc/apt/trusted.gpg.d/ /etc/apt/trusted.gpg.d/
RUN printf 'deb http://archive.debian.org/debian stretch main\ndeb http://archive.debian.org/debian-security stretch/updates main\n' > /etc/apt/sources.list \
 && apt-get -o Acquire::Check-Valid-Until=false update \
 && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
 && docker-php-ext-configure gd --with-jpeg-dir=/usr --with-png-dir=/usr --with-freetype-dir=/usr \
 && docker-php-ext-install gd mysql mysqli \
 && rm -rf /var/lib/apt/lists/*
COPY php.ini /usr/local/etc/php/conf.d/soscle.ini
COPY apache.conf /etc/apache2/conf-enabled/soscle.conf
RUN a2enmod rewrite headers
