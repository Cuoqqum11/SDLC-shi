FROM dunglas/frankenphp:1-php8.4-alpine

WORKDIR /app

RUN install-php-extensions mysqli

COPY . /app
COPY assets /app/public/assets
COPY Caddyfile /etc/caddy/Caddyfile

ENV PORT=8080

EXPOSE 8080
