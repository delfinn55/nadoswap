# Источники данных и фронтенд-скрипты Nadoswap

Справочник по публичным источникам данных и клиентским Nuxt-чанкам `nadoswap.com` для локального анализа.

- **Зафиксировано по снимку:** `20261226-142329-cchnwn` (26.12.2026, `buildId`: `9811fda9-5201-4087-a134-53fc77a45028`)
- **Примечание по хешам:** имена файлов `/_nuxt/<hash>.js` содержат хеш сборки и меняются после деплоя фронта. Для повторного поиска актуальных путей используйте стабильные маркеры (имена компонентов и ключей) по списку `<script>`/`<link>` из сохранённых HTML-ответов (`exchangers/<slug>/response.html` и `catalog/response-page-*.html`).
- **Примечание по локальному хранению:** сами файлы `/_nuxt/*.js` **не сохраняются** внутри `storage/app/nadoswap/<snapshot-id>/` — в снимках лежат только HTML-страницы со ссылками на них. Для анализа кода чанков их нужно забирать отдельно с `https://nadoswap.com/_nuxt/<hash>.js`.

---

## 1. JS-скрипты фронтенда (`/_nuxt/*.js`)

| Скрипт (снимок `20261226-142329-cchnwn`) | Где подключается | Ключевые компоненты и маркеры поиска |
|---|---|---|
| `/_nuxt/BFmkijY2.js` | карточка, каталог | `exchange.table.signals.ts3.chips.`, `aml_check`, `aml_no_docs`, `chip_term`, `refundRows`, `checkRows` |
| `/_nuxt/D9JA2YpB.js` | карточка | `ExchangerPageHeader`, `ExchangerCtaCard`, `TrustGauge`, `TrustScore`, `ExchangerTrustSignalsTable`, `TrustScoreChart`, `TrustChangelog`, `TrustLayer`, `ExchangerSimilarBlock`, `ListingExchangerPage`, `score_changes`, `computed_signals`, `canonical_signals` |
| `/_nuxt/4_nC0-fV.js` | карточка | `PolicySignalChips`, `SignalChipLabel`, `SignalConditionContent`, `RefundCoverageIndicator`, `TrustScoreTabs`, `DirectionExchangerConditions`, `ExchangeTable`, `policy-signal-chip` |
| `/_nuxt/CwQWRun5.js` | карточка, каталог | `ExchangerCatalogCard`, `trust_score`, `trust_tier` |
| `/_nuxt/DZutGMFw.js` | каталог | `ExchangerCatalogPage`, `methodology` |
| `/_nuxt/BV603O51.js` | карточка, каталог | `trust_score`, `api/v1/rates`, `api/v1/popular-currencies-for-direction` |
| `/_nuxt/C5I8P416.js` | карточка | `SignalFiltersSheet`, `HeroExchangeWidget`, `api/v1/exchangers/filters`, `api/v1/exchangers/search`, `api/v1/exchangers/${...}/signals` |
| `/_nuxt/C5hLgp3G.js` | каталог | `ExchangerCatalogFilters`, `ExchangerCityLinkSelect` |
| `/_nuxt/LeybThXk.js` | карточка | `ExchangerFaq` |
| `/_nuxt/BRj2cvwu.js` | карточка, каталог | корневой бандл приложения (`app`, `error`, `nuxt-root`), базовые настройки `api/v1` |
| i18n-чанк локали (RU / EN, динамический) | карточка, каталог | в сборке `9811fda9…`: `/_nuxt/xbzeENFZ.js` (RU) и `/_nuxt/D5If9-H4.js` (EN). Имя файла не помечено явно в `response.html` (`i18n.preload: false`); после деплоя искать через импорты корневого бандла (`BRj2cvwu.js`) по ключам `exchange.table.signals.ts3.chips.*` и подписям интерфейса |

---

## 2. Страницы и SSR-источники `nadoswap.com`

| Источник | URL | Содержимое |
|---|---|---|
| Каталог обменников | `https://nadoswap.com/exchangers` и `?page=2..N` | SSR `<script id="__NUXT_DATA__">` → ключ `exchangers-catalog-ru-root-...` (`data[]`, `meta.last_page`, `meta.total`) |
| Карточка обменника | `https://nadoswap.com/{slug}` | SSR `<script id="__NUXT_DATA__">` → `exchanger-catalog-profile-{slug}-ru` (`.data`, `.similar`) и `trust-signals-{id}`; отрендеренный SSR DOM |
| Информационные страницы | `https://nadoswap.com/methodology`, `/rating`, `/faq`, `/about`, `/partners`, `/blog` | Описание методики TrustScore, ответы на вопросы, о проекте, условия для партнёров и журнал *(в локальных снимках `storage/app/nadoswap/` пока не сохраняются; разбор методики зафиксирован в `docs/knowledge/trustscore-methodology.md`)* |
| Внутреннее API | `https://nadoswap.com/api/v1/exchangers/...` | Закрыто для прямых запросов (`HTTP 403 Missing required headers`) |

---

## 3. Локальные файлы снимка (`storage/app/nadoswap/<snapshot-id>/`)

| Файл | Назначение |
|---|---|
| `manifest.json` | Метаданные сбора (UTC-время, режим, статус полноты, список обменников, ошибки, SHA-256 страниц каталога) |
| `catalog/response-page-1..N.html` *(или `catalog/response.html` при 1 стр.)* | Исходный HTML страниц каталога (включая `__NUXT_DATA__` и ссылки на каталожные чанки вроде `DZutGMFw.js`, `C5hLgp3G.js`) |
| `catalog/exchangers.json` | Сводный декодированный список обменников из всех страниц каталога |
| `exchangers/<slug>/response.html` | Исходный HTML карточки (включая `__NUXT_DATA__`, ссылки на `/_nuxt/*.js` и отрендеренные чипы `.exh__status-chips`, `.cta__status-chips`, `.verdict`, `.xts__*`) |
| `exchangers/<slug>/profile.json` | Декодированный объект `exchanger-catalog-profile-{slug}-ru.data` (`trust_score`, `trust_tier`, `refund`, `kyc`, `aml`, `refund_info`, `kyc_info`) |
| `exchangers/<slug>/trust-signals.json` | Декодированный объект `trust-signals-{id}` (`canonical_signals`, `computed_signals`, `route_signals`, `trust_score_history`, `score_changes`, `policy_changes`) |
| `exchangers/<slug>/metadata.json` | `id`, `name`, `slug`, ключи извлечения и сведения по исходному HTTP-ответу (URL, статус, время, SHA-256) |

**Когда состав файлов другой** (по `NadoswapCollector.php`):
- При сборе одной карточки (`mode: single`) папка `catalog/` не создаётся.
- Если ответ получен, но карточку не удалось разобрать или статус не `200`, в `exchangers/<slug>/` остаются только `response.html` и `metadata.json` с полем `error`.
- Если ответа не было совсем, файлов карточки нет, ошибка записана только в `manifest.json`.
