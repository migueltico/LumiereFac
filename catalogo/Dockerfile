FROM php:8.5-apache

# PHP 8.5: la version estable actual, con soporte hasta diciembre de 2029.
# PHP 7.4 quedo sin parches de seguridad en 2022.
#
# El catalogo solo necesita PHP: el HTML lo genera el servidor y el navegador
# solo agrega la interactividad. No hay Node, ni runtime de JavaScript, ni
# framework, ni compilacion de extensiones.
RUN a2enmod rewrite headers expires

COPY docker/apache-mpm.conf /etc/apache2/mods-available/mpm_prefork.conf
COPY docker/php-optimizacion.ini /usr/local/etc/php/conf.d/zz-tienda.ini

COPY . /var/www/html/

# Si se monta un volumen con storage/, el catalogo de ese volumen manda.
RUN mkdir -p /var/www/html/storage \
    && chown -R www-data:www-data /var/www/html \
    && chmod 0775 /var/www/html/storage

COPY apache-config.conf /etc/apache2/sites-available/000-default.conf
RUN a2ensite 000-default.conf

WORKDIR /var/www/html
EXPOSE 80
