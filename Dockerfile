# Intentionally pinned for an isolated security-validation lab.
# PHP 8.5.11 predates the fixes in 8.5.12 for CVE-2026-109618/109619.
FROM php:8.5.11-apache

RUN a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' \
        /etc/apache2/sites-available/000-default.conf \
        /etc/apache2/apache2.conf

COPY docker/lab.ini /usr/local/etc/php/conf.d/90-stockroom.ini
COPY docker/apache-lab.conf /etc/apache2/conf-available/stockroom-lab.conf
RUN a2enconf stockroom-lab

WORKDIR /var/www/html
COPY --chown=www-data:www-data . /var/www/html

EXPOSE 80

