# Symfony + Nginx / PHP-FPM

Каталог с PostgreSQL 17 и OpenSearch 2.19.3. Код домена, сценарии приложения, SQL, поисковый запрос и DTO перенесены из каталога Hyperf. Nginx слушает HTTP и передаёт запросы PHP-FPM по Unix-сокету. Статический пул использует `pm.max_children=WORKERS`. PHP строит сервисы на каждый запрос, OPcache переиспользует байткод. Для запросов к OpenSearch cURL обращается к Nginx по отдельному Unix-сокету. Nginx сохраняет upstream-соединения (до 64 свободных на процесс). Имя сервиса поиска в Nginx задаётся в docker/nginx.conf. Для прямого HTTP-подключения можно задать пустую переменную OPENSEARCH_PROXY_SOCKET. После 10 000 запросов воркер перезапускается.

## Запуск

На этом ПК локальный `.env` уже подготовлен. В новой копии создайте его с отдельными значениями APP_SECRET и POSTGRES_PASSWORD. Например, из корня проекта:

```sh
test -f .env || (umask 077; sed \
  -e "s|^APP_SECRET=$|APP_SECRET=$(openssl rand -hex 32)|" \
  -e "s|^POSTGRES_PASSWORD=$|POSTGRES_PASSWORD=$(openssl rand -hex 24)|" \
  .env.example > .env)
docker compose up -d --build --wait
curl http://127.0.0.1:9521/up
```

Приложение создаёт таблицу и индекс при старте. У каждого Compose-проекта свои сеть, порты и тома. `docker compose stop` сохраняет данные.

## API

- `POST /api/v1/products` сохраняет товар в PostgreSQL, затем индексирует его в OpenSearch и возвращает 201.
- `GET /api/v1/products/{id}` читает товар по UUID.
- `GET /api/v1/products?q=Saturation&limit=20` выполняет multi_match по трём полям и сортирует по дате создания.
- `GET /up` проверяет готовность HTTP-приложения.

```sh
curl -sS -H 'Content-Type: application/json' \
  -d '{"sku":"DEMO-001","name":"Saturation Book","price_minor":1500,"currency":"RUB"}' \
  http://127.0.0.1:9521/api/v1/products
```

При `refresh=false` новый товар виден в поиске после обновления индекса. Прямые SQL-запросы идут через PDO с подготовленными выражениями; поиск использует синхронный официальный PHP-клиент OpenSearch 2.7.1.

## Нагрузочные тесты

В `loadtests/` лежат k6-сценарии поиска и чтения PostgreSQL. Следующие команды рассчитаны на тестовый каталог из 200 товаров. Для проверки поиска нужны как минимум 20 совпадений по Saturation. Для теста PostgreSQL загрузите `loadtests/postgres-read-fixture.sql` в тестовую БД.

```sh
docker compose exec -T postgres psql -U catalog -d catalog -v ON_ERROR_STOP=1 < loadtests/postgres-read-fixture.sql
python3 loadtests/search-fixture.py | docker compose exec -T opensearch curl -fsS \
  -H "Content-Type: application/x-ndjson" --data-binary @- "localhost:9200/products/_bulk?refresh=true"
docker run --rm --network catalog-symfony-fpm_default -v "$PWD/loadtests:/scripts:ro" \
  -e BASE_URL=http://web:9501 -e EXPECTED_HITS=20 -e VUS=200 -e DURATION=120s \
  grafana/k6:0.57.0 run /scripts/opensearch-app.tmp.js
```

Для отдельного замера чтения по UUID выполните после загрузки SQL-фикстуры:

```sh
docker run --rm --network catalog-symfony-fpm_default -v "$PWD/loadtests:/scripts:ro" \
  -e BASE_URL=http://web:9501 -e VUS=100 -e DURATION=30s \
  grafana/k6:0.57.0 run /scripts/postgres-read.js
```

Локальный стенд использует Intel Core Ultra X7 358H с 16 логическими CPU и 30 ГиБ доступной системе памяти. Генератор нагрузки k6, приложение и сервисы данных работают на одном ПК. У контейнеров приложений отсутствовала отдельная квота CPU. Поисковый индекс имел один основной шард и ноль реплик. У Octane было 16 HTTP-воркеров, корутины выключены. Swoole дополнительно создал 16 task workers, обработчики тестовых запросов не отправляли им задач.

При прямом HTTP из PHP-FPM в OpenSearch в 12-секундном прогоне с 16 процессами прошли 28 230 из 35 307 запросов. С повторным использованием TCP-соединений через Nginx оба скрининговых прогона с 16 процессами прошли без ошибок. [Сырые замеры прямого транспорта](loadtests/reports/direct-transport-screen.csv).

## Подбор конфигурации на локальном стенде

Выбранный лимит `WORKERS=48`. Скрининг по поиску: 200 VU, по два коротких прогона на размер пула. Проверены 4, 8, 12, 16, 24, 32, 48, 64 процессов. В двухминутный финал прошли лидер по RPS и меньший пул в пределах 3% от лидера (либо второй по скорости). В финале выбрана наименьшая конфигурация в пределах 3% от лучшего успешного RPS среди финалистов. Настройки отобраны для поиска.

| Процессы | Время, с | Успешных поисков/с | p95, мс | Ошибки |
|---:|---:|---:|---:|---:|
| 64 | 120 | 5 093 | 51,0 | 0 |
| 48 | 120 | 5 088 | 47,0 | 0 |

### Итоговое сравнение

Каждый поисковый прогон длился 120 секунд. Все четыре реализации по очереди использовали один OpenSearch (4 CPU, 4 ГиБ, heap 2 ГиБ, 200 документов). k6 проверял HTTP 200 и 20 товаров в каждом ответе. По UUID использовалась общая PostgreSQL 17 (4 CPU, 4 ГиБ, 200 строк), по два 30-секундных прогона со 100 VU. Для БД указано среднее двух RPS.

| Приложение | Воркеры | Поиск 100 VU, RPS / p95 | Поиск 200 VU, RPS / p95 | PostgreSQL 100 VU, RPS |
|---|---:|---:|---:|---:|
| Symfony PHP-FPM | 48 | 5 066 / 27,5 мс | 5 066 / 47,2 мс | 12 511 |
| Symfony RoadRunner | 24 | 5 962 / 19,7 мс | 5 953 / 37,1 мс | 14 416 |
| Laravel Octane | 16 | 4 195 / 30,1 мс | 4 182 / 56,2 мс | 9 724 |
| Hyperf | 12 | 8 320 / 19,4 мс | 8 464 / 33,8 мс | 19 849 |

Symfony FrameworkBundle 7.4.24 и PHP 8.4.28 в обеих Symfony-сборках. RoadRunner 2025.1.15 с baldinof/roadrunner-bundle 3.5.0. В PHP-FPM Nginx повторно использует TCP-соединения с поисковым узлом. У Hyperf и Octane PHP 8.4.16, Swoole 6.2.2. Это сравнение готовых конфигураций по HTTP на одном ПК. Размеры пулов, транспорт и patch-версии PHP различаются.

[Все измерения, включая p99 и ошибки](loadtests/reports/catalog-benchmark.csv).
