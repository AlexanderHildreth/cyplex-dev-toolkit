FROM php:8.4-fpm

# Install system packages and PHP extensions commonly used by Symfony projects
RUN apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y \
    git \
    unzip \
    zip \
    libzip-dev \
    libonig-dev \
    libicu-dev \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libxml2-dev \
    libssl-dev \
    pkg-config \
    ca-certificates \
    --no-install-recommends \
  && rm -rf /var/lib/apt/lists/*

# Configure and install PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
 && docker-php-ext-install -j$(nproc) pdo_mysql zip intl gd pcntl opcache bcmath xml

# Install redis extension via PECL
RUN pecl install redis && docker-php-ext-enable redis || true

# Copy composer from official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Add entrypoint script to install deps into mounted project if missing
COPY .docker/backend/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Copy php-fpm pool config into image so fpm listens correctly without host mounts
COPY .docker/php-fpm/www.conf /usr/local/etc/php-fpm.d/www.conf

# Keep www-data UID consistent with typical host dev setups
RUN usermod -u 1000 www-data || true

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]
