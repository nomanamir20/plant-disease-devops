FROM php:8.2-apache
RUN apt-get update && apt-get -y upgrade && rm -rf /var/lib/apt/lists/*
RUN docker-php-ext-install mysqli
COPY . /var/www/html/
RUN mkdir -p /var/www/html/uploads && chown -R www-data:www-data /var/www/html/uploads
EXPOSE 80
