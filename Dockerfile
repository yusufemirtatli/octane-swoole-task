FROM php:8.2-cli

RUN apt-get update && apt-get install -y \
    libzip-dev unzip git curl libonig-dev libxml2-dev libssl-dev pkg-config libcurl4-openssl-dev libpng-dev libjpeg-dev libfreetype6-dev libpq-dev libsqlite3-dev zlib1g-dev libicu-dev g++ libxslt-dev \
    && docker-php-ext-configure zip \
    && docker-php-ext-install zip pdo_mysql mbstring xml intl xsl bcmath opcache pcntl

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN pecl install swoole && docker-php-ext-enable swoole

WORKDIR /var/www/html

RUN usermod -u 1000 www-data

EXPOSE 8000

CMD ["php", "artisan", "octane:start", "--server=swoole", "--host=0.0.0.0", "--port=8000"]
