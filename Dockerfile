FROM php:8.3-alpine

RUN apk add --no-cache openrc bash

# docker-php-ext-extensions
RUN curl -sSLf \
        -o /usr/local/bin/install-php-extensions \
        https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions && \
    chmod +x /usr/local/bin/install-php-extensions

# Extensões da aplicação e do ambiente de testes
RUN install-php-extensions gd intl mysqli pdo_mysql xdebug @composer

# Apache 2
RUN apk add --no-cache apache2
RUN rc-update add apache2
COPY .docker/apache2.conf /etc/apache2/httpd.conf

COPY .docker/entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

COPY . /var/www/localhost/htdocs
WORKDIR /var/www/localhost/htdocs

ENTRYPOINT [ "sh", "/usr/local/bin/docker-entrypoint.sh" ]
