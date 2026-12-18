FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libcurl4-openssl-dev \
    && docker-php-ext-install curl \
    && apt-get clean && rm -rf /var/lib/apt/lists/*
COPY funzioni.php index.php gruppi.php contatti.php chat.php ripristina.php stile.css /var/www/html/
RUN chown -R www-data:www-data /var/www/html
EXPOSE 80
