IMAGE       := composer:latest
# node:22-alpine не подходит: сборщик rolldown требует нативный бинарник под
# glibc, а alpine — musl, и vite падает с «Cannot find native binding».
NODE_IMAGE  := node:22-slim
PROJECT     := $(shell pwd)
PORT        := 8000
CONTAINER   := laravel-app
NODE_CONTAINER := laravel-node
USER_IDS    := --user $(shell id -u):$(shell id -g)

# Аргументы для команд БД
EMAIL       ?= moderator@example.com
ROLE        ?= moderator
PASSWORD    ?= password
NAME        ?=
TO          ?=
ARTICLE     ?=
COUNT       ?=
MODERATED   ?=
PENDING     ?=
FILTER      ?=
FAILED      ?=
DATE        ?=

.DEFAULT_GOAL := help

# Если node и npm есть в системе, сборку фронтенда делаем ими — это быстрее
# docker и не требует образ node. Иначе fallback на docker.
HAVE_NODE := $(shell command -v npm >/dev/null 2>&1 && echo yes)

.PHONY: help setup install artisan serve stop shell migrate migrate-fresh migrate-status \
        seed db-reset rollback cache-clear config-clear view-clear route-clear optimize \
        user user-list user-password moderator reader roles tokens \
        demo-data queue-work queue-status queue-status-failed queue-retry queue-forget queue-flush \
        mail-check broadcast-check doctor test test-filter build assets logs logs-tail \
        schedule-run report-usage \
        npm-install npm-dev pint check clean

help: ## Показать справку
	@echo "Проект Laravel. Частые команды:"
	@echo ""
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) \
	  | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-22s\033[0m %s\n", $$1, $$2}'
	@echo ""
	@echo "Быстрый старт:"
	@echo "  make setup          — установка зависимостей, .env, ключ, миграции, сборка фронтенда"
	@echo "  make seed           — роли, модератор, читатель, статьи, комментарии"
	@echo "  make serve          — сервер на http://localhost:$(PORT)"
	@echo "  make queue-work     — воркер очереди (оставить в отдельном терминале)"

## ---------------------------------------------------------------- установка

setup: install ## Полная первичная настройка проекта
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c \
	  "test -f .env || cp .env.example .env"
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan key:generate --ansi"
	$(MAKE) migrate
	$(MAKE) npm-install
	$(MAKE) build
	$(MAKE) seed
	@echo ""
	@echo "Готово. Запуск: make serve"

install: ## Установить зависимости composer и npm
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) composer install --no-interaction
	$(MAKE) npm-install

npm-install: ## Установить зависимости фронтенда
ifdef HAVE_NODE
	npm install
else
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(NODE_IMAGE) npm install
endif

## ---------------------------------------------------------------- запуск

serve: ## Запустить dev-сервер (http://localhost:8000)
	@-docker stop $(CONTAINER) 2>/dev/null; docker rm $(CONTAINER) 2>/dev/null || true
	docker run -d --name $(CONTAINER) $(USER_IDS) -v $(PROJECT):/app -w /app -p $(PORT):8000 $(IMAGE) \
		bash -c "php artisan serve --host=0.0.0.0 --port=$(PORT)"
	@echo "Сервер запущен: http://localhost:$(PORT)"

stop: ## Остановить dev-сервер
	-docker stop $(CONTAINER) 2>/dev/null; docker rm $(CONTAINER) 2>/dev/null || true

shell: ## Открыть интерактивную оболочку внутри контейнера с приложением
	docker run --rm -it $(USER_IDS) -e HOME=/tmp -v $(PROJECT):/app -w /app $(IMAGE) bash

tinker: ## Открыть artisan tinker
	docker run --rm -it $(USER_IDS) -e HOME=/tmp -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan tinker"

artisan: ## Выполнить artisan-команду (make artisan CMD="route:list")
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan $(CMD)"

## ---------------------------------------------------------------- база данных

migrate: ## Применить миграции
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan migrate --force"

migrate-fresh: ## Пересоздать все таблицы и загрузить демо-данные (БД будет очищена)
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan migrate:fresh --seed --force"

migrate-status: ## Показать состояние миграций
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan migrate:status"

seed: ## Загрузить демо-данные: роли, модератор, читатель, статьи, комментарии
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan db:seed --force"

db-reset: ## Полный сброс: migrate:fresh --seed
	$(MAKE) migrate-fresh

rollback: ## Откатить последнюю пачку миграций
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan migrate:rollback --force"

demo-data: ## Добавить демо-данные к существующей БД (make demo-data ARTICLES=20 MODERATED=8 PENDING=4)
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c \
	  "php artisan demo:data --articles=$(or $(COUNT),12) --moderated=$(or $(MODERATED),5) --pending=$(or $(PENDING),3)"

## ---------------------------------------------------------------- пользователи и роли

user: ## Создать/обновить пользователя (make user EMAIL=reader@example.com ROLE=reader PASSWORD=secret)
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c \
	  "php artisan user:make '$(EMAIL)' --role='$(ROLE)' --password='$(PASSWORD)'$(if $(NAME), --name='$(NAME)',)"

moderator: ## Создать модератора (EMAIL=moderator@example.com PASSWORD=password)
	$(MAKE) user EMAIL=$(or $(EMAIL),moderator@example.com) ROLE=moderator

reader: ## Создать читателя (EMAIL=reader@example.com PASSWORD=password)
	$(MAKE) user EMAIL=$(or $(EMAIL),reader@example.com) ROLE=reader

user-list: ## Показать список пользователей с ролями
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan user:list"

user-password: ## Сбросить пароль (make user-password EMAIL=... PASSWORD=...)
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c \
	  "php artisan user:password '$(EMAIL)' --password='$(PASSWORD)'"

roles: ## Показать роли и число пользователей в каждой
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan roles:list"

tokens: ## Показать выданные Sanctum-токены
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan tokens:list"

## ---------------------------------------------------------------- очередь (ЛР10)

queue-work: ## Запустить воркер очереди (в отдельном терминале)
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c \
	  "php artisan queue:work database --sleep=1 --tries=3"

queue-status: ## Показать очередь: ожидающие, в работе, упавшие
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan queue:status"

queue-status-failed: ## Показать упавшие задания с исключениями
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan queue:status --failed"

queue-retry: ## Повторить упавшие задания (make queue-retry FAILED=all)
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c \
	  "php artisan queue:retry '$(or $(FAILED),all)'"

queue-forget: ## Удалить упавшие задания (make queue-forget FAILED=ID, FAILED=all — очистить все)
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c \
	  "if [ '$(or $(FAILED),all)' = 'all' ]; then php artisan queue:flush; else php artisan queue:forget '$(FAILED)'; fi"

queue-flush: ## Удалить все упавшие задания без повторного запуска
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan queue:flush"

## ---------------------------------------------------------------- почта (ЛР8) и вещание (ЛР11)

mail-check: ## Показать настройки SMTP (make mail-check TO=you@mail.ru — отправить письмо)
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c \
	  "php artisan mail:check$(if $(TO), --to='$(TO)',)$(if $(ARTICLE), --article='$(ARTICLE)',)"

broadcast-check: ## Показать настройки Pusher (make broadcast-check ARTICLE=1 — отправить событие)
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c \
	  "php artisan broadcast:check$(if $(ARTICLE), --dispatch='$(ARTICLE)',)"

## ---------------------------------------------------------------- планировщик (ЛР14)

schedule-run: ## Запустить планировщик один раз (все задачи, готовые к выполнению)
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan schedule:run"

report-usage: ## Отправить статистику модераторам (make report-usage DATE=2026-10-29)
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c \
	  "php artisan report:usage$(if $(DATE), --date='$(DATE)',)"

doctor: ## Общая диагностика: миграции, БД, роли, почта, Pusher
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan doctor"

## ---------------------------------------------------------------- кэш и код

config-clear: ## Сбросить кэш конфигурации (обязательно после правки .env)
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan config:clear"

cache-clear: ## Сбросить кэш приложения
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan cache:clear"

view-clear: ## Сбросить скомпилированные blade-шаблоны
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan view:clear"

route-clear: ## Сбросить кэш маршрутов
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan route:clear"

optimize: ## Собрать кэш конфигурации, маршрутов и представлений
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan optimize"

pint: ## Отформатировать PHP-код по правилам проекта
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "vendor/bin/pint"

## ---------------------------------------------------------------- фронтенд

build: ## Собрать фронтенд (npm run build)
ifdef HAVE_NODE
	npm run build
else
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(NODE_IMAGE) npm run build
endif

assets: ## Пересобрать ассеты (алиас build)
	$(MAKE) build

npm-dev: ## Запустить Vite в режиме разработки (hot reload)
ifdef HAVE_NODE
	npm run dev
else
	docker run --rm -it $(USER_IDS) -v $(PROJECT):/app -w /app $(NODE_IMAGE) npm run dev
endif

## ---------------------------------------------------------------- тесты и логи

test: ## Запустить все тесты
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c \
	  "php artisan config:clear && php artisan test"

test-filter: ## Запустить тесты по фильтру (make test-filter FILTER=CommentAuthorization)
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c \
	  "php artisan config:clear && php artisan test --filter='$(FILTER)'"

check: ## doctor + test: быстрая проверка перед сдачей
	$(MAKE) doctor
	$(MAKE) test

logs: ## Показать последние 100 строк лога
	tail -n 100 storage/logs/laravel.log

logs-tail: ## Следить за логом в реальном времени
	tail -f storage/logs/laravel.log

clean: ## Очистить кэши, логи и временные файлы
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c \
	  "php artisan optimize:clear"
	-rm -f storage/logs/laravel.log .phpunit.result.cache
	@echo "Кэши и логи очищены"
