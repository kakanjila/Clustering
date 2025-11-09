FROM php:8.3-apache

# Installe mysqli
RUN docker-php-ext-install mysqli && \
    docker-php-ext-enable mysqli

# Copie depuis le dossier parent
COPY www/ /var/www/html/