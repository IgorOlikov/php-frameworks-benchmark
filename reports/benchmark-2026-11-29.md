# Каталог: сравнение четырёх проектов на равных ресурсах (29.11.2026)

## Стенд

- Intel Core i7-8700K, 6 физических ядер / 12 потоков. Docker, `--cpuset-cpus` по физическим ядрам (без общих HT-соседей):
  - **приложение**: ядра 3–4 → CPU `3,4,9,10` (4 потока) — одинаково для всех проектов; у FPM nginx и php-fpm делят эти же CPU;
  - **PostgreSQL 18 / OpenSearch 2.19.3** (heap 2 ГиБ): ядра 0–1 → CPU `0,1,6,7`;
  - **k6 2.3**: ядра 2 и 5 → CPU `2,5,8,11`.
- Под нагрузкой приложение занимает ~400% из 400%, PostgreSQL ~200–250% из 400%: узкое место — PHP, а не БД и не k6.
  Две первые раскладки отброшены: в первой Hyperf упирался в PostgreSQL, во второй — в k6.
- У каждого проекта своя БД (`c_<project>`) и свой индекс (`p_<project>`), создаются самим приложением при старте.
- Данные: 200 строк `postgres-read-fixture.sql`; 200 документов `search-fixture.py`.
- DB: `postgres-read.js`, 100 VU, 30 с; поиск: `opensearch-app.tmp.js`, 200 VU, 45 с, проверка 20 товаров в ответе.
  Перед каждым замером 8 с прогрева. Во всех прогонах финала 0 ошибок и 0 проваленных проверок.

## Итог (контрольный раунд с замером CPU и памяти)

| Проект | DB до | DB после | Прирост | Поиск до | Поиск после | Прирост |
|---|---:|---:|---:|---:|---:|---:|
| Hyperf + Swoole | 10 014 | **19 075** (W8) | +90% | 3 562 | **6 489** (W8) | +82% |
| Laravel Octane | 2 111 | **6 207** (W8) | +194% | 1 221 | **3 026** (W16) | +148% |
| Symfony RoadRunner | 4 504 | **7 266** (W8) | +61% | 2 403 | **3 236** (W24) | +35% |
| Laravel Octane + RoadRunner (новый проект; «до» — штатный PSR-7 воркер) | 3 510 | **3 925** (W16) | +12% | 2 006 | **2 183** (W24) | +9% |
| Symfony PHP-FPM | 3 038 | **3 875** (W12) | +28% | 1 489 | **1 702** (W24) | +14% |

До оптимизации порядок: Hyperf > RR > FPM > Octane. После Octane второй в обоих тестах (поиск — после дооптимизации, см. ниже); FPM последний.

## CPU и память (cgroup, `memory.current − inactive_file`, как в `docker stats`)

| Проект / тест | W | RPS | CPU прил. | RPS/поток | Память покой | Память пик | CPU БД/OS |
|---|---:|---:|---:|---:|---:|---:|---:|
| Hyperf до, БД / поиск | 12 | 10 014 / 3 562 | 372% / 400% | 2 692 / 891 | 48 / 62 МиБ | 73 / 88 МиБ | 231% / 161% |
| Hyperf после, БД / поиск | 8 | 19 075 / 6 489 | 373% / 398% | 5 114 / 1 630 | 42 / 55 МиБ | 57 / 84 МиБ | 279% / 302% |
| Octane до, БД / поиск | 12 | 2 111 / 1 221 | 397% / 398% | 532 / 307 | 339 / 380 МиБ | 381 / 463 МиБ | 50% / 56% |
| Octane после, БД / поиск | 8 / 16 | 6 090 / 3 011 | 399% / 399% | 1 526 / 755 | 173 / 227 МиБ | 181 / 242 МиБ | 82% / 130% |
| RR до, БД / поиск | 24 | 4 504 / 2 403 | 398% / 397% | 1 132 / 605 | 396 / 488 МиБ | 502 / 621 МиБ | 107% / 101% |
| RR после, БД / поиск | 24 / 12 | 5 342 / 2 517 | 396% / 395% | 1 349 / 637 | 462 / 241 МиБ | 650 / 435 МиБ | 80% / 117% |
| FPM до, БД / поиск | 48 | 3 038 / 1 489 | 400% / 400% | 760 / 372 | 39 / 83 МиБ | 85 / 128 МиБ | 74% / 68% |
| FPM после, БД / поиск | 12 / 24 | 3 875 / 1 702 | 400% / 400% | 969 / 426 | 32 / 35 МиБ | 45 / 82 МиБ | 54% / 77% |

- Приложение загружает выделенные 4 потока на 393–400% (кроме исходного Hyperf в тесте БД), значит ограничивает PHP.
- Эмуляция prepare снизила CPU PostgreSQL на 1 000 RPS с ~24% до 13–15% у всех проектов.
- Самые экономные по памяти — Hyperf и FPM; RoadRunner растёт почти линейно с числом воркеров (exec-процессы без copy-on-write).
- Скрипты: `bench-measure.sh` (прогрев + k6 + мониторинг), `bench-mon.py` (CPU/память из cgroup).

## Поиск: OpenSearch SDK и native HTTP client

Во все проекты добавлен второй эндпоинт поиска `GET /api/v1/native/products` — тот же use case, валидация и ответ, что у
`GET /api/v1/products`, но запрос к OpenSearch идёт не через opensearch-php SDK и Guzzle, а через `Native\NativeHttpClient`:
HTTP/1.1 keep-alive поверх PHP stream-сокета (Content-Length/chunked, HEAD, Connection: close, только http://).
Тело запроса и гидрация вынесены в общий `OpenSearchProductDocument`, поэтому оба адаптера шлют и читают одинаковый JSON.

- Hyperf: пул `NativeHttpClientPool` на `Swoole\Coroutine\Channel` (соединение на корутину, сокет под SWOOLE_HOOK_ALL).
- Octane и RoadRunner: один клиент на воркер.
- PHP-FPM: persistent-сокет (`STREAM_CLIENT_PERSISTENT`), живёт между запросами FPM-процесса — без прокси nginx.
- Перед повторным использованием соединения `stream_select` проверяет, что на нём нет непрочитанных байтов и EOF.

Стоимость одного запроса к OpenSearch (CPU, с json_decode): SDK+Guzzle ~230–270 мкс (Hyperf с PoolHandler ~200), curl с переиспользованием 91,
новый curl через прокси nginx 183, Swoole Coroutine\Http\Client 104, PHP stream-сокет 58 (68 в корутине).

| Проект | OpenSearch SDK | native HTTP client | Прирост | p95, мс SDK → native | p99, мс SDK → native | CPU OpenSearch | Воркеры native |
|---|---:|---:|---:|---:|---:|---:|---|
| Hyperf | 6 494 | **9 131** | +41% | 49,1 → 35,6 | 52,0 → 44,4 | 303% → 356% (предел OpenSearch) | 8, пул 16 |
| Laravel Octane | 2 920 | **3 919** | +34% | 77,0 → 57,8 | 84,4 → 62,5 | 128% → 158% | 12 |
| Symfony RoadRunner | 2 521 | **3 400** | +35% | 90,2 → 64,5 | 111,6 → 67,9 | 115% → 148% | 24 |
| Symfony PHP-FPM | 1 703 | **2 603** | +53% | 125,4 → 79,1 | 130,0 → 81,3 | 76% → 110% | 12 |

Обе версии измерены в одной серии на одних образах. Проверки: тесты клиента против настоящего TCP-сервера и адаптера (Octane 30, Hyperf 30,
Symfony по 17 тестов — в Symfony добавлен PHPUnit); ответы SDK- и native-эндпоинтов побайтно совпадают на 35 запросах в каждом проекте;
после перезапуска OpenSearch 40/40 запросов успешны во всех проектах.
Ограничения: только http://, без TLS, авторизации, балансировки по узлам и ретраев (кроме повторной отправки на закрытом соединении).

## Symfony RoadRunner и новый проект Laravel Octane + RoadRunner

**Symfony RoadRunner.** `roadrunner-http` v4 передаёт каждый запрос в PHP в protobuf; без `ext-protobuf` его разбирает `google/protobuf` на чистом PHP.
`pecl install protobuf` в Dockerfile: `/up` 6 507 → 9 197 RPS (+41%), БД 5 294 → 6 806 (+29%). Сервисы через конструктор контроллера (не через
аргументы экшенов — ArgumentResolver делал Reflection на каждом запросе): +2%. 8 воркеров на БД: 7 266 RPS. Итог: БД 4 504 → **7 266**, поиск SDK
2 403 → **3 236**, native **4 178**. GOGC=400 — без эффекта. В PHP-FPM внедрение через конструктор замедлило на 8% (контроллер строится на каждый
запрос) — там оставлены аргументы экшенов.

**Laravel Octane + RoadRunner** (`laravel-octane-rr/`): копия Octane-проекта со всеми оптимизациями, `octane:start --server=roadrunner`,
официальный PHP + `ext-protobuf` + `rr`. `bin/roadrunner-worker` с `DirectRoadRunnerClient` — запрос Laravel строится прямо из запроса RoadRunner
без PSR-7 (+7% к штатному воркеру; 7 тестов на совпадение с PSR-7-путём). Итог: БД 3 925, поиск SDK 2 183, native 2 919 RPS; память ~1–1,5 ГиБ.
Внутри процесса цикл Octane стоит одинаково на Swoole и RoadRunner (343 / ~730 мкс), разница — в транспорте и модели процессов RoadRunner;
точную причину оставшегося разрыва найти не удалось.

**Octane (Swoole)**: из `PrepareSandbox` убран `FlushLocaleState` (API не меняет локаль, сброс дёргал пересчёт локали Carbon): −7% CPU внутри процесса,
БД 6 090 → 6 207.

## Что изменено

### Все проекты
- **`PDO::ATTR_EMULATE_PREPARES = true`** (Octane `config/database.php`, Hyperf `config/autoload/databases.php`,
  Symfony `ConnectionFactory`; можно выключить через `DB_EMULATE_PREPARES=false`). Нативные prepare в pdo_pgsql — это
  Parse/Bind/Execute плюс DEALLOCATE, эмуляция — один запрос. DB: Octane +11%, Hyperf +17%, FPM +5%, RR +9%.
  Запись проверена: boolean и int сохраняются и читаются корректно.

### Laravel Octane
1. `swoole.clear_opcache=false` — Octane вызывал `opcache_reset()` при старте каждого воркера, OPcache застревал в
   `restart_pending` (≈65 файлов в кеше вместо ≈735).
2. `octane.task_workers=0` — `--task-workers=0` из CLI превращался в `auto` (лишний task-воркер на каждый CPU).
3. `docker/php.ini`: `validate_timestamps=0`, JIT tracing (+30%).
4. Use case'ы и репозиторий — singleton и прогрев в `octane.warm` (иначе sandbox-клон создаёт их заново).
5. `App\Octane\PrepareSandbox`: 19 нужных Octane-listener'ов создаются один раз на воркер и вызываются из одного
   listener'а. Стандартные ~35 штук на каждый запрос резолвились через контейнер (+8%, затем ещё +5–7%).
6. `bootstrap/app.php`: убраны `TrustProxies`, `HandleCors`, `PreventRequestsDuringMaintenance`,
   `InvokeDeferredCallbacks`, `SubstituteBindings` (+24%). **CORS для публичного API нужно вернуть.**

### Дооптимизация Octane (валидация поиска и сборка)
- `SearchProductsQuery` вместо FormRequest `SearchProductsRequest`: те же правила, семантика и сообщения Laravel; 9 новых тестов проходят и на старом, и на новом коде.
- `Dockerfile`: официальный `php:8.4-fpm-alpine` (8.4.28) + Swoole 6.2.2 из PECL вместо `hyperf/hyperf:8.4-alpine` (Alpine php84 8.4.16).
- `composer.json`: `guzzlehttp/guzzle ^7.9` вместо `^8.6`.

| Вариант (БД W8, поиск W16) | БД | Поиск |
|---|---:|---:|
| A. оптимизированный Octane | 5 972 | 2 156 / 2 190 |
| A + официальный PHP | 6 175 | 2 298 |
| B. A + ручная валидация | 5 925 | 2 700 |
| C. B + Guzzle 7 | 5 877 | 2 833 |
| D. B + официальный PHP | 6 116 | 2 890 |
| E. B + официальный PHP + Guzzle 7 | 6 119 / 6 116 | 2 999 / 2 996 |
| итоговый образ из проекта (= E) | **6 090** | **3 011** |

### Дооптимизация Hyperf
- `MetricMiddleware` временно закомментирован в `config/autoload/middlewares.php` (процесс метрик при `noop` не запускается): `Timer::end()` делает `make(MetricFactoryInterface::class)` — новую фабрику через DI на каждый запрос. БД +20%, поиск +10%.
- `SearchProductsQuery` вместо FormRequest с семантикой hyperf/validation (пустые строки не проверяются, старые тексты ошибок); 8 тестов проходят на старом и новом коде. Поиск +29%.
- `docker/Dockerfile`: официальный `php:8.4-fpm-alpine` + Swoole 6.2.2 (coroutine pgsql, curl-native, c-ares). Поиск +3–4%. `zend.assertions=-1` в `base.ini`
  (без него падает неверный `assert` в `PostgreSQLProductRepository`); та же настройка в php.ini Octane и Symfony — без влияния на результаты.

| Вариант (W8) | БД | Поиск |
|---|---:|---:|
| H0. после контрольного раунда | 16 054 | 4 399 |
| H1. + валидация | 15 939 | 5 670 |
| H2. + без MetricMiddleware | 19 084 / 19 218 | 6 237 / 6 284 |
| H3. + официальный PHP | 19 181 | 6 510 / 6 494 |
| итоговый образ (= H3) | **19 075** | **6 489** |
| H4. эксперимент: голый Swoole HTTP вместо SDK+Guzzle (не внесён) | — | 8 533 / 8 492 |

На БД итоговый Hyperf упирается в PostgreSQL (279% из 400%, приложение 373%); на H4 OpenSearch занят на 377%.

### Hyperf
- `config/autoload/server.php`: `OPTION_MAX_REQUEST` 10 000 → `env('SWOOLE_MAX_REQUEST', 200000)` (БД +30%).
  При 12k RPS каждый воркер перезапускался раз в ~6 с (69 раз за замер), старый воркер упирался в exit timeout и убивался принудительно,
  изредка с ошибками. Тот же тест у Octane, RR и FPM (`--max-requests`, `max_jobs`, `pm.max_requests`) эффекта не дал — у них не менялось.
- `docker/php/prod.ini`: JIT tracing (поиск +25%).
- `compose.prod.yaml`: `METRIC_DRIVER=noop` по умолчанию. Prometheus-middleware стоил ~5% на БД; вернуть — `METRIC_DRIVER=prometheus`.
- Лучшее число воркеров на 4 потоках — 8. При 4 воркерах пул БД (10 на воркер) не выдерживает 100 VU (6 ошибок).
  `OPENSEARCH_COROUTINE_CONCURRENCY=25` результат не улучшил.

### Symfony PHP-FPM
- `docker/start.sh`: OPcache preload скомпилированного контейнера после `cache:warmup` (DB +20%, поиск +14%;
  отключается `PRELOAD=0`). Preload нельзя класть в общий php.ini: `bin/init.php` стартует раньше, чем создаётся файл.
- Пул: 12–24 процесса на 4 потока лучше, чем 48.
- Без эффекта или хуже: JIT (3 000 против 3 024), keep-alive nginx↔FPM (`fastcgi_keep_conn`): 2 092 RPS и ошибки.

### Symfony RoadRunner
- `docker/php.ini`: JIT tracing (DB +9%). Число воркеров 8–24 почти не влияет.

## Что смотрели и не меняли
- Режимы Swoole у Octane (SWOOLE_BASE, `dispatch_mode` 1/3) — без эффекта.
- Голый Guzzle HandlerStack для клиента OpenSearch в Octane — без эффекта (SDK ходит через PSR-18 `sendRequest`).
- Валидация Laravel (FormRequest) стоила ~255 мкс CPU на поисковый запрос против ~15 мкс у Symfony Validator — заменена, см. «Дооптимизация Octane».
- Hyperf и Symfony используют тот же SDK OpenSearch и Guzzle, что и Octane.

## Замечания
- Octane отклоняет `"description": ""` (422 из-за `ConvertEmptyStringsToNull`), Hyperf и Symfony принимают.
  Так было и до изменений.
- Число воркеров зависит от машины. `OCTANE_WORKERS`, `SWOOLE_WORKER_NUM`, `WORKERS` в compose не менялись
  .
- Разброс повторных прогонов 2–6%.

Сырые результаты всех итераций: `benchmark-2026-11-29-raw.txt`. Скрипты стенда: `bench-app.sh`, `bench-k6.sh`, `bench-run.sh`.
