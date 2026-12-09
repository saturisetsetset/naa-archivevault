# NAA ArchiveVault by Faa — container image for Render / Railway / Fly / any Docker host
FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers

# Listen on the port the platform gives us (Render sets PORT, default 10000; locally 80)
ENV PORT=80
RUN sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf

COPY docker/php.ini /usr/local/etc/php/conf.d/archivevault.ini
COPY . /var/www/html/
RUN mkdir -p /var/www/html/uploads \
 && chown -R www-data:www-data /var/www/html/uploads

WORKDIR /var/www/html
