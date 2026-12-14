FROM php:8.2-apache

# Install PHP extensions & Composer for true Web Push (VAPID / RFC 8030)
RUN apt-get update && apt-get install -y --no-install-recommends libgmp-dev unzip git \
    && docker-php-ext-install gmp \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1
RUN mkdir -p /opt/woodson-vendor \
    && printf '{"require":{"minishlink/web-push":"^9.0"}}\n' > /opt/woodson-vendor/composer.json \
    && composer install --working-dir=/opt/woodson-vendor --no-interaction --no-dev --prefer-dist --optimize-autoloader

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

# Ensure mounted volumes are writable by www-data and start the background push reminder loop
RUN printf '#!/bin/sh\nset -e\nmkdir -p /var/www/html/study/data/verse_cache\nchown -R www-data:www-data /var/www/html/study/data\n(while true; do sleep 60; su -s /bin/sh www-data -c "php /var/www/html/study/push-cron.php" >/dev/null 2>&1 || true; done) &\nexec docker-php-entrypoint "$@"\n' \
    > /usr/local/bin/woodson-entrypoint.sh \
    && chmod +x /usr/local/bin/woodson-entrypoint.sh

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD curl -fsS http://localhost/ > /dev/null || exit 1

ENTRYPOINT ["/usr/local/bin/woodson-entrypoint.sh"]
CMD ["apache2-foreground"]
