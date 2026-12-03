FROM php:8.3-apache

RUN docker-php-ext-install mysqli \
    && a2enmod rewrite headers \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && printf '\nServerName localhost\n' >> /etc/apache2/apache2.conf

COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

COPY . /var/www/html

RUN mkdir -p /var/www/html/uploads /var/www/html/logs /var/www/html/downloads /var/www/html/storage/softcopy \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/logs /var/www/html/downloads /var/www/html/storage

ENV PORT=10000
EXPOSE 10000

CMD ["/entrypoint.sh"]
