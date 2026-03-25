# ============================================================
# apache/Dockerfile — Imatge d'Apache amb PHP 8.3
# Base: php:8.3-apache (oficial de Docker Hub)
# ============================================================
# Rol dins l'arquitectura:
#   · Processa els fitxers PHP de l'aplicació
#   · Pertany a DUES xarxes Docker:
#       - xarxa-frontend: rep peticions de Nginx
#       - xarxa-backend:  connecta amb MariaDB
#   · Mai exposat directament a Internet (Nginx fa de proxy)
# ============================================================

FROM php:8.3-apache

# ---- Extensions PHP necessàries ----
# pdo_mysql: necessari per connectar a MariaDB via PDO
# opcache:   accelerador de bytecode PHP (millora el rendiment)
# mbstring:  gestió de strings multibyte (necessari per utf8mb4)
RUN apt-get update && apt-get install -y \
    libonig-dev \
    && docker-php-ext-install pdo pdo_mysql opcache mbstring

# ---- Configuració d'OPcache (rendiment) ----
RUN { \
    echo 'opcache.enable=1'; \
    echo 'opcache.memory_consumption=128'; \
    echo 'opcache.interned_strings_buffer=8'; \
    echo 'opcache.max_accelerated_files=4000'; \
    echo 'opcache.revalidate_freq=2'; \
    echo 'opcache.fast_shutdown=1'; \
} > /usr/local/etc/php/conf.d/opcache.ini

# ---- Configuració de PHP per a producció ----
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" && \
    sed -i 's/expose_php = On/expose_php = Off/' "$PHP_INI_DIR/php.ini" && \
    sed -i 's/upload_max_filesize = 2M/upload_max_filesize = 10M/' "$PHP_INI_DIR/php.ini" && \
    sed -i 's/post_max_size = 8M/post_max_size = 12M/' "$PHP_INI_DIR/php.ini"
# expose_php = Off → no filtrem la versió PHP a les capçaleres HTTP

# ---- Mòduls d'Apache necessaris ----
# rewrite:  necessari per a URLs netes (si s'afegeix en el futur)
# headers:  permet afegir capçaleres HTTP des de vhost.conf
RUN a2enmod rewrite headers

# ---- Copiem la configuració del VirtualHost ----
COPY vhost.conf /etc/apache2/sites-available/000-default.conf

# ---- Directori de treball ----
WORKDIR /var/www/html

# Apache escolta al port 80 internament (no cal mapejar externament,
# Nginx s'encarrega de la comunicació via la xarxa Docker)
EXPOSE 80
