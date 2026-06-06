# Build from the official PHP-Apache image
FROM php:8.2-apache

# Install the PDO MySQL extension for database connectivity
RUN docker-php-ext-install pdo_mysql

# Enable Apache mod_rewrite for our .htaccess routing
RUN a2enmod rewrite

# Copy all project files from the current directory to the container
COPY . /var/www/html/

# Set working directory
WORKDIR /var/www/html/

# Ensure Apache can write to the assets folder (for uploads)
RUN chown -R www-data:www-data /var/www/html/assets && \
    chmod -R 755 /var/www/html/assets

# Use the default production configuration
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# (Optional) Log output to Docker logs
RUN ln -sf /dev/stdout /var/log/apache2/access.log && \
    ln -sf /dev/stderr /var/log/apache2/error.log
