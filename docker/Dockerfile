FROM php:8.4-fpm-bookworm

ENV TIMEZONE=UTC

COPY --from=composer:2.9.5 /usr/bin/composer /usr/local/bin/composer

RUN apt-get update && apt-get install -y --no-install-recommends \
    curl \
    ca-certificates \
    gnupg \
    git \
    iputils-ping \
    libzip-dev \
    zip \
    unzip \
    vim \
    procps \
    libicu-dev \
    libonig-dev \
    libgmp-dev \
    libffi-dev \
    libssl-dev \
    libpng-dev \
    libfreetype6-dev \
    gcc \
    g++ \
    make \
    tzdata && \
    echo "date.timezone=${TIMEZONE}" >> /usr/local/etc/php/conf.d/docker-php-tz.ini

RUN docker-php-ext-configure intl && docker-php-ext-install intl
RUN docker-php-ext-install \
    bcmath \
    gd \
    gmp \
    ffi \
    mbstring \
    opcache \
    pcntl \
    sockets \
    zip

COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/bin/

RUN install-php-extensions xdebug && \
    echo "xdebug.mode=off" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini && \
    echo "xdebug.start_with_request=yes" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini && \
    echo "xdebug.client_host=host.docker.internal" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini && \
    echo "xdebug.client_port=9003" >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini

RUN apt-get autoremove --purge -y && \
    apt-get autoclean -y && \
    apt-get clean -y && \
    rm /etc/localtime && \
    ln -snf /usr/share/zoneinfo/$TIMEZONE /etc/localtime && echo $TIMEZONE > /etc/timezone

# Trust only the configured notes mount when its owner differs from the PHP user.
RUN git config --system --add safe.directory /var/notes
