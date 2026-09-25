# Image PHP de la plateforme, en trois étapes :
#   base : PHP 8.2-FPM et les extensions requises par Moodle 4.5
#   dev  : image de développement — le code Moodle vient du poste (volume)
#   prod : image de production — Moodle et les plugins sont dans l'image, à une version figée
#
# Construction (depuis mooc-pftmh-docker/) :
#   développement : docker compose build php
#   production    : docker compose -f docker-compose.prod.yml build php
#
# Le contexte de construction est la racine du projet (docker/, scripts/, plugins/).

# ------------------------------------------------------------------ base
FROM php:8.2-fpm AS base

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
    libmagickwand-dev \
    ghostscript \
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

# Lot 6 — imagick (caractéristiques MOOC §3.3 : traitement d'images, PDF annotés des devoirs avec
# ghostscript) et redis (cache applicatif et sessions de Moodle), versions figées.
RUN pecl install imagick-3.7.0 redis-6.0.2 \
    && docker-php-ext-enable imagick redis \
    && rm -rf /tmp/pear

# Réglages PHP (téléversements, OPcache, fuseau) et pool PHP-FPM dimensionné
COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-moodle.ini
COPY docker/php/www-pftmh.conf /usr/local/etc/php-fpm.d/zz-pftmh.conf

WORKDIR /var/www/moodle

# ------------------------------------------------------------------ développement
FROM base AS dev

# OPcache relit les fichiers PHP modifiés (pratique en développement).
ENV PHP_OPCACHE_VALIDATE_TIMESTAMPS=1

# ------------------------------------------------------------------ production
FROM base AS prod

# Version exacte de Moodle installée et testée en local (branche MOODLE_405_STABLE).
ARG MOODLE_COMMIT=11b691cecc36341f3ed074647cff5768d65b0262
ARG MOODLE_BRANCHE=MOODLE_405_STABLE

# Moodle figé sur ce commit, puis les plugins (mêmes versions qu'en développement).
RUN git -c advice.detachedHead=false clone --quiet --branch "$MOODLE_BRANCHE" \
        https://github.com/moodle/moodle.git /var/www/moodle \
    && git -C /var/www/moodle -c advice.detachedHead=false checkout --quiet "$MOODLE_COMMIT"

COPY scripts/installer-plugins.sh /tmp/installer-plugins.sh
COPY plugins /tmp/plugins
RUN PLUGINS_LOCAUX=/tmp/plugins bash /tmp/installer-plugins.sh --sans-maj \
    && rm -rf /tmp/installer-plugins.sh /tmp/plugins

# Configuration (lit le fichier .env, voir docker/moodle/config.php)
COPY docker/moodle/config.php /var/www/moodle/config.php

# Code figé : OPcache ne vérifie plus les dates des fichiers (gain de performance).
ENV PHP_OPCACHE_VALIDATE_TIMESTAMPS=0

# Allège l'image et retire l'historique Git (le code ne se modifie pas en production).
RUN find /var/www/moodle -name '.git' -maxdepth 4 -type d -prune -exec rm -rf {} + \
    && mkdir -p /var/www/moodledata \
    && chown -R www-data:www-data /var/www/moodle /var/www/moodledata

# ------------------------------------------------------------------ Nginx de production
# Même code Moodle que l'image PHP (fichiers statiques servis directement par Nginx).
FROM nginx:1.24 AS web

COPY --from=prod /var/www/moodle /var/www/moodle
COPY docker/nginx/moodle-commun.conf /etc/nginx/moodle-commun.conf
COPY docker/nginx/prod.conf.template /etc/nginx/templates/default.conf.template

# Seules ces variables sont remplacées dans le modèle (sinon Nginx perdrait $uri, $args…).
ENV NGINX_ENVSUBST_FILTER="MOODLE_DOMAINE"
