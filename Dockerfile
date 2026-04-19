# Dockerfile untuk Project CLO 2 - Kamsis
# Menggunakan PHP 8.2 dengan Apache

FROM php:8.2-apache

# Install ekstensi MySQL yang dibutuhkan
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Aktifkan mod_rewrite Apache (opsional, untuk URL rewriting)
RUN a2enmod rewrite

# Set working directory
WORKDIR /var/www/html

# Copy semua file project ke dalam container
COPY . /var/www/html/

# Set permission yang benar
RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Expose port 80
EXPOSE 80

# Jalankan Apache
CMD ["apache2-foreground"]
