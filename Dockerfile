FROM php:8.5-cli

WORKDIR /app

# PCOV on PHP 8.5 reported 0% line hits for executed Theater code in this image;
# Xdebug 3 coverage mode is the working driver here.
RUN pecl install xdebug \
    && docker-php-ext-enable xdebug

ENV XDEBUG_MODE=off

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
CMD ["php", "-S", "0.0.0.0:8080", "-t", "public", "public/index.php"]
