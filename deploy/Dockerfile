FROM composer:2 AS dependencies
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-plugins --prefer-dist --optimize-autoloader

FROM php:8.3-apache-bookworm
RUN apt-get update \
    && apt-get install -y --no-install-recommends openssl curl \
    && rm -rf /var/lib/apt/lists/* \
    && a2enmod ssl \
    && a2dissite 000-default \
    && echo 'Listen 8195' > /etc/apache2/ports.conf \
    && echo 'post_max_size=12M' > /usr/local/etc/php/conf.d/links.ini \
    && php -r 'exit(extension_loaded("pdo_sqlite") && extension_loaded("openssl") ? 0 : 1);' \
    && command -v curl && command -v openssl
WORKDIR /var/www/html
COPY deploy/apache.conf /etc/apache2/sites-enabled/links.conf
COPY --from=dependencies /app/vendor/ ./vendor/
COPY src/ ./src/
COPY bin/setup.php ./bin/
COPY public/ ./public/
COPY deploy/start.sh /usr/local/bin/start-links
RUN chmod 755 /usr/local/bin/start-links
EXPOSE 8195
CMD ["start-links"]
