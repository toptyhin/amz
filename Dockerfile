# Используем официальный образ PHP 8.2 FPM на Alpine Linux (легковесный)
FROM php:8.3-fpm-alpine

# Метаданные образа
LABEL maintainer="amz-fba-integration"
LABEL description="Amazon FBA Integration Service with SP-API"

# Устанавливаем необходимые системные зависимости и расширения PHP
RUN apk add --no-cache \
    # Базовые утилиты
    curl \
    zip \
    unzip \
    git \
    # Зависимости для PHP расширений
    libzip-dev \
    icu-dev \
    oniguruma-dev \
    && docker-php-ext-install \
    # Устанавливаем расширения PHP
    zip \
    intl \
    mbstring \
    opcache \
    && rm -rf /var/cache/apk/*

# Настройка opcache для production
RUN { \
    echo 'opcache.memory_consumption=128'; \
    echo 'opcache.interned_strings_buffer=8'; \
    echo 'opcache.max_accelerated_files=4000'; \
    echo 'opcache.revalidate_freq=2'; \
    echo 'opcache.fast_shutdown=1'; \
    echo 'opcache.enable_cli=1'; \
    } > /usr/local/etc/php/conf.d/opcache-recommended.ini

# Копируем Composer из официального образа
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Устанавливаем рабочую директорию
WORKDIR /var/www/html

# Копируем файлы composer для установки зависимостей
COPY composer.json composer.lock* ./

# Устанавливаем зависимости PHP (без dev-зависимостей для production)
RUN composer install --no-dev --optimize-autoloader --no-scripts --no-interaction --prefer-dist \
    && composer clear-cache

# Копируем остальные файлы приложения
COPY . .

# Генерируем autoload файлы
RUN composer dump-autoload --optimize --no-dev

# Создаем пользователя для запуска приложения (безопасность)
RUN addgroup -g 1000 appuser && \
    adduser -D -u 1000 -G appuser appuser && \
    chown -R appuser:appuser /var/www/html

# Переключаемся на непривилегированного пользователя
USER appuser

# Открываем порт PHP-FPM
EXPOSE 9000

# Healthcheck для проверки работоспособности
HEALTHCHECK --interval=30s --timeout=3s --start-period=40s --retries=3 \
    CMD php-fpm -t || exit 1

# Запускаем PHP-FPM
CMD ["php-fpm"]

