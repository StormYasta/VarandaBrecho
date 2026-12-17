FROM wordpress:cli-php8.3 AS wpcli
FROM wordpress:php8.3-apache
COPY --from=wpcli /usr/local/bin/wp /usr/local/bin/wp

# Ambiente local/CI: WooCommerce e WP-CLI precisam de mais memória durante o bootstrap.
RUN printf 'memory_limit=512M\n' > /usr/local/etc/php/conf.d/varanda-local-memory.ini
