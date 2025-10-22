# Быстрый старт 🚀

## Шаг 1: Установка зависимостей

```bash
make install
# или
composer install
```

## Шаг 2: Настройка переменных окружения

```bash
# Создать .env файл
cp env.example .env

# Отредактировать .env и добавить свои credentials
nano .env  # или используйте любой редактор
```

### Необходимые переменные:
- `AMAZON_SP_CLIENT_ID` - получите на Amazon Developer Console
- `AMAZON_SP_CLIENT_SECRET` - получите на Amazon Developer Console
- `AMAZON_SP_REFRESH_TOKEN` - получите через OAuth flow
- `AMAZON_SP_REGION` - `NA`, `EU` или `FE`
- `AMAZON_SP_SANDBOX` - `true` для тестирования, `false` для production ⚠️
- `AMAZON_SP_MARKETPLACE_ID` - см. список в README.md

**⚠️ ВАЖНО:** Для начала установите `AMAZON_SP_SANDBOX=true` чтобы тестировать без реальных заказов!

## Шаг 3: Запуск через Docker

```bash
# Собрать образ
make docker-build

# Запустить контейнер
make docker-up

# Просмотр логов
make docker-logs
```

## Шаг 4: Тестирование

```bash
# Запустить пример
php example.php

# Запустить unit-тесты
make test
```

## Альтернативный запуск (без Docker)

```bash
# Убедитесь, что PHP 8.1+ установлен
php -v

# Установите зависимости
composer install

# Запустите пример
php example.php
```

## Полезные команды

```bash
make help           # Показать все доступные команды
make setup          # Полная настройка проекта
make test           # Запустить тесты
make docker-shell   # Войти в контейнер
make clean          # Очистить временные файлы
```


