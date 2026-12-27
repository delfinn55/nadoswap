# Nadoswap Snapshot Collector (Laravel)

Laravel-проект для локального сбора и офлайн-исследования публичных данных каталога и карточек обменников [nadoswap.com](https://nadoswap.com/exchangers).
Снимки сохраняются на диск в виде исходных HTML-ответов и декодированных JSON-файлов — база данных, Redis и фронтенд-сборка не требуются.

## Требования и рабочие каталоги

Необходимые инструменты на хосте:

- **Docker** и **Docker Compose** (плагин `docker compose`)
- **DevPod** (`devpod`)
- **Git** и **curl** (для проверки)

Рабочие каталоги:

- **На хосте:** корень клона проекта (например, `/Users/macmini21/Sites/nadoswap`)
- **Внутри контейнера `workspace`:** `/workspaces/nadoswap` (подключается bind-монтированием с хоста)

Таблица портов по умолчанию:

| Сервис | Порт хоста | Порт контейнера | Назначение |
|---|---:|---:|---|
| `nginx` | `127.0.0.1:13088` (`NADOSWAP_HTTP_PORT`) | `80` | Локальный HTTP-вход в Laravel |
| `workspace` | не публикуется на хост | `8000` (внутренний) | PHP 8.4 CLI, Composer 2, `php artisan serve` |

Локальный URL приложения: **`http://127.0.0.1:13088`**

---

## Развёртывание из чистой копии

Выполняйте шаги по порядку.

### 1. Шаги на хосте

Выполняются из корня проекта на хосте (например, `/Users/macmini21/Sites/nadoswap`):

```bash
cd /Users/macmini21/Sites/nadoswap
```

#### 1.1. Подготовьте файлы окружения

Создайте локальные `.devcontainer/.env` и `.env` из примеров (если их ещё нет). Оба файла исключены из Git.

```bash
[ -f .devcontainer/.env ] || cp .devcontainer/.env.example .devcontainer/.env
[ -f .env ] || cp .env.example .env
```

> Не перезаписывайте существующий `.env`, если в проекте уже настроен действующий `APP_KEY`.

#### 1.2. Проверьте порт и при необходимости замените его

Убедитесь, что порт `13088` свободен среди слушающих портов хоста и контейнеров Docker (включая остановленные):

```bash
lsof -nP -iTCP:13088 -sTCP:LISTEN || true
docker ps -a --format "table {{.Names}}\t{{.Status}}\t{{.Ports}}"
devpod list
```

Если порт `13088` занят, выберите другой свободный порт и укажите его **в обоих файлах** (`.devcontainer/.env` и корневом `.env`, поскольку DevPod может передавать Compose `--env-file .env`), а также обновите `APP_URL` в корневом `.env`:

```dotenv
# .devcontainer/.env и корневой .env
NADOSWAP_HTTP_PORT=13088

# дополнительно в корневом .env
APP_URL=http://127.0.0.1:13088
```

#### 1.3. Проверьте конфигурацию Compose и запустите DevPod

```bash
docker compose -f .devcontainer/docker-compose.yml --env-file .devcontainer/.env config
devpod up . --id nadoswap --ide none
```

**Что выполняется автоматически при запуске DevPod:**

- Собирается образ `workspace` с PHP 8.4 (расширения `bcmath`, `intl`, `pcntl`, `zip`) и Composer 2.
- Корень проекта на хосте монтируется в `/workspaces/nadoswap` — исходники и каталог снимков `storage/app/nadoswap/` сохраняются на хосте при остановке и пересоздании контейнеров.
- Запускаются контейнеры `workspace` и `nginx` с публикацией `127.0.0.1:${NADOSWAP_HTTP_PORT:-13088} -> 80`.
- Скрипт `.devcontainer/scripts/workspace-entrypoint.sh` ожидает появления файлов `artisan`, `vendor/autoload.php` и `.env`, после чего автоматически создаёт рабочие подкаталоги `storage/` и `bootstrap/cache/` и запускает `php artisan serve --host=0.0.0.0 --port=8000` (при необходимости сервер можно запустить вручную командой `./.devcontainer/scripts/artisan-serve.sh` с хоста).

#### 1.4. Войдите в контейнер `workspace`

```bash
./.devcontainer/scripts/workspace-shell.sh
```

(Также доступен вход через `ssh nadoswap.devpod`.)

---

### 2. Шаги внутри контейнера `workspace`

Все команды Laravel и Composer выполняются внутри `workspace` из `/workspaces/nadoswap`:

```bash
cd /workspaces/nadoswap
php -v
composer --version
```

#### 2.1. Установите зависимости PHP

```bash
composer install
```

#### 2.2. Сгенерируйте ключ приложения (только при первом запуске)

Если в `.env` значение `APP_KEY=` пустое, создайте ключ:

```bash
grep -q '^APP_KEY=.\+' .env || php artisan key:generate
```

> База данных и миграции не нужны: в `.env.example` настроены `SESSION_DRIVER=file`, `CACHE_STORE=file` и `QUEUE_CONNECTION=sync`.

#### 2.3. Проверьте Artisan и права записи

```bash
php artisan --version
php artisan nadoswap:collect --help
php -r 'var_dump(is_writable("storage"), is_writable("storage/logs"), is_writable("bootstrap/cache"));'
```

Ожидается вывод версии Laravel, справки команды `nadoswap:collect` и трёх `bool(true)`.

---

### 3. Проверка доступности приложения с хоста

После установки зависимостей и появления `.env` встроенный entrypoint в `workspace` автоматически поднимет HTTP-сервер Laravel (обычно в течение 2–3 секунд). Проверьте ответ с хоста:

```bash
curl -sS -I http://127.0.0.1:13088 | head -n 5
```

Ожидается `HTTP/1.1 200 OK`. Также можно открыть `http://127.0.0.1:13088` в браузере.

---

### 4. Остановка и повторный запуск

Команды выполняются **на хосте** из корня проекта:

```bash
# Остановить контейнеры проекта (снимки в storage/app/nadoswap сохраняются на хосте)
devpod stop nadoswap

# Повторно запустить проект
devpod up . --id nadoswap --ide none
```

При повторном запуске контейнеры поднимутся автоматически вместе с `nginx` и `php artisan serve`.

---

## Наполнение

Команды сбора выполняются **внутри контейнера `workspace`** из `/workspaces/nadoswap`.
Каждый запуск создаёт новую папку с уникальным идентификатором снимка (`YYYYMMDD-HHMMSS-<6-символов>` в UTC) и **никогда не перезаписывает** предыдущие снимки.

### Сбор одной карточки (для проверки)

Запрашивается только указанная карточка (`https://nadoswap.com/<slug>`), каталог и остальные обменники не запрашиваются:

```bash
php artisan nadoswap:collect --slug=onemoment
```

### Сбор всего каталога

Динамически загружаются все страницы `https://nadoswap.com/exchangers` (с учётом пагинации), затем последовательно собираются карточки всех найденных обменников:

```bash
php artisan nadoswap:collect
```

Дополнительные необязательные параметры:

- `--delay-ms=350` — пауза между HTTP-запросами (мс)
- `--timeout=20` — таймаут одного запроса (сек)
- `--retries=3` — число повторов при временных ошибках (`429`, `5xx`, сетевые сбои)

### Где сохраняются снимки

- **Внутри контейнера `workspace`:** `/workspaces/nadoswap/storage/app/nadoswap/<snapshot-id>/`
- **На хосте:** `<корень-проекта>/storage/app/nadoswap/<snapshot-id>/` (например, `/Users/macmini21/Sites/nadoswap/storage/app/nadoswap/<snapshot-id>/`)

Каталог `storage/app/nadoswap/` исключён из Git.

Структура снимка:

```text
storage/app/nadoswap/<snapshot-id>/
├── manifest.json
├── catalog/                        # только в режиме полного каталога
│   ├── response-page-1.html        # исходные HTML-ответы страниц каталога (или response.html, если 1 страница)
│   ├── ...
│   └── exchangers.json             # сводный декодированный список из каталога
└── exchangers/
    └── <slug>/
        ├── response.html           # исходный HTML-ответ карточки до декодирования
        ├── profile.json            # объект профиля (exchanger-catalog-profile-<slug>-ru.data)
        ├── trust-signals.json      # объект сигналов (trust-signals-<id>)
        └── metadata.json           # ID, название, slug, URL, HTTP-статус, время получения, SHA-256
```

### Проверка `manifest.json` и статуса полноты

Вывести сводку последнего снимка внутри `workspace`:

```bash
SNAPSHOT_ID=$(ls -1 storage/app/nadoswap | sort | tail -n 1)
echo "Snapshot: $SNAPSHOT_ID"
php -r '
$m = json_decode(file_get_contents("storage/app/nadoswap/" . $argv[1] . "/manifest.json"), true, 512, JSON_THROW_ON_ERROR);
echo json_encode([
    "snapshot_id" => $m["snapshot_id"],
    "mode" => $m["mode"],
    "status" => $m["status"],
    "complete" => $m["complete"],
    "started_at" => $m["started_at"],
    "finished_at" => $m["finished_at"],
    "catalog_pages_fetched" => $m["catalog_pages_fetched"],
    "catalog_pages_expected" => $m["catalog_pages_expected"],
    "exchangers_total" => $m["exchangers_total"],
    "succeeded_count" => $m["succeeded_count"],
    "failed_count" => $m["failed_count"],
    "errors_count" => count($m["errors"]),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
' "$SNAPSHOT_ID"
```

#### Как отличить успешный сбор от неполного

| Признак | Полный (успешный) сбор | Неполный сбор |
|---|---|---|
| Код завершения `php artisan nadoswap:collect` | `0` | `1` (ненулевой) |
| `manifest.json → status` | `"complete"` | `"incomplete"` |
| `manifest.json → complete` | `true` | `false` |
| `manifest.json → failed_count` | `0` | `> 0` (или ошибка каталога) |
| `manifest.json → errors` | `[]` | содержит объекты `{stage, slug, url, http_status, reason, occurred_at}` |

При ошибке отдельной карточки команда записывает URL и причину в `errors`, продолжает сбор остальных обменников, помечает снимок как `incomplete` и завершается с ненулевым кодом.

### Чтение выбранного снимка без сети (`SnapshotReader`)

Класс `App\Nadoswap\SnapshotReader` читает файлы снимка строго с диска (`Storage::disk('nadoswap')`) и не выполняет сетевых запросов.
Если снимок или один из файлов отсутствует либо содержит повреждённый JSON, выбрасывается `App\Nadoswap\Exceptions\SnapshotReadException` с точным указанием идентификатора снимка и пути к проблемному файлу.

Пример запуска внутри `workspace`:

```bash
SNAPSHOT_ID=$(ls -1 storage/app/nadoswap | sort | tail -n 1)

php artisan tinker --execute='
$reader = \App\Nadoswap\SnapshotReader::open("'"$SNAPSHOT_ID"'");
$all = $reader->all();
$one = $reader->find("onemoment");

dump([
    "snapshots" => \App\Nadoswap\SnapshotReader::availableSnapshots()->all(),
    "total_in_snapshot" => $all->count(),
    "onemoment_id" => $one["id"],
    "onemoment_trust_score" => $one["profile"]["trust_score"] ?? null,
    "onemoment_aml_no_docs" => $one["profile"]["refund_info"]["aml_check"]["aml_no_docs"] ?? null,
    "onemoment_kyc_refund_aml_no_kyc" => $one["trust_signals"]["canonical_signals"]["kyc_refund_aml_no_kyc"] ?? null,
]);
'
```
