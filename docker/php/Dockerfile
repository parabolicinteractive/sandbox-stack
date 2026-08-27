# FrankenPHP: the Caddy web server and the PHP runtime in one process. It
# replaces both nginx and php-fpm. Laravel Octane drives it in worker mode,
# booting the framework once and reusing it across requests instead of
# rebuilding it per request.
FROM dunglas/frankenphp:1.12-php8.4-alpine

# install-php-extensions ships in the image and pulls its own build
# dependencies, so there is no PHPIZE_DEPS dance to clean up afterwards.
# opcache matters more here than under php-fpm: worker mode keeps compiled
# code resident for the life of the worker.
RUN install-php-extensions pdo_pgsql pcntl redis opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/server
