# Catalog: Hyperf + PostgreSQL + OpenSearch

Каталог на Hyperf 3.2, PHP 8.4 и Swoole 6.x. Реализованы создание товара, получение по UUID и полнотекстовый поиск. OpenSearch подключен через официальный `opensearch-project/opensearch-php` и корутинный Guzzle Hyperf.

## Быстрый старт

```bash
make up
make ps
```

Приложение доступно на `http://localhost:9501`. При старте автоматически устанавливаются dev-зависимости, выполняются миграции PostgreSQL и создается индекс OpenSearch.

```bash
make help       # Все команды
make logs       # Логи приложения
make shell      # Shell в app-контейнере
make down       # Остановка dev-окружения
```

OpenSearch Dashboards доступен без авторизации на `http://localhost:5601`. Анонимные Dashboards/Grafana и отключенный Security plugin предназначены только для локальной разработки.

Подключение PostgreSQL из IDE:

```text
Host: localhost
Port: 5432
Database: catalog
User: hyperf
Password: hyperf
JDBC: jdbc:postgresql://localhost:5432/catalog
```

## Dev и prod Docker

В корне находятся только два основных Compose-файла:

```text
compose.yaml                 # Dev: исходники, dev-зависимости, Dashboards, loadtest profile
compose.prod.yaml            # Prod: оптимизированный образ, мониторинг и k6
```

Остальные Docker-файлы находятся в `docker/`: Dockerfile с таргетами `dev`/`prod`, entrypoint’ы, PHP ini, конфигурация Prometheus/Grafana и отдельный legacy Docker Stack deployment.

Dev монтирует проект в `/opt/www`; `vendor` и `runtime` находятся в named volumes. Prod собирается с `--no-dev`, содержит optimized autoload и OPcache без проверки timestamps, запускает app с read-only filesystem. PostgreSQL и OpenSearch в prod не публикуются на хост, OpenSearch refresh по умолчанию отключен. Prometheus, Grafana, cAdvisor и k6 доступны в обоих Compose через profile `loadtest` с раздельными volumes данных.

Запуск prod-конфигурации и мониторинга:

```bash
make dev-down
POSTGRES_PASSWORD='replace-with-a-strong-password' make prod-up
POSTGRES_PASSWORD='replace-with-a-strong-password' make prod-monitoring-up
make prod-ps
make prod-logs
make prod-down
```

Перед реальным внешним развертыванием дополнительно настройте OpenSearch Security plugin, TLS, секреты и авторизацию мониторинга. Анонимная Grafana в prod имеет роль `Viewer`; порты Prometheus, Grafana, cAdvisor и k6 следует открывать только внутри доверенной сети.

## API

Создание товара:

```bash
curl -X POST http://localhost:9501/api/v1/products \
  -H 'Content-Type: application/json' \
  -d '{
    "sku": "BOOK-001",
    "name": "Domain-Driven Design",
    "description": "Eric Evans",
    "price_minor": 459900,
    "currency": "RUB",
    "active": true
  }'
```

Цена передается в копейках: `459900` = 4599 RUB. Ответ содержит UUID товара.

```bash
curl http://localhost:9501/api/v1/products/{UUID}
curl 'http://localhost:9501/api/v1/products?q=domain&limit=20'
```

## Архитектура

```text
app/
├── Application/
│   ├── Ports/
│   │   ├── In/                  # Входные порты: интерфейсы use cases
│   │   └── Out/                 # Выходные порты: репозиторий и поиск
│   └── Catalog/                 # Use cases и Input/Output DTO
├── Domain/Catalog/              # Агрегат Product, value objects и доменные исключения
└── Adapter/
    ├── In/
    │   ├── Http/                # Controllers, Form Requests и exception handlers
    │   ├── Console/             # Консольные команды
    │   └── Listener/            # Framework event listeners
    └── Out/
        ├── Persistence/PostgreSQL/
        └── Search/OpenSearch/
migrations/                      # Миграции PostgreSQL
```

`Adapter/In` вызывает Application только через `Application/Ports/In`. Application зависит от абстракций `Application/Ports/Out`, реализованных в `Adapter/Out`. Domain не зависит от других слоев и Hyperf. Привязки портов собраны в `config/autoload/dependencies.php`.

Адаптер создаёт клиент OpenSearch при первом обращении в каждом HTTP-воркере. Фабрика передаёт в PSR-18 транспорт Guzzle с `Hyperf\Guzzle\PoolHandler`. Параметр `OPENSEARCH_COROUTINE_CONCURRENCY` ограничивает число соединений на воркер. При занятом пуле запрос ждёт до `OPENSEARCH_POOL_WAIT_TIMEOUT` секунд (по умолчанию 3). Таймаут сетевого запроса задаётся отдельно через `OPENSEARCH_TIMEOUT`.

## Валидация

HTTP-запросы проверяются штатным `hyperf/validation` до вызова use case. Правила находятся в `app/Adapter/In/Http/Request/`, middleware — в `config/autoload/middlewares.php`. Ошибки возвращаются в JSON со статусом 422 и массивом `details` по полям.

## Корутины и производительность

- Swoole runtime hooks включаются через `SWOOLE_HOOK_ALL` в `bin/hyperf.php`.
- PostgreSQL-адаптер выполняет прямые prepared statements через `pdo_pgsql`, без Query Builder. PDO берется из корутинного пула Hyperf: `getPdo()` для записи и `getReadPdo()` для чтения.
- Официальный OpenSearch client отправляет запросы через корутинный Hyperf Guzzle.
- По умолчанию запущено 4 worker’а и до 10 соединений PostgreSQL на worker. Максимум: `SWOOLE_WORKER_NUM * DB_POOL_MAX * число экземпляров`; сопоставьте это с `max_connections` PostgreSQL.
- Настройки сервера находятся в `config/autoload/server.php`, пула — в `config/autoload/databases.php`.
- В dev `OPENSEARCH_REFRESH=true` обеспечивает немедленную видимость товара. Для высокой частоты записи и в prod используется `false`.

Корутины не ускоряют один SQL-запрос: они позволяют worker обрабатывать другие запросы во время ожидания PostgreSQL или OpenSearch.

## Нагрузочное тестирование и мониторинг

Метрики Hyperf: `http://localhost:9502/metrics` — HTTP histogram, coroutines, PostgreSQL pool, память и user/system CPU по каждому `worker`. HTTP label содержит шаблон маршрута, а не UUID.

Dev:

```bash
make dev-monitoring-up
make dev-load-read       # Read/search, 30 секунд, ramp-up до 50 VU
make dev-load-write      # Write без принудительного OpenSearch refresh
make dev-load-clean      # Удалить только LOAD-/LOADSEED- товары
make dev-monitoring-down
```

Prod использует отдельные контейнеры, volumes и отчеты. Для запуска k6 передайте тот же пароль PostgreSQL, с которым запущен стек:

```bash
POSTGRES_PASSWORD='replace-with-a-strong-password' make prod-monitoring-up
POSTGRES_PASSWORD='replace-with-a-strong-password' make prod-load-read
POSTGRES_PASSWORD='replace-with-a-strong-password' make prod-load-write
make prod-load-clean
make prod-monitoring-down
```

- Grafana: `http://localhost:3000/d/catalog-loadtest/catalog-load-testing`
- Prometheus: `http://localhost:9090`
- cAdvisor: `http://localhost:8080`
- k6 во время теста: `http://localhost:5665`

Dev и prod используют одинаковые внешние порты по умолчанию, поэтому одновременно запускайте только одно окружение или переопределите порты через переменные Compose. HTML-отчеты сохраняются в `loadtests/reports/`: dev — `read.html`/`write.html`, prod — `prod-read.html`/`prod-write.html`. Для прав доступа можно переопределить `K6_UID` и `K6_GID`. Привилегированный cAdvisor и анонимная Grafana предназначены только для локальной нагрузочной среды.

## Проверки и команды разработчика

```bash
make dev-check           # PHPStan + PHPUnit
make dev-analyse
make dev-test
make dev-migrate
make dev-search-index
make dev-clean           # Удалить dev-контейнеры и volumes, включая данные БД
```

Прежние команды без префикса (`make up`, `make check`, `make load-read` и другие) сохранены как алиасы для dev. Полный список dev/prod-команд: `make help`.
