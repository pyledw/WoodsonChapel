FROM php:8.2-apache

# Enable Apache modules needed for .htaccess routing and security headers
RUN a2enmod rewrite headers

# Allow .htaccess overrides in /var/www/html
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Copy website and /study app
COPY . /var/www/html/

# Ensure persistent data directory exists and is owned by www-data
RUN mkdir -p /var/www/html/study/data/verse_cache \
    && chown -R www-data:www-data /var/www/html/study/data \
    && chmod -R 755 /var/www/html/study/data

# Remove Docker/Git metadata from web root
RUN rm -rf /var/www/html/.git \
    /var/www/html/.gitignore \
    /var/www/html/.dockerignore \
    /var/www/html/Dockerfile \
    /var/www/html/docker-compose.yml \
    /var/www/html/README.md

EXPOSE 80
