# Dockerfile untuk Project CLO 2 - Kamsis
# Menggunakan PHP 8.2 dengan Apache + SSL/HTTPS

FROM php:8.2-apache

# Install ekstensi MySQL dan OpenSSL
RUN apt-get update && apt-get install -y openssl \
    && docker-php-ext-install mysqli pdo pdo_mysql \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Aktifkan mod_rewrite dan mod_ssl Apache
RUN a2enmod rewrite ssl

# Generate Self-Signed SSL Certificate
RUN mkdir -p /etc/apache2/ssl && \
    openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
    -keyout /etc/apache2/ssl/server.key \
    -out /etc/apache2/ssl/server.crt \
    -subj "/C=ID/ST=Indonesia/L=Jakarta/O=Kamsis/OU=CLO2/CN=localhost"

# Copy konfigurasi SSL Apache
COPY ssl.conf /etc/apache2/sites-available/ssl.conf
RUN a2ensite ssl

# Set working directory
WORKDIR /var/www/html

# Copy semua file project ke dalam container
COPY . /var/www/html/

# Set permission yang benar
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Expose port 80 (HTTP) dan 443 (HTTPS)
EXPOSE 80 443

# Jalankan Apache
CMD ["apache2-foreground"]
