FROM php:8.4-fpm

# Instalar dependências do sistema e as bibliotecas 
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    zip \
    unzip

# Limpar o cacheda
RUN apt-get clean && rm -rf /var/libs/apt/lists/*

# Configurar e instalar a extensão GD, junto com as outras do Laravel
RUN docker-php-ext-configure gd --with-freetype --with-jpeg
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd

#Composer mais recente
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

EXPOSE 8000