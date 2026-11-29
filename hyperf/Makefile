SHELL := /bin/sh

DEV = docker compose -f compose.yaml
PROD = docker compose -f compose.prod.yaml

.DEFAULT_GOAL := help
.PHONY: help up build down restart logs ps shell migrate search-index test analyse check clean
.PHONY: monitoring-up monitoring-down load-read load-write load-clean
.PHONY: dev-up dev-build dev-down dev-restart dev-logs dev-ps dev-shell dev-migrate dev-search-index
.PHONY: dev-test dev-analyse dev-check dev-clean dev-monitoring-up dev-monitoring-down
.PHONY: dev-load-read dev-load-write dev-load-clean
.PHONY: prod-up prod-down prod-restart prod-logs prod-ps prod-shell prod-migrate prod-search-index prod-clean
.PHONY: prod-monitoring-up prod-monitoring-down prod-load-read prod-load-write prod-load-clean

help: ## Показать доступные команды
	@awk 'BEGIN {FS = ":.*## "} /^[a-zA-Z_-]+:.*## / {printf "  %-24s %s\n", $$1, $$2}' $(MAKEFILE_LIST)

up: dev-up
build: dev-build
down: dev-down
restart: dev-restart
logs: dev-logs
ps: dev-ps
shell: dev-shell
migrate: dev-migrate
search-index: dev-search-index
test: dev-test
analyse: dev-analyse
check: dev-check
clean: dev-clean
monitoring-up: dev-monitoring-up
monitoring-down: dev-monitoring-down
load-read: dev-load-read
load-write: dev-load-write
load-clean: dev-load-clean

dev-up: ## Собрать и запустить dev-окружение
	$(DEV) up -d --build

dev-build: ## Собрать dev-образ приложения
	$(DEV) build app

dev-down: ## Остановить dev-окружение
	$(DEV) --profile loadtest down

dev-restart: ## Перезапустить dev-приложение
	$(DEV) restart app

dev-logs: ## Показать логи dev-приложения
	$(DEV) logs -f --tail=200 app

dev-ps: ## Показать состояние dev-контейнеров
	$(DEV) --profile loadtest ps -a

dev-shell: ## Открыть shell в dev-контейнере
	$(DEV) exec app sh

dev-migrate: ## Выполнить миграции в dev
	$(DEV) exec app php bin/hyperf.php migrate --force --no-interaction

dev-search-index: ## Создать индекс OpenSearch в dev
	$(DEV) exec app php bin/hyperf.php catalog:create-search-index --no-interaction

dev-test: ## Запустить PHPUnit в dev-контейнере
	$(DEV) run --rm --no-deps --entrypoint composer app test

dev-analyse: ## Запустить PHPStan в dev-контейнере
	$(DEV) run --rm --no-deps --entrypoint composer app analyse

dev-check: dev-analyse dev-test ## Запустить статический анализ и тесты

dev-clean: ## Удалить dev-контейнеры и volumes, включая данные
	$(DEV) --profile loadtest down -v

dev-monitoring-up: ## Запустить dev Prometheus, Grafana и cAdvisor
	$(DEV) --profile loadtest up -d prometheus grafana cadvisor

dev-monitoring-down: ## Остановить dev сервисы мониторинга
	$(DEV) stop prometheus grafana cadvisor

dev-load-read: dev-monitoring-up ## Запустить dev k6 read/search-тест
	$(DEV) --profile loadtest run --rm k6

dev-load-write: dev-monitoring-up ## Запустить dev k6 write-тест без refresh
	@trap '$(DEV) up -d app >/dev/null' EXIT; \
		OPENSEARCH_REFRESH=false $(DEV) up -d app; \
		$(DEV) --profile loadtest run --rm \
			-e K6_WEB_DASHBOARD_EXPORT=/scripts/reports/write.html \
			k6 run --out experimental-prometheus-rw \
			--tag testid=write-local /scripts/catalog-write.js

dev-load-clean: ## Удалить товары dev нагрузочных тестов
	sh loadtests/cleanup.sh

prod-up: ## Собрать и запустить prod-окружение (нужен POSTGRES_PASSWORD)
	@POSTGRES_PASSWORD="$${POSTGRES_PASSWORD:?Set POSTGRES_PASSWORD for production}"; \
		export POSTGRES_PASSWORD; \
		$(PROD) up -d --build

prod-down: ## Остановить prod-окружение и мониторинг
	@POSTGRES_PASSWORD="$${POSTGRES_PASSWORD:-unused}"; export POSTGRES_PASSWORD; \
		$(PROD) --profile loadtest down

prod-restart: ## Перезапустить prod-приложение
	@POSTGRES_PASSWORD="$${POSTGRES_PASSWORD:-unused}"; export POSTGRES_PASSWORD; $(PROD) restart app

prod-logs: ## Показать prod-логи приложения
	@POSTGRES_PASSWORD="$${POSTGRES_PASSWORD:-unused}"; export POSTGRES_PASSWORD; $(PROD) logs -f --tail=200 app

prod-ps: ## Показать состояние prod-контейнеров
	@POSTGRES_PASSWORD="$${POSTGRES_PASSWORD:-unused}"; export POSTGRES_PASSWORD; $(PROD) --profile loadtest ps -a

prod-shell: ## Открыть shell в prod-контейнере
	@POSTGRES_PASSWORD="$${POSTGRES_PASSWORD:-unused}"; export POSTGRES_PASSWORD; $(PROD) exec app sh

prod-migrate: ## Выполнить миграции в prod
	@POSTGRES_PASSWORD="$${POSTGRES_PASSWORD:-unused}"; export POSTGRES_PASSWORD; \
		$(PROD) exec app php bin/hyperf.php migrate --force --no-interaction

prod-search-index: ## Создать индекс OpenSearch в prod
	@POSTGRES_PASSWORD="$${POSTGRES_PASSWORD:-unused}"; export POSTGRES_PASSWORD; \
		$(PROD) exec app php bin/hyperf.php catalog:create-search-index --no-interaction

prod-clean: ## Удалить prod-контейнеры и volumes, включая данные
	@POSTGRES_PASSWORD="$${POSTGRES_PASSWORD:-unused}"; export POSTGRES_PASSWORD; \
		$(PROD) --profile loadtest down -v

prod-monitoring-up: ## Запустить prod Prometheus, Grafana и cAdvisor
	@POSTGRES_PASSWORD="$${POSTGRES_PASSWORD:?Set POSTGRES_PASSWORD for production}"; \
		export POSTGRES_PASSWORD; \
		$(PROD) --profile loadtest up -d prometheus grafana cadvisor

prod-monitoring-down: ## Остановить prod сервисы мониторинга
	@POSTGRES_PASSWORD="$${POSTGRES_PASSWORD:-unused}"; export POSTGRES_PASSWORD; \
		$(PROD) stop prometheus grafana cadvisor

prod-load-read: prod-monitoring-up ## Запустить prod k6 read/search-тест
	@POSTGRES_PASSWORD="$${POSTGRES_PASSWORD:?Set POSTGRES_PASSWORD for production}"; \
		export POSTGRES_PASSWORD; \
		$(PROD) --profile loadtest run --rm k6

prod-load-write: prod-monitoring-up ## Запустить prod k6 write-тест без refresh
	@POSTGRES_PASSWORD="$${POSTGRES_PASSWORD:?Set POSTGRES_PASSWORD for production}"; \
		export POSTGRES_PASSWORD; \
		$(PROD) --profile loadtest run --rm \
			-e K6_WEB_DASHBOARD_EXPORT=/scripts/reports/prod-write.html \
			k6 run --out experimental-prometheus-rw \
			--tag testid=prod-write-local /scripts/catalog-write.js

prod-load-clean: ## Удалить товары prod нагрузочных тестов
	@POSTGRES_PASSWORD="$${POSTGRES_PASSWORD:-unused}"; export POSTGRES_PASSWORD; \
		APP_COMPOSE_FILE=compose.prod.yaml sh loadtests/cleanup.sh
