FROM php:8.2-apache

# Enable Apache modules needed for .htaccess routing and security headers
RUN a2enmod rewrite headers

# Allow .htaccess overrides in /var/www/html and harden Apache config
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && printf 'ServerName localhost\n\n<Directory "/var/www/html/study/data">\n    Require all denied\n</Directory>\n' \
       > /etc/apache2/conf-available/woodson.conf \
    && a2enconf woodson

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

# Ensure mounted volumes (e.g. Portainer named volumes or bind mounts) are writable by www-data at runtime
RUN printf '#!/bin/sh\nset -e\nmkdir -p /var/www/html/study/data/verse_cache\nchown -R www-data:www-data /var/www/html/study/data\nexec docker-php-entrypoint "$@"\n' \
    > /usr/local/bin/woodson-entrypoint.sh \
    && chmod +x /usr/local/bin/woodson-entrypoint.sh

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD curl -fsS http://localhost/ > /dev/null || exit 1

ENTRYPOINT ["/usr/local/bin/woodson-entrypoint.sh"]
CMD ["apache2-foreground"]
