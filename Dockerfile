FROM php:8.2-apache

# Enable Apache modules required by .htaccess and security headers
RUN a2enmod rewrite headers

# Allow .htaccess overrides inside /var/www/html
RUN sed -i '/<Directory \/var\/www\/>/,/<\/Directory>/ s/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf

# Verify curl extension is available in base image
RUN php -r "if (!extension_loaded('curl')) { fwrite(STDERR, 'curl extension missing' . PHP_EOL); exit(1); }"

WORKDIR /var/www/html
COPY . /var/www/html/

# Ensure photo upload directory is writable by Apache
RUN mkdir -p /var/www/html/photo \
    && chown -R www-data:www-data /var/www/html/photo \
    && chmod -R 755 /var/www/html \
    && chmod -R 775 /var/www/html/photo

EXPOSE 8080

# Bind Apache dynamically to Render's $PORT at container startup
CMD ["sh", "-c", "PORT=${PORT:-8080}; sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf; sed -i \"s/:80/:${PORT}/\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
