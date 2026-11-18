# Same PHP version/extensions Nextcloud itself needs, so there is no second
# PHP version to keep in sync.
FROM nextcloud:34 AS test
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
ENTRYPOINT []

FROM node:lts AS assets
WORKDIR /app
