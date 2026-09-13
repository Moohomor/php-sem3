IMAGE   := composer:latest
PROJECT := $(shell pwd)
PORT    := 8000
CONTAINER := laravel-app
USER_IDS := --user $(shell id -u):$(shell id -g)

.PHONY: help serve stop install artisan migrate cache-clear view-clear

help: ## Показать справку
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-18s\033[0m %s\n", $$1, $$2}'

serve: ## Запустить dev-сервер (http://localhost:$(PORT))
	@-docker stop $(CONTAINER) 2>/dev/null; docker rm $(CONTAINER) 2>/dev/null || true
	docker run -d --name $(CONTAINER) $(USER_IDS) -v $(PROJECT):/app -w /app -p $(PORT):8000 $(IMAGE) \
		bash -c "php artisan serve --host=0.0.0.0 --port=$(PORT)"
	@echo "Сервер запущен: http://localhost:$(PORT)"

stop: ## Остановить сервер
	-docker stop $(CONTAINER) 2>/dev/null; docker rm $(CONTAINER) 2>/dev/null || true

install: ## Установить зависимости (composer install)
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) composer install

artisan: ## Выполнить artisan-команду (make artisan CMD="route:list")
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan $(CMD)"

migrate: ## Запустить миграции
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan migrate"

cache-clear: ## Очистить кэш
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan cache:clear && php artisan view:clear && php artisan route:clear"

view-clear: ## Очистить кэш представлений
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan view:clear"

tinker: ## Запустить tinker
	docker run -it --rm $(USER_IDS) -e HOME=/tmp -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan tinker"

test: ## Запустить тесты
	docker run --rm $(USER_IDS) -v $(PROJECT):/app -w /app $(IMAGE) bash -c "php artisan test"
