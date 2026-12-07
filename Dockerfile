FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y libpq-dev libonig-dev \
    && docker-php-ext-install pdo_pgsql mbstring \
    && rm -rf /var/lib/apt/lists/*

# Konfigurasi output buffering PHP
RUN printf "output_buffering = 4096\n" \
    > /usr/local/etc/php/conf.d/custom.ini

COPY . /var/www/html/

RUN cp /var/www/html/config/database.railway.php \
       /var/www/html/config/database.php

RUN printf '<DirectoryMatch "^/var/www/html/(config|database|includes)(/|$)">\nRequire all denied\n</DirectoryMatch>\n' \
    > /etc/apache2/conf-available/protect-files.conf \
    && a2enconf protect-files

RUN chown -R www-data:www-data /var/www/html

EXPOSE 80

CMD ["apache2-foreground"]