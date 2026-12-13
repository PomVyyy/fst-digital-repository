FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql \
    && (a2dismod -f mpm_event mpm_worker || true) \
    && rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
    && a2enmod mpm_prefork headers \
    && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername \
    && apache2ctl -t

# Allow PDF uploads up to 20 MB (plus form overhead)
RUN printf "upload_max_filesize = 25M\npost_max_size = 26M\nmax_execution_time = 60\n" \
    > /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/html
COPY . /var/www/html/

RUN sed -i 's/\r$//' /var/www/html/docker-entrypoint.sh \
    && chmod +x /var/www/html/docker-entrypoint.sh \
    && mkdir -p /var/www/html/uploads/documents /var/www/html/database/sessions \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/database

EXPOSE 80
ENTRYPOINT ["/var/www/html/docker-entrypoint.sh"]
