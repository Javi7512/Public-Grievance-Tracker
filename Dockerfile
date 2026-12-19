# Local development image; do not use PHP's built-in server in production.
FROM php:8.3-cli-bookworm

RUN docker-php-ext-install mysqli
WORKDIR /app

COPY *.php ./
COPY public/ public/
COPY scripts/ scripts/

RUN mkdir -p /app/storage/uploads \
    && chown -R www-data:www-data /app/storage \
    && chmod 700 /app/storage/uploads

USER www-data
EXPOSE 8000
CMD ["php", "-d", "upload_max_filesize=5M", "-d", "post_max_size=8M", "-S", "0.0.0.0:8000", "-t", "public"]
