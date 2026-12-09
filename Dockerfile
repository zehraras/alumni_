FROM php:8.2-cli

RUN apt-get update && apt-get install -y libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY . /var/www/html

RUN chmod +x /var/www/html/docker-entrypoint.sh /var/www/html/migrate.sh /var/www/html/seed.sh \
    && mkdir -p /var/www/html/logs /var/www/html/data /tmp/alumni_data \
    && chmod -R 777 /var/www/html/logs /var/www/html/data /tmp/alumni_data

EXPOSE 8000

CMD ["/var/www/html/docker-entrypoint.sh"]
