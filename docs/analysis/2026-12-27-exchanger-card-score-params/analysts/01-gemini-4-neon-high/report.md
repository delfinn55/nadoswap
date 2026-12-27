## Summary

### Q01. Какие параметры и по какой точной формуле/весам формируют основной балл trust_score (0–100), уровень доверия trust_tier и запасной расчёт при отсутствии числового балла (null/0), а какие присутствующие в данных поля имеют нулевой или неразделимый вклад? Необходимо независимо проверить формулу на всех 9 полных снимках (666 записей карточек) и на всех 71 уникальных записях score_changes.

Основной балл trust_score (0–100) формируется по точной аддитивной формуле методики v1.3 от базы 50 за счёт 6 групп факторов: aml_outcome (manual_review +4, freeze −14), aml_recover_path (described +8, unclear/denied 0), kyc_mode (optional/depends_on_amount +2, required −2), kyc_refund_aml_no_kyc (true +4, false/null 0), твёрдых сценариев возврата firm (A +1, B +2, C +3, E +4, F +3) и открытых споров BestChange (1 спор −6, 2 спора −10), что подтверждено с 0 расхождений на 666/666 записях (9 полных снимков × 74 обменника) и на всех 58/58 переходах в 71 записи score_changes. Уровни trust_tier соответствуют порогам 85+ (максимальный, не наблюдался), 70–84 (high, 35/74), 35–69 (moderate, 38/74), 1–34 (risk, 1/74 — alfabitorg 32) и 0/null (не наблюдались; по коду в шапке/CTA/каталоге/таблице направлений выводится «—», а в блоке «Обзор надёжности», по D05, используется запасной процент true-сигналов computed_signals). Остальные присутствующие в снимках поля (комиссия возврата fee_max_pct кроме 15%, aml_check.*, kyc_required_always, kyc_freeze_on_refusal, лицензия, отзывы, жалобы на задержки, скорость ETA, флаги площадок и доступность) имеют нулевой вклад, при этом aml_recover_path=denied неразделим с fee_max_pct=15% (единственный обменник sapsanexcc), а состояния aml_outcome=refund, kyc_mode=no_kyc, D=firm, refusal и ≥3 споров в данных не встречались.

### Q02. От каких именно параметров и по каким правилам формируются 4 тематических под-счётчика на карточке обменника (Возвраты, KYC / AML, Отзывы, Качество сервиса) и как они соотносятся с основным баллом trust_score?

Четыре под-счётчика на карточке обменника точно воспроизведены на 74/74 обменниках (296/296 значений): «Возвраты» (X из 6) равен refund_info.coverage_score (число сценариев A–F со статусом firm); «KYC / AML» (Y из 6) — число значений true среди 6 computed_signals (4 сигнала s.aml.* + 2 сигнала s.kyc.*); «Отзывы» (Z из 4) — число true среди min_reviews_100, no_negative_7d, no_disputes и no_negative_30d с принудительным обнулением no_disputes при disputes_state=untracked (eecrypto, samurai-exchange); «Качество сервиса» (W из 2) — число true среди s.quality.no_delay_complaints и s.quality.no_support_silence (без execution_under_30min). Под-счётчики являются чисто витринными агрегатами и не участвуют в формуле trust_score, расходясь с ней по весам и знаку: в «KYC / AML» негативные aml_outcome_freeze (−14 в балле) и kyc_freeze_on_refusal (0 в балле) добавляют по +1, при этом 5/6 и 6/6 структурно недостижимы (макс. 4/6), а «Качество сервиса» фактически ограничено 1/2 (no_support_silence=unknown у 74/74).

### Q03. Какие параметры, условия и правила (по коду /_nuxt/*.js, словарю RU i18n и отрендеренному SSR HTML) формируют все текстовые подписи, плашки/чипы, цвета/стили и вердикты на: (а) странице обменника /{slug} (шапка, блок CTA, Обзор надёжности/шкала, статус- и мета-чипы, таблица сигналов, FAQ), (б) карточке в каталоге /exchangers и блоке похожих обменников, (в) строке/карточке обменника в таблице направлений (ExchangeTable / DirectionExchangerConditions)?

На странице обменника /{slug} (ExchangerPageHeader, ExchangerCtaCard, TrustScore/TrustGauge, ExchangerTrustSignalsTable, TrustScoreChart, ExchangerFaq) действуют двухцветная раскраска балла в шапке/CTA/графике (>=70 #00b774, <70 #ff652b; 74/74), 2 чипа политики из BFmkijY2.js:M() («Возврат: X из 6» с 6-полосным индикатором и «Проверка KYC и AML: ...» с 5 вариантами и суффиксом срока при chip_term.firm=true для refund_no_docs/refund_after_docs; 74/74), 5-ступенчатый градиент шкалы и вердикты по порогам (74/74), захардкоженная подпись «Методика v1.1» (74/74) и шаблонный FAQ (73/74 + аномалия «уровень риска» у alfabitorg). В карточке каталога /exchangers и блоке похожих (ExchangerCatalogCard) выводятся чипы доступности, городов, лицензии и споров (74/74), отдельные строки Trust Score (с классом xc-row--{trust_tier}, 41/41 заполненных cat.rows), «Возврат» (4 формулировки по coverage_score и наличию сценариев), «KYC» (5 бэкенд-подписей) и «Проверка AML» (строго по aml_outcome: 5/5 «Могут заморозить средства» и 69/69 «На усмотрение сервиса»), с сортировкой 50 доступных + 24 недоступных по убыванию trust_score. В таблице направлений (ExchangeTable, DirectionExchangerCard, DirectionExchangerConditions, TrustScoreTabs) применяются табы 35+/70+/85+, верхние плашки «Макс. доверие» и «Лучший курс» (по is_best_choice/is_best_price), трёхцветная+серая раскраска балла (#00b774/#ff652b/#f01d2b/rgba(0,0,0,0.5)), те же 2 чипа M() и раскрываемая таблица условий A()/E() с цитатами и подвалом от 12.11.2026.

### Q04. Какие расхождения, противоречия и пробелы существуют между документацией (/methodology и docs/knowledge), клиентским кодом /_nuxt/*.js, фактически отрендеренным SSR HTML карточек и реальным расчётом trust_score на массиве из 9 полных снимков (включая независимую ревизию утверждений и списка конфликтов из docs/knowledge)?

Независимая ревизия подтвердила 7 из 9 конфликтов из docs/knowledge (D05) на массиве из 9 снимков (666 записей) и 74 SSR-карточек (версии v1.4/v1.3/v1.1, расхождение весов v1.3 с /methodology, споры только BestChange, нулевой вклад отзывов при упоминании их в FAQ, несовпадение плашек /methodology и чипов, конфликт aml_check.code vs aml_outcome, конфликт «KYC обязателен» vs kyc_mode=optional у alfabitorg и crystalmoney), а по 2 пунктам (#3 и #4) подтвердила часть по данным (50+24 в каталоге снимка 8 вместо 49+25), указав на отсутствие исходных HTML /rating, /partners, /about, /faq и /blog в выгрузке. Дополнительно выявлено 9 новых расхождений и пробелов: 4-я захардкоженная дата правил (12.11.2026 в xbzeENFZ.js), инверсия знака в под-счётчике «KYC / AML» (freeze и freeze_on_refusal дают +1) и недостижимость 5/6–6/6, потолок 1/2 в «Качестве сервиса», ложноположительный сигнал aml_outcome_refund=true у 68/74 обменников с manual_review (включая 12 «могут не вернуть»), расхождение числа отзывов в шапке и canonical_signals у 71/74 обменников (9 сервисов с 575–16 404 отзывами проваливают min_reviews_100), маскирование no_disputes при untracked, флаг review_reasons=refund_scenario_e_mismatch у 19/74 обменников, зеркальный конфликт KYC у xchaingerapp, а также несогласованность цветовых схем между поверхностями, расхождение «уровень риска» vs «Низкий уровень доверия» в FAQ alfabitorg и отсутствие в коде красной зоны комиссии >=20% и зелёной плашки «Без удержания».

# Полный технический разбор формирования балла TrustScore и подписей карточек Nadoswap

## 1. Исходные данные и методология независимой проверки

Исследование выполнено строго по переданному согласованному снимку материалов (`D01`–`D09`), без сетевых обращений и модификации файлов:
- **База знаний (опорный материал, подлежащий проверке):** `D04` (`nadoswap-sources.md`), `D05` (`trustscore-methodology.md`, охват — 8 снимков / 592 записи).
- **Первичные артефакты для независимой верификации:**
  - `D06`: фиксация актуальности `https://nadoswap.com/methodology` (`v1.4 · обновлено 06.10.2026`, UTC `2026-12-27T17:24:56Z`).
  - `D07`: исходный код 5 ключевых клиентских чанков (`BFmkijY2.js`, `CwQWRun5.js`, `LeybThXk.js`, фрагменты `D9JA2YpB.js` и `4_nC0-fV.js`).
  - `D08`: словарь русской локализации (`xbzeENFZ.js`).
  - `D09`: полная декодируемая выгрузка всех **9 полных снимков** `storage/app/nadoswap/*` (`2026-12-26T14:23:29Z` … `2026-12-27T16:58:41Z`, **666 записей** = 9 × 74 обменника, `0` ошибок; неполный снимок `20261227-155956-nbkjfd` исключён), **71 уникальной записи `score_changes`** и извлечённого **SSR DOM 74 страниц обменников и 74 карточек каталога**.
- **Воспроизводимость:** все расчёты вручную проверены по таблицам `D09` и оформлены в автономный скрипт стандартной библиотеки Python 3 `extras["analysis.py"]` (читает словарь документов из `stdin`, реконструирует все 9 снимков из `[EXCHANGERS_74]` + `[CROSS_SNAPSHOT_DIFFS_80]`, верифицирует формулу балла на 666 записях, 71 запись `score_changes`, 4 под-счётчика, SSR-чипы/стили/вердикты и каталог).

---

## 2. Q01 — Формула `trust_score`, уровни `trust_tier`, запасной расчёт и нулевые/неразделимые поля

### 2.1. Точная аддитивная формула (методика `v1.3`, подтверждена на 666/666 записях)

$$\text{TrustScore} = 50 + w_{\text{aml\_outcome}} + w_{\text{aml\_recover}} + w_{\text{kyc\_mode}} + w_{\text{kyc\_aml\_refund}} + \sum_{s \in \{A,B,C,E,F\}} w_s(\text{firm}) + w_{\text{disputes}}$$

| Компонент | Точное поле (`profile.json` / `canonical_signals`) | Значение | Вес | Частота в снимке 8 (74) | Источник доказательства | Статус доказанности |
|---|---|---|---:|---:|---|---|
| База | — | всегда | `50` | 74/74 | `D05`, `D09` (`cryptoxchange`: `None → 50`) | Подтверждено на 666/666 |
| Исход AML | `c.aml_outcome` / `p.ri.aml_outcome` | `manual_review` | `+4` | 69/74 | `D09` (`cryptoxchange` +4; `garantiya`/`btcchange24com` +18) | Подтверждено на 666/666 (сдвиг от «не описан» — по 1 записи) |
| Исход AML | `c.aml_outcome` / `p.ri.aml_outcome` | `freeze` | `−14` | 5/74 | `D09` (`garantiya`, `btcchange24com`: `freeze→manual_review +18`) | Подтверждено на 666/666 |
| Исход AML | `c.aml_outcome` | `not_described` / `null` | `0` | 0/74 | `D09` (`cryptoxchange` 2026-12-08) | Только по 1 переходу `score_changes` |
| Исход AML | `c.aml_outcome` | `refund` («вернут») | `UNKNOWN` | 0/74 | — | Не наблюдалось в снимках |
| Выход из AML | `c.aml_recover_path` / `p.ri.aml_recover_path` | `described` | `+8` | 68/74 | `D09` (`garantiya`, `btcchange24com`, `cryptoxchange`: `+8`) | Подтверждено на 666/666 |
| Выход из AML | `c.aml_recover_path` | `unclear` | `0` | 5/74 | `D09` (`alfabitorg`, `atm24pro`, `lemoonpl`, `nimlabeu`, `samurai-exchange`) | Подтверждено на 666/666 |
| Выход из AML | `c.aml_recover_path` | `denied` | `0` *(совместно с `fee=15%`)* | 1/74 | `D09` (`sapsanexcc`: `50−14+0+2+2+3=43`) | Неразделимо по данным с `fee_max_pct=15` |
| Режим KYC | `c.kyc_mode` / `p.ki.mode` | `optional` / `depends_on_amount` | `+2` | 63 + 5 = 68/74 | `D09` (`cryptoxchange` +2; `crystalmoney`/`multixchange` ±4) | Подтверждено на 666/666 |
| Режим KYC | `c.kyc_mode` / `p.ki.mode` | `required` | `−2` | 6/74 | `D09` (`crystalmoney` +4; `multixchange` ±4) | Подтверждено на 666/666 |
| Режим KYC | `c.kyc_mode` | `no_kyc` (`p.ki.no_kyc=true`) | `UNKNOWN` | 0/74 | — | Не наблюдалось в снимках |
| Возврат AML без KYC | `c.kyc_refund_aml_no_kyc` / `p.ki.refund_aml_no_kyc` | `true` (`1`) | `+4` | 15/74 | `D09` (`cryptoxchange` +4; `waybit` −4) | Подтверждено на 666/666 |
| Возврат AML без KYC | `c.kyc_refund_aml_no_kyc` | `false` (`0`) / `null` | `0` | 33 + 26 = 59/74 | `D09` (`uniochangecom` `null→false` 0; `ex-money` snap 0→8 `0→null` 0) | Подтверждено на 666/666 |
| Сценарий `A` | `p.sc.A` (`refund_info.scenarios.A.status`) | `firm` | `+1` | 25/74 | `D09` (`easyswap`, `yaobmen`, `bitcoinbox`) | Подтверждено на 666/666 |
| Сценарий `B` | `p.sc.B` | `firm` | `+2` | 22/74 | `D09` (`ex-money` +2, `24paybanks` −2, `monetkins` ±2) | Подтверждено на 666/666 |
| Сценарий `C` | `p.sc.C` | `firm` | `+3` | 23/74 | `D09` (`yaobmen`, `bitcoinbox`) | Подтверждено на 666/666 |
| Сценарий `D` | `p.sc.D` | `firm` | `UNKNOWN` | 0/74 (12 `discretion`, 62 `not_covered`) | — | Не наблюдалось в снимках |
| Сценарий `E` | `p.sc.E` | `firm` | `+4` | 38/74 | `D09` (`coins-black` −4, `waybit` −4, `bitcoinbox`) | Подтверждено на 666/666 |
| Сценарий `F` | `p.sc.F` | `firm` | `+3` | 28/74 | `D09` (`coins-black` −3, `uniochangecom` −3, `cryptoxchange`) | Подтверждено на 666/666 |
| Сценарии `A`–`F` | `p.sc.*` | `discretion` / `not_covered` | `0` | все прочие | `D09` | Подтверждено на 666/666 |
| Сценарии `A`–`F` | `p.sc.*` | `refusal` (`explicit_refusal=true`) | `UNKNOWN` | 0/74 | — | Не наблюдалось в снимках |
| Открытые споры | `c.open_disputes_count` / `p.open_disputes` | `0` / `1` / `2` | `0` / `−6` / `−10` | 68 / 6 / 0 (snap 0: `ff`=2) | `D09` (`alfabitorg`, `ff`, `onemoment`, `garantiya`, `tsunami` и др.) | Подтверждено на 666/666 и 38 записях `score_changes` |
| Открытые споры | `c.open_disputes_count` | `≥ 3` | `UNKNOWN` | 0/74 | — | Не наблюдалось (штраф нелинейный: −6, затем −4) |

**Верификация на 9 снимках и `score_changes`:**
- Снимок 8 (`20261227-165841-wrqttx`): **74/74** совпадений `calc_score == p.trust_score == c.trust_score`.
- Снимки 0–7 (с реконструкцией по `[CROSS_SNAPSHOT_DIFFS_80]`): единственное изменение балла — `ff` в снимке 0 (`open_disputes_count = 2` → `59`, в снимках 1–8 `open_disputes_count = 1` → `63`, `+4`). Итого **666/666** точных совпадений (`MAE = 0.0`, `RMSE = 0.0`).
- `[SCORE_CHANGES_71]`: 71 уникальная запись (67 во всех 9 снимках, 3 только в снимке 0 от `2026-11-27`, 1 в снимках 1–8 от `2026-12-26`); 13 стартовых записей (`old=null`, из них 2 с `cause`: `onemoment` −6, `yaobmen` +6) и **58 переходов** (`old!=null`) — все **58/58** точно объясняются суммой весов модели.

### 2.2. Уровни `trust_tier` и запасной расчёт (`null`/`0`)
- `85–100`: `Максимальный уровень доверия` (`0/74`, макс. балл `81` у `onlycrypto`).
- `70–84`: `high` → `Высокий уровень доверия` (`35/74`, `315/666`, диапазон `70–81`).
- `35–69`: `moderate` → `Умеренный уровень доверия` (`38/74`, `342/666`, диапазон `38–69`).
- `1–34`: `risk` → `Низкий уровень доверия` (`1/74`, `9/666` — `alfabitorg`, балл `32`).
- `0` / `null`: не наблюдались (`0/666`). По коду `D07`: шапка/CTA показывают `—` оранжевым `#ff652b`, каталог — `—` с классом `xc-row--unknown`, таблица направлений — `—` серым `rgba(0,0,0,0.5)`. По `D05` (анализ `D9JA2YpB.js`), в блоке «Обзор надёжности» при `null` считается запасной процент `Math.round(E.score / E.total * 100)` по доле `true` в `computed_signals`, а «Недостаточно данных» выводится только при значении `0`.

### 2.3. Поля с подтверждённым нулевым вкладом в `trust_score`
Подтверждены по 666 записям (включая межснимочные изменения без сдвига балла): `refund_info.fee_max_pct` (`null, 0, 1, 2, 5, 10, 12, 20, 30, 90%`; для `15%` см. `sapsanexcc`), `refund_info.aml_gated`, `refund_info.has_aml`, `refund_info.coverage_score`, все поля `refund_info.aml_check.*`, `kyc_required_always` (у `alfabitorg` и `crystalmoney` = `1`, но балл берётся от `kyc_mode=optional` → `+2`), `kyc_freeze_on_refusal`, `kyc_regulator_on_refusal`, `kyc_refund_standard_no_kyc` (`false` vs `null`), `license_status` (`licensed` у `alfabitorg`), счётчики отзывов (`total_reviews_count` и `total_reviews_last_30d` менялись у 46 обменников между снимком 0 и 8, `negative_reviews_*` менялись у `ff`), `delay_complaints_last_30d`, метрики скорости (`eta_p50/p90`, `avg_execution_minutes` менялись у `catchange`), `on_bestchange` (менялся `0→1` у `mchanger`), `on_trustpilot`, `office_address_present`, `available` (менялся у 5 обменников), `disputes_state`.

---

## 3. Q02 — Формирование 4 под-счётчиков и их соотношение с `trust_score`

| Под-счётчик | Точное правило формирования | Покрытие верификации | Наблюдаемый диапазон | Связь с `trust_score` |
|---|---|---|---|---|
| **Возвраты (`X из 6`)** | `p.ri.coverage_score` = число `firm` среди `p.sc.A..F` | **74/74** | `0/6` (12), `1/6` (16), `2/6` (21), `3/6` (11), `4/6` (10), `5/6` (4), `6/6` (0) | Частично коррелирует, но равновесный (+1 за каждый сценарий), а в `trust_score` веса неравны (`1/2/3/4/3`) |
| **KYC / AML (`Y из 6`)** | Число `== true` среди 6 сигналов: `s.aml.aml_outcome_freeze`, `s.aml.aml_outcome_manual_review`, `s.aml.aml_outcome_refund`, `s.aml.aml_outcome_unclear`, `s.kyc.kyc_not_required`, `s.kyc.kyc_outcome_described` | **74/74** | `2/6` (7), `3/6` (23), `4/6` (44), `5/6` и `6/6` (0 — структурно недостижимы) | **Инверсия знака:** негативный `freeze` (`−14` в балле) и `kyc_freeze_on_refusal` (`0` в балле) дают **+1**; `kyc_refund_aml_no_kyc` (`+4`) не входит вообще |
| **Отзывы (`Z из 4`)** | Число `== true` среди `s.reviews.min_reviews_100`, `s.reviews.no_negative_7d`, `s.reviews_disputes.no_disputes`, `s.reviews_disputes.no_negative_30d`, но при `p.disputes_state == "untracked"` сигнал `no_disputes` обнуляется (`eecrypto`, `samurai-exchange`) | **74/74** | `0/4` (3), `1/4` (10), `2/4` (2), `3/4` (16), `4/4` (43) | 3 из 4 сигналов имеют вес `0` в `trust_score`; бинарный `no_disputes` теряет разницу `−6` vs `−10` |
| **Качество сервиса (`W из 2`)** | Число `== true` среди `s.quality.no_delay_complaints` и `s.quality.no_support_silence` (`s.performance.execution_under_30min` НЕ входит!) | **74/74** | `0/2` (12), `1/2` (62), `2/2` (0 — `no_support_silence=unknown` у 74/74) | Оба сигнала имеют вес **`0`** в `trust_score` |

Точные зависимости вычисляемых сигналов (74/74): `s.aml.aml_outcome_refund == (c.aml_recover_path == "described")`, `s.kyc.kyc_outcome_described == (c.kyc_freeze_on_refusal == 1)`, `s.kyc.kyc_not_required == (c.kyc_mode != "required" and not c.kyc_required_always)`, `s.reviews.min_reviews_100 == (c.total_reviews_count >= 100)`. Остальные **11 из 23** `computed_signals` (`s.refund.*`, `s.legalization.*`, `s.licenses.*`, `s.performance.*`, `s.sources.*`) в под-счётчики не входят.

---

## 4. Q03 — Полная трассировка подписей, плашек, цветов и вердиктов по 3 UI-поверхностям

### 4.1. Поверхность (а): Страница обменника `/{slug}`
1. **Шапка (`ExchangerPageHeader`, `D9JA2YpB.js`):**
   - Балл `.exh__trust`: `trustScore ?? "—"`, 2 цвета: `>=70` → `#00b774` (`S2`, 35/74), `<70` → `#ff652b` (`S0`, 39/74, включая `alfabitorg` 32).
   - Чипы политики (`PolicySignalChips` в `4_nC0-fV.js` + `BFmkijY2.js:M()`): если нет данных KYC, возврата и `aml_check` → `Политики не найдены`; иначе всегда 2 чипа (74/74 совпадений с `dom.ch`):
     - `Возврат: {n} из 6` (`n = clamp(coverage_score ?? 0, 0, 6)`), стиль `neutral` (`S1`: `border rgba(0,0,0,0.04)`, `bg #f7f8fa`, `color rgba(0,0,0,0.5)`), индикатор `RefundCoverageIndicator` из 6 полос (`0 → #ff652b`, `>=4 → #00b774`, `1..3 → currentColor`).
     - `Проверка KYC и AML: ...` по `aml_check.code ?? "not_described"`: `no_refund` → `могут не вернуть` (`warn`, `S3` `#ff652b`, 12/74); `refund_no_docs` → `вернут без документов` (`good`, `S4` `#00b774`, 17/74); `refund_after_docs` → `вернут после документов` (`neutral`, `S1`, 22/74); `service_decides` → `решает сервис` (`neutral`, `S1`, 20/74); `not_described` → `порядок возврата не описан` (`neutral`, `S1`, 3/74). Суффикс `за {срок}` (`g(chip_term, true, "ru")`) добавляется только при `chip_term.firm === true` и `code ∈ {refund_no_docs, refund_after_docs}`.
   - Мета-чипы `.exh__meta-chips`: `Временно недоступен` (`available === false`), `Доступно в {1+cityExtra} городе/городах`, `{reviewsTotal} отзыв(а/ов)`, споры по `BFmkijY2.js:O()` (`Споры: не отслеживаются` / `Споры: нет данных` / `{n} спор(а/ов) · данные устарели` / `{n} спор(а/ов)` / `Нет споров`).
2. **Блок CTA (`ExchangerCtaCard`, `D9JA2YpB.js`):** чип `TrustScore {trustScore ?? "—"}` (те же 2 цвета, 74/74 совпадений с шапкой), заголовок `Готовы перейти к {name}?`, те же `PolicySignalChips`, мета-чипы **без** `Временно недоступен`, кнопка `Перейти к обмену` (`disabled` при недоступности).
3. **Обзор надёжности (`TrustScore` + `TrustGauge`, `D9JA2YpB.js`):** полукруг с 5-точечным градиентом (`#FF0000` 0%, `#FF612A` 22.6%, `#BCD700` 50%, `#0097FF` 75%, `#00D53F` 100%), число `Math.round(percent)`, вердикт `.verdict` (74/74 совпадений с `dom.vd`), `summary` и 4 якорные карточки под-счётчиков (`#trust-sig-{anchor}`).
4. **Таблица сигналов (`ExchangerTrustSignalsTable`, `D9JA2YpB.js`):** мета-строка `27 декабря 2026 Методика v1.1 Как считается` (74/74, дефолт `v1.1`), 4 колонки, цветная точка `.xts__dot--{tone}`, первые 2 группы открыты (`ds=2`), подстроки цитат открытых споров.
5. **График и журнал (`TrustScoreChart`, `TrustChangelog`):** 2-цветная раскраска точек (`>=70 #00b774 / #ff652b`).
6. **FAQ (`ExchangerFaq`, `LeybThXk.js`):** массив `listing.faq` с бэкенда; 73/74 соответствуют единому шаблону доверия, у `alfabitorg` вместо «низкий уровень» выведено **`уровень риска`**.

### 4.2. Поверхность (б): Карточка каталога `/exchangers` и «Похожие обменники» (`ExchangerCatalogCard`, `CwQWRun5.js`)
- **Чипы (`.xc-card__chips`, 74/74 совпадений с `cat.chips`):** `Временно недоступен` (`--unavailable`, 24/74), `{city}` / `{city} +{city_extra}`, `Есть лицензия` (`has_license`, 1/74 `alfabitorg`), споры из `BFmkijY2.js:B()` (`--warning` при `tracked && open_disputes > 0`, 6/74).
- **4 строки (`.xc-row`):**
  - `Trust Score`: класс `xc-row--{trust_tier ?? "unknown"}`, значение `trust_score ?? "—"` (41/41 заполненных `cat.rows` совпадают).
  - `Возврат`: префикс `{score} из 6 · ` при `score > 0`, 4 бэкенд-подписи (`Возврат описан` positive при `>=3`; `Возврат описан частично` neutral при `1..2`; `Возврат на усмотрение сервиса` neutral при `0` с `discretion`/`has_aml`; `Возврат не описан` neutral при `0` и всех `not_covered` — 74/74).
  - `KYC`: 5 бэкенд-подписей (`Возврат только после KYC` danger — 2; `KYC обязателен` warning — 8; `Заморозка средств при отказе от KYC` warning — 42; `KYC при крупных суммах` neutral — 2; `KYC по риску` neutral — 19; `Без обязательного KYC` positive — 1 `atm24pro`, отличие от `nimlabeu` неразделимо без `kyc_info.triggers`).
  - `Проверка AML`: строго по `aml_outcome` (`Могут заморозить средства` danger 5/5; `На усмотрение сервиса` neutral 69/69).
- **Сортировка каталога (снимок 8):** 50 доступных (`cat_pos 1..50`) + 24 недоступных (`cat_pos 51..74`), внутри групп строго по убыванию `trust_score`.

### 4.3. Поверхность (в): Таблица направлений (`ExchangeTable`, `DirectionExchangerCard`, `DirectionExchangerConditions`, `TrustScoreTabs` в `4_nC0-fV.js` и `BFmkijY2.js`)
- **Фильтр `TrustScoreTabs`:** сегменты `0` (`Все`), `35+`, `70+`, `85+` (динамически скрываются, если нет обменников выше порога).
- **Верхние плашки направления:** по `is_best_choice` (`Макс. доверие`, фон `rgba(0,183,116,0.1)`) и `is_best_price` (`Лучший курс`), с принудительной сортировкой `both (0) → best_choice (1) → best_price (2) → остальные (3)`.
- **Балл TrustScore:** 3 цвета + серый (`>=70 #00b774`, `35..69 #ff652b`, `<35 #f01d2b`, `null rgba(0,0,0,0.5)`).
- **Чипы политики:** та же функция `BFmkijY2.js:M()`.
- **Отклонение курса:** по `price_score < 1` при отклонении `>= 0.01%`.
- **Панель `DirectionExchangerConditions` (`BFmkijY2.js:A()/E()`):**
  - Блок возврата: `Обещан` (сценарии `firm` в порядке `A,B,C,D,F,E`), `Решает сервис` (`discretion`, если есть), `Удержание` (`aml_refund_fee_pct`, `aml_refund_fee_cap`, `refund_fee_max_pct`/`fee_max_pct`, без цветовой подсветки).
  - Блок проверки KYC/AML: `Когда остановят` (`aml_stop_pct`, `aml_stop_high_risk_pct` + `riskNote`), `Когда попросят` (`kyc_info.triggers`), `Что попросят` (`kyc_info.documents_requested`), `Срок проверки` (`kyc_info.max_days`), `С документами` (`aml_with_docs` + term), `Без документов` (`aml_no_docs` + term), `Не вернут` (`aml_no_refund`: `deadline`/`refusal`/`check_result`/`other`), цитаты `evidence` со ссылками `policyUrls` и подвал с датой **`единые правила от 12.11.2026`**.

---

## 5. Q04 — Ревизия Conflict Log (`docs/knowledge`) и новые расхождения

### 5.1. Итоги проверки 9 конфликтов из `D05`
1. **#1 (Версии `v1.4` vs `v1.3` vs `v1.1`):** ПОДТВЕРЖДЕНО на 9 снимках (71/71 `score_changes` = `v1.3`, 74/74 `.xts__meta` = `v1.1`, `/methodology` = `v1.4`), плюс найдена 4-я дата `12.11.2026` в `xbzeENFZ.js`.
2. **#2 (Веса `v1.3` vs `/methodology` `v1.4`):** ПОДТВЕРЖДЕНО на 666/666 записях и 58/58 переходах.
3. **#3 (Определение TrustScore и ранжирование на `/rating`, `/partners`, `/about`):** ЧАСТИЧНО ПОДТВЕРЖДЕНО (нулевой вес скорости/завершаемости доказан на 666 записях; каталог в снимке 8 — 50+24 вместо 49+25; тексты самих страниц `/rating`, `/partners`, `/about` не входят в `D06`–`D09`).
4. **#4 (Счётчики в блоге vs карточки):** ПОДТВЕРЖДЕНО на 74/74 карточках (`6/6/4/2`; текст статьи блога — по `D05`).
5. **#5 (Споры `/faq` vs BestChange):** ПОДТВЕРЖДЕНО на 666/666 записях (`unresolved/resolved_issues_count=0`, 38/38 споровых `score_changes` — BestChange).
6. **#6 (Отзывы в FAQ vs расчёт балла):** ПОДТВЕРЖДЕНО на 74/74 карточках и 666 записях.
7. **#7 (Плашки `/methodology` vs фактические чипы):** ПОДТВЕРЖДЕНО по коду и 74/74 SSR HTML (в `xbzeENFZ.js` найдены неиспользуемые legacy-ключи).
8. **#8 (`aml_check.code` vs `aml_outcome`/`aml_recover_path`):** ПОДТВЕРЖДЕНО на 74/74 (5 `freeze`: 2 `service_decides`, 2 `not_described`, 1 `refund_after_docs`; 69 `manual_review`: 17 `refund_no_docs`, 21 `refund_after_docs`, 18 `service_decides`, 12 `no_refund`, 1 `not_described`).
9. **#9 («KYC обязателен» vs `kyc_mode=optional`):** ПОДТВЕРЖДЕНО (`alfabitorg`, `crystalmoney`), плюс найден зеркальный случай `xchaingerapp` (`kyc_mode=required`, `required_always=0`).

### 5.2. Новые расхождения и пробелы, выявленные независимо
- **Инверсия знака в `KYC / AML` (`Y из 6`)** и структурный потолок `4/6` (невозможность `5/6` и `6/6`).
- **Потолок `1/2` в «Качестве сервиса»** (`no_support_silence=unknown` у 74/74).
- **Подмена семантики `s.aml.aml_outcome_refund`** (68/74 `true` при `manual_review`, включая 12 `no_refund`).
- **Два разных числа отзывов у 71/74 обменников** (`reviewsTotal` в шапке vs `c.total_reviews_count`), из-за чего 9 обменников с 575–16 404 отзывами проваливают `min_reviews_100`.
- **Маскирование `no_disputes=true` при `untracked`** в под-счётчике «Отзывы» (`eecrypto`, `samurai-exchange`).
- **Флаг `p.ac.review_reasons=["refund_scenario_e_mismatch"]` у 19/74 обменников.**
- **Разные цветовые палитры балла на 3 поверхностях**, оранжевый `no_refund`, `уровень риска` vs `Низкий уровень доверия` в FAQ `alfabitorg`, отсутствие красной зоны комиссии `>=20%` и зелёной плашки «Без удержания», несовпадение нейтральных стилей чипа в `PolicySignalChips` и `BFmkijY2.js:G()`.
- **Пробелы данных:** `route_signals` пуст (0/666), 0 внутренних споров, 100% null по `support_silence`/`user_satisfaction_rate`/`legal_address`, скорость заполнена только у 3/74 (4.1%).

---

## 6. Рекомендации по устранению расхождений
1. Синхронизировать отображаемую версию методики (`v1.1` → актуальная, убрать хардкод `12.11.2026` и привести `/methodology` в соответствие с фактической формулой `v1.3` либо внедрить `v1.4`).
2. Исправить агрегацию под-счётчика `KYC / AML` (исключить `aml_outcome_freeze` и взаимоисключающие флаги из положительной суммы; пересчитать знаменатель).
3. Выровнять `s.aml.aml_outcome_refund` и фильтр «Вернут деньги при AML-блоке» с реальным `aml_outcome`/`aml_check.code`, а также разобрать 19 обменников с `refund_scenario_e_mismatch` и расхождения `kyc_mode` vs `kyc_required_always` (`alfabitorg`, `crystalmoney`, `xchaingerapp`).
4. Унифицировать трёхцветную палитру TrustScore (включая красный `#f01d2b` для `<35` в шапке, CTA и на графике) и формулировку `risk` между `.verdict` и FAQ.
5. Убрать упоминание влияния отзывов из шаблона FAQ либо отразить в формуле, а также синхронизировать источник числа отзывов между шапкой и `canonical_signals.total_reviews_count`.

## Независимый запуск analysis.py

{
  "snapshots_records": 666,
  "formula_matches_666": 666,
  "tier_matches_666": 666,
  "diff_rows_total": 55,
  "diff_rows_without_score_change": 54,
  "diff_consistency_errors": 0,
  "tier_counts_666": {
    "moderate": 342,
    "high": 315,
    "risk": 9
  },
  "score_changes": {
    "total": 71,
    "transitions": 58,
    "transition_matches": 58,
    "with_cause": 60,
    "unknown_clauses": 0,
    "versions": {
      "v1.3": 71
    },
    "snaps_presence": {
      "all_9": 67,
      "0": 3,
      "1,2,3,4,5,6,7,8": 1
    }
  },
  "sub_counters_74": {
    "refunds": 74,
    "kyc_aml": 74,
    "reviews": 74,
    "service": 74,
    "all_4": 74
  },
  "sub_counter_distributions": {
    "refunds": {
      "3/6": 11,
      "1/6": 16,
      "0/6": 12,
      "2/6": 21,
      "4/6": 10,
      "5/6": 4
    },
    "kyc_aml": {
      "3/6": 26,
      "4/6": 42,
      "2/6": 6
    },
    "reviews": {
      "4/4": 45,
      "2/4": 2,
      "1/4": 9,
      "3/4": 15,
      "0/4": 3
    },
    "service": {
      "1/2": 62,
      "0/2": 12
    }
  },
  "signal_derivations_74": {
    "aml_outcome_refund_eq_described": 74,
    "kyc_outcome_described_eq_freeze": 74,
    "kyc_not_required_rule": 74,
    "min_reviews_100_rule": 74
  },
  "ssr_card_matches_74": {
    "ht": 74,
    "hs": 74,
    "vd": 74,
    "ch": 74,
    "ct_same_as_hdr": 74,
    "cat_aml_label": 74
  },
  "catalog_verification": {
    "cat_chips_matches": 74,
    "cat_rows_nonempty": 41,
    "cat_rows_matches": 41,
    "available_count": 50,
    "unavailable_count": 24,
    "sort_by_available_then_score_ok": true
  },
  "discrepancies": {
    "aml_code_by_outcome": {
      "freeze": {
        "service_decides": 2,
        "not_described": 2,
        "refund_after_docs": 1
      },
      "manual_review": {
        "service_decides": 18,
        "refund_after_docs": 21,
        "no_refund": 12,
        "refund_no_docs": 17,
        "not_described": 1
      }
    },
    "review_reasons_scenario_e_mismatch_count": 19,
    "kyc_always_vs_optional": [
      "alfabitorg",
      "crystalmoney"
    ],
    "kyc_required_vs_not_always": [
      "xchaingerapp"
    ],
    "header_vs_canonical_reviews_mismatch": 71,
    "header_ge100_but_fail_min100": [
      {
        "slug": "bitcoinobmennik",
        "hdr": 575,
        "canonical": 99
      },
      {
        "slug": "changeproject",
        "hdr": 7982,
        "canonical": 84
      },
      {
        "slug": "cripthub",
        "hdr": 16404,
        "canonical": 95
      },
      {
        "slug": "crystalmoney",
        "hdr": 740,
        "canonical": 97
      },
      {
        "slug": "echange",
        "hdr": 1502,
        "canonical": 77
      },
      {
        "slug": "exway",
        "hdr": 2932,
        "canonical": 62
      },
      {
        "slug": "multikassa",
        "hdr": 1056,
        "canonical": 73
      },
      {
        "slug": "onlycrypto",
        "hdr": 1280,
        "canonical": 70
      },
      {
        "slug": "ru-bas",
        "hdr": 2513,
        "canonical": 44
      }
    ]
  }
}
