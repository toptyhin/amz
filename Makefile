.PHONY: help install update test docker-build docker-up docker-down docker-logs clean

# Default target
.DEFAULT_GOAL := help

# Colors for output
YELLOW := \033[1;33m
GREEN := \033[1;32m
RED := \033[1;31m
NC := \033[0m # No Color

## help: Показать эту справку
help:
	@echo "$(GREEN)Доступные команды:$(NC)"
	@grep -E '^## ' $(MAKEFILE_LIST) | sed 's/## /  /' | column -t -s ':'

## install: Установить зависимости через Composer
install:
	@echo "$(YELLOW)Установка зависимостей...$(NC)"
	composer install
	@echo "$(GREEN)✓ Зависимости установлены$(NC)"

## update: Обновить зависимости
update:
	@echo "$(YELLOW)Обновление зависимостей...$(NC)"
	composer update
	@echo "$(GREEN)✓ Зависимости обновлены$(NC)"

## test: Запустить PHPUnit тесты
test:
	@echo "$(YELLOW)Запуск тестов...$(NC)"
	./vendor/bin/phpunit
	@echo "$(GREEN)✓ Тесты завершены$(NC)"

## test-coverage: Запустить тесты с coverage
test-coverage:
	@echo "$(YELLOW)Запуск тестов с coverage...$(NC)"
	./vendor/bin/phpunit --coverage-html coverage/
	@echo "$(GREEN)✓ Coverage сгенерирован в coverage/$(NC)"

## lint: Проверить код на ошибки (если установлен phpcs)
lint:
	@if [ -f "./vendor/bin/phpcs" ]; then \
		echo "$(YELLOW)Проверка кода...$(NC)"; \
		./vendor/bin/phpcs src/; \
		echo "$(GREEN)✓ Проверка завершена$(NC)"; \
	else \
		echo "$(RED)PHPCodeSniffer не установлен. Установите: composer require --dev squizlabs/php_codesniffer$(NC)"; \
	fi

## docker-build: Собрать Docker образ
docker-build:
	@echo "$(YELLOW)Сборка Docker образа...$(NC)"
	docker compose build
	@echo "$(GREEN)✓ Docker образ собран$(NC)"

## docker-up: Запустить Docker контейнеры
docker-up:
	@echo "$(YELLOW)Запуск Docker контейнеров...$(NC)"
	docker compose up -d
	@echo "$(GREEN)✓ Контейнеры запущены$(NC)"
	@echo "$(YELLOW)Используйте 'make docker-logs' для просмотра логов$(NC)"

## docker-down: Остановить Docker контейнеры
docker-down:
	@echo "$(YELLOW)Остановка Docker контейнеров...$(NC)"
	docker compose down
	@echo "$(GREEN)✓ Контейнеры остановлены$(NC)"

## docker-logs: Показать логи Docker контейнеров
docker-logs:
	docker compose logs -f

## docker-restart: Перезапустить Docker контейнеры
docker-restart: docker-down docker-up

## docker-shell: Войти в shell контейнера
docker-shell:
	docker compose exec app sh

## env-setup: Создать .env из .env.example (если не существует)
env-setup:
	@if [ ! -f .env ]; then \
		if [ -f env.example ]; then \
			cp env.example .env; \
			echo "$(GREEN)✓ Файл .env создан из env.example$(NC)"; \
			echo "$(YELLOW)⚠ Не забудьте заполнить переменные в .env$(NC)"; \
		else \
			echo "$(RED)Файл env.example не найден$(NC)"; \
		fi \
	else \
		echo "$(YELLOW)Файл .env уже существует$(NC)"; \
	fi

## example: Запустить пример использования
example:
	@echo "$(YELLOW)Запуск примера...$(NC)"
	php example.php

## clean: Очистить временные файлы и кэш
clean:
	@echo "$(YELLOW)Очистка временных файлов...$(NC)"
	rm -rf vendor/
	rm -rf .phpunit.cache/
	rm -rf coverage/
	rm -rf tests/output/
	rm -f composer.lock
	@echo "$(GREEN)✓ Очистка завершена$(NC)"

## setup: Полная настройка проекта (install + env-setup)
setup: install env-setup
	@echo "$(GREEN)✓ Проект настроен!$(NC)"
	@echo "$(YELLOW)Следующие шаги:$(NC)"
	@echo "  1. Отредактируйте .env и добавьте свои Amazon SP-API credentials"
	@echo "  2. Запустите 'make docker-build' для сборки Docker образа"
	@echo "  3. Запустите 'make docker-up' для запуска контейнеров"

