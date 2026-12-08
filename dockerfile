FROM php:8.5-apache

# PHP 8.5: la version estable actual, con soporte hasta diciembre de 2029.
# PHP 7.4 quedo sin parches de seguridad en noviembre de 2022.
#
# Extensiones que necesita el sistema:
#   pdo_mysql  conexion con MySQL
#   zip        phpspreadsheet (exportacion a Excel)
#   gd         codigos de barras e imagenes de los reportes
#   mbstring   manejo de textos con acentos
# En PHP 8 el Core ya trae dom, xml, simplexml y xmlwriter: no hacen falta
# como extensiones aparte. OPcache tambien viene integrado: no se habilita
# con docker-php-ext-enable, se configura desde el archivo de ini.

RUN apt-get update -o Acquire::Check-Valid-Until=false \
    && apt-get install -y --no-install-recommends --allow-unauthenticated \
        libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql zip gd mbstring \
    && apt-get purge -y --auto-remove \
    && rm -rf /var/lib/apt/lists/*

# Instala los modulos de Apache que usa el sistema
RUN a2enmod rewrite \
    && a2enmod headers \
    && a2enmod actions \
    && a2enmod alias \
    && a2enmod expires

# Configuracion de memoria para servidor de 960 MB:
# limite de workers de Apache y ajustes de PHP (OPcache)
COPY docker/apache-mpm.conf /etc/apache2/mods-available/mpm_prefork.conf
COPY docker/php-optimizacion.ini /usr/local/etc/php/conf.d/zz-lumiere.ini

# Da acceso a la carpeta de configuracion de PHP para poder modificar los archivos de configuracion
RUN cp -R /usr/local/etc/php/. /config/

# Copia el directorio de la aplicacion a la carpeta de trabajo de Apache
COPY . /var/www/html/

# Establece permisos adecuados en el directorio de la aplicacion
RUN chown -R www-data:www-data /var/www/html

# Configura el archivo de configuracion de Apache para permitir reescrituras de URL
COPY apache-config.conf /etc/apache2/sites-available/000-default.conf

# Habilita el sitio
RUN a2ensite 000-default.conf

# Establece el directorio de trabajo
WORKDIR /var/www/html

# Expone el puerto 80
EXPOSE 80
