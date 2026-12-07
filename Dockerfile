FROM php:8.4-apache

ARG HOST_GID=1000

RUN groupadd --gid "${HOST_GID}" hostwritable \
    && usermod --append --groups hostwritable www-data

RUN apt-get update && apt-get install -y libicu-dev libzip-dev unzip \
    && docker-php-ext-install intl mysqli pdo_mysql zip \
    && a2enmod rewrite

# Xdebug : installé mais désactivé par défaut (activé à la demande via XDEBUG_MODE)
RUN pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && echo "xdebug.mode=off" > /usr/local/etc/php/conf.d/zz-xdebug.ini

RUN docker-php-ext-install pcntl

# CodeIgniter sert le site depuis le dossier /public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf