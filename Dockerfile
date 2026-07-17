# Dockerfile - PHP + Apache for Expense Tracker

FROM php:8.2-apache

# Install required PHP extensions
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Enable Apache mod_rewrite (if you use pretty URLs later)
RUN a2enmod rewrite

# Set working directory
WORKDIR /var/www/html

# Copy app code into the container
COPY . /var/www/html

# Ensure writable directories for logs and uploads
RUN mkdir -p /var/www/html/logs /var/www/html/uploads/receipts \
    && chown -R www-data:www-data /var/www/html/logs /var/www/html/uploads \
    && chmod -R 755 /var/www/html/logs /var/www/html/uploads

# Set recommended PHP.ini values (optional, but safe)
RUN { \
    echo "display_errors=On"; \
    echo "log_errors=On"; \
    echo "error_reporting=E_ALL"; \
} > /usr/local/etc/php/conf.d/php-dev.ini

# Apache will listen on port 80 (container side)
EXPOSE 80