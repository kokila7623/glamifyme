FROM php:8.2-apache

# PDO MySQL driver + Apache document root pointing at /public
RUN docker-php-ext-install pdo_mysql \
 && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
 && a2enmod headers \
 && printf '<Directory /var/www/html/public>\n  Options -Indexes\n  AllowOverride All\n</Directory>\n' > /etc/apache2/conf-available/glamify.conf \
 && a2enconf glamify

WORKDIR /var/www/html
COPY . /var/www/html
RUN chown -R www-data:www-data /var/www/html && chmod +x docker/entrypoint.sh

# Cloud hosts such as Render tell the container which port to use through $PORT
ENV PORT=80
EXPOSE 80
ENTRYPOINT ["docker/entrypoint.sh"]
