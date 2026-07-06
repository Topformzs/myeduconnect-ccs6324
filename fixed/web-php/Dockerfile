FROM php:8.2-apache

RUN docker-php-ext-install mysqli

# FIX: enable SSL and headers modules
RUN a2enmod rewrite ssl headers

# FIX (CWE-434): upload storage outside web root, not world-writable (mode 750)
RUN mkdir -p /var/uploads && chmod 750 /var/uploads

# FIX: remove Server version disclosure from Apache
RUN echo "ServerTokens Prod" >> /etc/apache2/apache2.conf && \
    echo "ServerSignature Off" >> /etc/apache2/apache2.conf

# Copy Apache vhost config (HTTP redirect + HTTPS)
COPY apache-vhost.conf /etc/apache2/sites-available/000-default.conf

# Generate self-signed TLS certificate (for lab use — use Let's Encrypt in production)
RUN openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
    -keyout /etc/ssl/private/myeduconnect.key \
    -out    /etc/ssl/certs/myeduconnect.crt \
    -subj   "/C=MY/ST=Selangor/L=Cyberjaya/O=MyEduConnect Sdn Bhd/CN=myeduconnect.local"

COPY src/ /var/www/html/

EXPOSE 80 443
