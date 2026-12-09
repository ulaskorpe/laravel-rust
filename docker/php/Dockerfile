FROM php:8.4-fpm

ARG UID=1000
ARG GID=1000

# Sistem paketleri + PHP eklentileri
RUN apt-get update && apt-get install -y --no-install-recommends \
        git curl unzip zip ca-certificates \
        libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libonig-dev libxml2-dev libicu-dev \
        build-essential pkg-config libssl-dev default-mysql-client \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring zip exif pcntl bcmath gd intl opcache \
    && pecl install redis && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/*

# Node.js (Vite icin)
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Host kullanicisiyla ayni UID/GID: dosya izni sorunu olmasin
RUN groupadd -g ${GID} dev && useradd -m -u ${UID} -g ${GID} -s /bin/bash dev \
    && sed -i 's/^user = www-data/user = dev/; s/^group = www-data/group = dev/' /usr/local/etc/php-fpm.d/www.conf

# Rust (stable, rustup ile, dev kullanicisina)
USER dev
ENV CARGO_HOME=/home/dev/.cargo RUSTUP_HOME=/home/dev/.rustup PATH=/home/dev/.cargo/bin:$PATH
RUN curl https://sh.rustup.rs -sSf | sh -s -- -y --profile minimal --default-toolchain stable \
    && rustup component add rustfmt clippy

USER root
# PCOV: code coverage for `php artisan test --coverage`
RUN pecl install pcov && docker-php-ext-enable pcov \
    && echo "pcov.enabled=1" >> /usr/local/etc/php/conf.d/docker-php-ext-pcov.ini

WORKDIR /var/www
CMD ["php-fpm"]
