FROM node:24-bookworm-slim@sha256:57701ab7c5e907b8a28c043c4ae5dad66156fc2016bc05602f07d688cf2c0202 AS assets
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY frontend ./frontend
COPY src ./src
COPY assets/dashboard.css ./assets/dashboard.css
COPY app/views ./app/views
RUN node frontend/build.mjs

FROM php:8.3-apache@sha256:dc07abfeed4c3b80ab0e1d73a12f1823b0078b762d1976e31b58105ab1695fe4
RUN docker-php-ext-install pdo_mysql \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf /etc/apache2/apache2.conf
WORKDIR /var/www/html
COPY app ./app
COPY database ./database
COPY data ./data
COPY public/*.php ./public/
COPY --from=assets /build/public/assets ./public/assets
COPY test-suite ./test-suite
COPY docs/baseline.json ./docs/baseline.json
