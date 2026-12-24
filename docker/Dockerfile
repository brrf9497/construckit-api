FROM php:8.4-fpm-alpine
RUN apk add --no-cache git unzip \
    && docker-php-ext-install pdo_mysql bcmath
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY start.sh /usr/local/bin/start-app
RUN sed -i 's/\r$//' /usr/local/bin/start-app
WORKDIR /var/www/html
CMD ["sh", "/usr/local/bin/start-app"]
