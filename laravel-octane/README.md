# Каталог на Laravel Octane и Swoole

Отдельный проект для сравнения с каталогом Hyperf. Laravel обслуживает HTTP через официальный пакет `laravel/octane` и расширение PHP Swoole. Контейнер использует тот же PHP runtime, что и соседний проект, для сопоставимости тестов. Прикладной код выполняется в Laravel.

## Запуск

Для новой копии проекта создайте локальный файл с ключом Laravel и паролем PostgreSQL. При последующих запусках сохраните существующий `.env`.

```sh
test -f .env || (umask 077; sed \
  -e "s|^APP_KEY=$|APP_KEY=base64:$(openssl rand -base64 32)|" \
  -e "s|^POSTGRES_PASSWORD=$|POSTGRES_PASSWORD=$(openssl rand -hex 24)|" \
  .env.example > .env)
docker compose up -d --build --wait
curl http://127.0.0.1:9511/up
```

Compose запускает приложение, PostgreSQL 17 и OpenSearch 2.19.3 с отдельными томами. При старте приложение применяет миграции и создаёт индекс товаров. Для остановки используйте `docker compose down`.

## Синхронный режим

Команда в `docker/start.sh` запускает `php artisan octane:start --server=swoole` с 12 HTTP-воркерами по умолчанию, нулём task-воркеров и перезапуском воркера после 10 000 запросов. В `config/octane.php` явно заданы `enable_coroutine=false` и `hook_flags=0`. Каждый воркер обслуживает один запрос за раз. Во время поиска он ждёт синхронный вызов официального клиента OpenSearch через Guzzle. Клиент сохраняется в памяти воркера между запросами. Число процессов задаётся переменной `OCTANE_WORKERS`.

## API

- `POST /api/v1/products` сохраняет товар в PostgreSQL, индексирует в OpenSearch и возвращает 201.
- `GET /api/v1/products/{id}` читает товар из PostgreSQL.
- `GET /api/v1/products?q=Saturation&limit=20` ищет товары через OpenSearch.
- `GET /up` проверяет работу HTTP-приложения.

```sh
curl -sS http://127.0.0.1:9511/api/v1/products \
  -H 'Content-Type: application/json' \
  -d '{"sku":"BOOK-001","name":"Saturation Book","price_minor":1500,"currency":"RUB"}'
```

По умолчанию индексация использует `refresh=false`. Поиск покажет новый товар после обновления индекса.

## Проверка поиска через k6

В `loadtests/` лежат сценарии для чтения, записи и отдельного замера поиска. Пример для индекса, где есть хотя бы 20 товаров с текстом Saturation:

```sh
docker run --rm --network catalog-octane_default \
  -v "$PWD/loadtests:/scripts:ro" \
  -e BASE_URL=http://app:9501 -e VUS=100 -e DURATION=30s -e EXPECTED_HITS=20 \
  grafana/k6:0.57.0 run /scripts/opensearch-app.tmp.js
```

Для модульных и HTTP-тестов установите dev-зависимости в среде с PHP, Swoole и pdo_pgsql и выполните `composer test`. Prod-образ устанавливает зависимости через `composer install --no-dev`.

[Официальная документация Laravel Octane](https://laravel.com/docs/13.x/octane)
