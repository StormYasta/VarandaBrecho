FROM wordpress:cli-php8.3 AS wpcli
FROM wordpress:php8.3-apache
COPY --from=wpcli /usr/local/bin/wp /usr/local/bin/wp
