# Amazon FBA Integration Service

Сервис интеграции с Amazon Selling Partner API (SP-API) для автоматической отправки заказов через Amazon FBA (Fulfillment by Amazon).

## 📋 Описание

Этот проект реализует класс `AmazonShippingService`, который интегрируется с Amazon SP-API Fulfillment Outbound API для создания заказов на выполнение через сеть Amazon FBA и получения tracking номеров.

## 🛠 Технологии

- **PHP**: 8.1+
- **Amazon SP-API SDK**: jlevers/selling-partner-api v7.4.1
- **Docker**: для контейнеризации приложения
- **Composer**: управление зависимостями

## 📦 Зависимости

### Production зависимости:
- `jlevers/selling-partner-api: 7.4.1` - PHP SDK для Amazon Selling Partner API
- `vlucas/phpdotenv: ^5.6` - загрузка переменных окружения
- `monolog/monolog: ^3.5` - логирование

### Development зависимости:
- `phpunit/phpunit: 12.4.1` - unit-тестирование

## 🚀 Быстрый старт

### 1. Клонирование и установка зависимостей

```bash
# Клонировать репозиторий (если применимо)
cd /path/to/project

# Установить зависимости через Composer
composer install
```

### 2. Настройка переменных окружения

Скопируйте файл `env.example` в `.env` и заполните необходимые данные:

```bash
cp env.example .env
```

Отредактируйте `.env` и укажите ваши Amazon SP-API credentials:

```env
AMAZON_SP_CLIENT_ID=your_actual_client_id
AMAZON_SP_CLIENT_SECRET=your_actual_client_secret
AMAZON_SP_REFRESH_TOKEN=your_actual_refresh_token
AMAZON_SP_REGION=NA
AMAZON_SP_SANDBOX=true  # true для тестирования, false для production
AMAZON_SP_MARKETPLACE_ID=ATVPDKIKX0DER
AMAZON_SP_SELLER_ID=your_seller_id
```

**⚠️ Важно для начала:** Установите `AMAZON_SP_SANDBOX=true` для тестирования без реальных заказов!

## 🐳 Запуск через Docker

### Сборка и запуск через make
```bash

make docker-build # сборка образа
make docker-up    # запуск контейнера
make docker-shell # консоль контейнера

php example.php   # запуск скрипта из консоли контейнера

```


### Сборка образа вручную:

```bash
docker build -t amazon-fba-service .
```

### Запуск контейнера:

```bash
# Используя docker-compose (рекомендуется)
docker compose up -d

# Или напрямую через docker
docker run -d \
  --name amazon-fba-service \
  --env-file .env \
  -p 9000:9000 \
  amazon-fba-service
```

### Просмотр логов:

```bash
docker compose logs -f app
```

### Остановка:

```bash
docker compose down
```

## 🧪 Тестирование

```bash
# Запуск тестов
./vendor/bin/phpunit




