FROM php:8.3-apache

# mod_rewrite encaminha as rotas para public/index.php; pdo_mysql conecta ao MySQL.
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite \
    && mkdir -p /var/lib/gestao-condominio \
    && chown -R www-data:www-data /var/lib/gestao-condominio

COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/entrypoint.sh /usr/local/bin/app-entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/app-entrypoint.sh && chmod +x /usr/local/bin/app-entrypoint.sh

WORKDIR /var/www/html
COPY . /var/www/html

# O entrypoint inicializa o banco e depois entrega o processo ao Apache.
ENTRYPOINT ["/usr/local/bin/app-entrypoint.sh"]
CMD ["apache2-foreground"]
