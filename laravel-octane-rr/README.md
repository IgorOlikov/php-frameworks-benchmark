# Каталог на Laravel Octane и RoadRunner

Копия проекта `laravel-octane` (Octane на Swoole) с тем же кодом приложения, но HTTP обслуживает RoadRunner:
`php artisan octane:start --server=roadrunner`. Все оптимизации Octane из основного проекта сохранены
(OPcache без сброса, JIT, урезанные listener'ы и middleware, singleton'ы, эмуляция prepare, валидация поиска без валидатора).
Отличия от Swoole-версии:

- **Образ**: официальный `php:8.4-fpm-alpine` + `ext-protobuf` (RoadRunner передаёт запросы в protobuf; без расширения их
  разбирает `google/protobuf` на чистом PHP) + бинарник `rr` из `ghcr.io/roadrunner-server/roadrunner:2025`.
- **Воркер без PSR-7**: `bin/roadrunner-worker` — цикл Octane с `App\Octane\RoadRunner\DirectRoadRunnerClient`. Штатный
  `RoadRunnerClient` превращает запрос в PSR-7 (Diactoros), потом в HttpFoundation, а ответ обратно в PSR-7; прямой клиент строит
  тот же запрос Laravel сразу из запроса RoadRunner. Совпадение с PSR-7-путём проверяет `tests/Unit/RoadRunner/DirectRoadRunnerClientTest.php`.
  Штатный воркер включается переменной `OCTANE_ROADRUNNER_COMMAND=vendor/bin/roadrunner-worker`.

## Запуск

Для новой копии проекта создайте локальный файл с ключом Laravel и паролем PostgreSQL. При последующих запусках сохраните существующий `.env`.

```sh
test -f .env || (umask 077; sed \
  -e "s|^APP_KEY=$|APP_KEY=base64:$(openssl rand -base64 32)|" \
  -e "s|^POSTGRES_PASSWORD=$|POSTGRES_PASSWORD=$(openssl rand -hex 24)|" \
  .env.example > .env)
docker compose up -d --build --wait
curl http://127.0.0.1:9512/up
```

Compose запускает приложение, PostgreSQL 17 и OpenSearch 2.19.3 с отдельными томами. При старте приложение применяет миграции и создаёт индекс товаров. Для остановки используйте `docker compose down`.

## Воркеры

`docker/start.sh` запускает `php artisan octane:start --server=roadrunner` с 12 воркерами по умолчанию (`OCTANE_WORKERS`) и перезапуском
воркера после 10 000 запросов. Каждый воркер RoadRunner — отдельный PHP-процесс, обслуживающий один запрос за раз.

## API

- `POST /api/v1/products` сохраняет товар в PostgreSQL, индексирует в OpenSearch и возвращает 201.
- `GET /api/v1/products/{id}` читает товар из PostgreSQL.
- `GET /api/v1/products?q=Saturation&limit=20` ищет товары через OpenSearch SDK.
- `GET /api/v1/native/products?q=Saturation&limit=20` — тот же поиск через native HTTP client без SDK и Guzzle.
- `GET /up` проверяет работу HTTP-приложения.

```sh
curl -sS http://127.0.0.1:9512/api/v1/products \
  -H 'Content-Type: application/json' \
  -d '{"sku":"BOOK-001","name":"Saturation Book","price_minor":1500,"currency":"RUB"}'
```

По умолчанию индексация использует `refresh=false`. Поиск покажет новый товар после обновления индекса.

## Проверка поиска через k6

В `loadtests/` лежат сценарии для чтения, записи и отдельного замера поиска. Пример для индекса, где есть хотя бы 20 товаров с текстом Saturation:

```sh
docker run --rm --network catalog-octane-rr_default \
  -v "$PWD/loadtests:/scripts:ro" \
  -e BASE_URL=http://app:9501 -e VUS=100 -e DURATION=30s -e EXPECTED_HITS=20 \
  grafana/k6:0.57.0 run /scripts/opensearch-app.tmp.js
```

Для модульных и HTTP-тестов установите dev-зависимости в среде с PHP и pdo_pgsql и выполните `composer test`. Prod-образ устанавливает зависимости через `composer install --no-dev`.

[Официальная документация Laravel Octane](https://laravel.com/docs/13.x/octane)
