FROM php:8.2-apache

RUN docker-php-ext-install mysqli

COPY src/ /var/www/html/

# Intentional misconfiguration: world-writable uploads directory (CWE-732)
RUN mkdir -p /var/www/html/uploads && chmod 777 /var/www/html/uploads

RUN a2enmod rewrite
EXPOSE 80
