FROM php:7.4-apache

# Instala los módulos necesarios de Apache
RUN a2enmod rewrite \
    && a2enmod headers \
    && a2enmod actions \
    && a2enmod alias \
    && a2enmod expires

# Instala las extensiones necesarias de PHP y habilita OPcache
RUN docker-php-ext-install pdo_mysql \
    && docker-php-ext-enable opcache

# Configuración de memoria para servidor de 960 MB:
# límite de workers de Apache y ajustes de PHP (OPcache)
COPY docker/apache-mpm.conf /etc/apache2/mods-available/mpm_prefork.conf
COPY docker/php-optimizacion.ini /usr/local/etc/php/conf.d/zz-lumiere.ini

# Da acceso a la carpeta de configuración de PHP para poder modificar los archivos de configuración
RUN cp -R /usr/local/etc/php/. /config/

# Copia el directorio de la aplicación a la carpeta de trabajo de Apache
COPY . /var/www/html/

# Establece permisos adecuados en el directorio de la aplicación
RUN chown -R www-data:www-data /var/www/html

# Configura el archivo de configuración de Apache para permitir reescrituras de URL
COPY apache-config.conf /etc/apache2/sites-available/000-default.conf

# Habilita el sitio
RUN a2ensite 000-default.conf

# Establece el directorio de trabajo
WORKDIR /var/www/html

# Expone el puerto 80
EXPOSE 80
