FROM php:8.2-fpm

# Dépendances système pour compiler les extensions PHP
RUN apt-get update && apt-get install -y \
    libzip-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libicu-dev \
    libxml2-dev \
    libxslt1-dev \
    libsodium-dev \
    libonig-dev \
    libcurl4-openssl-dev \
    unzip \
    git \
    && rm -rf /var/lib/apt/lists/*

# Extensions requises par Moodle 4.5 (cf. vérifications serveur du CSC)
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        mysqli \
        gd \
        intl \
        zip \
        xsl \
        soap \
        opcache \
        exif \
        sodium \
        mbstring \
        curl \
        xml \
        dom \
        simplexml

# OPcache — recommandé par la vérification serveur Moodle
COPY php.ini /usr/local/etc/php/conf.d/zz-moodle.ini

WORKDIR /var/www/moodle
