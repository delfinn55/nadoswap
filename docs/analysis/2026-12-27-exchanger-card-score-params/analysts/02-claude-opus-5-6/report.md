## Summary

### Q01. Какие параметры и по какой точной формуле/весам формируют основной балл trust_score (0–100), уровень доверия trust_tier и запасной расчёт при отсутствии числового балла (null/0), а какие присутствующие в данных поля имеют нулевой или неразделимый вклад? Необходимо независимо проверить формулу на всех 9 полных снимках (666 записей карточек) и на всех 71 уникальных записях score_changes.

trust_score = 50 + исход AML (manual_review +4, freeze −14) + выход из AML (described +8) + режим KYC (optional/depends_on_amount +2, required −2) + возврат по AML без KYC (true +4) + твёрдые сценарии (A+1, B+2, C+3, E+4, F+3) + споры (1: −6, 2: −10). Ручная сверка дала 74/74 на последнем снимке и 666/666 с учётом приведённых различий между снимками; все 58 записей score_changes с двумя числами сходятся. Уровень: high от 70, moderate 35–69, risk ниже 35. Запасной расчёт (доля true-сигналов при null) известен только из базы знаний. Отзывы, лицензия, офис, скорость и комиссия дают 0, а вклад постоянных полей неотделим от базы 50.

### Q02. От каких именно параметров и по каким правилам формируются 4 тематических под-счётчика на карточке обменника (Возвраты, KYC / AML, Отзывы, Качество сервиса) и как они соотносятся с основным баллом trust_score?

Возвраты = число сценариев A–F со статусом firm (из 6). KYC / AML = число true среди 4 AML- и 2 KYC-сигналов (из 6). Отзывы = число true среди min_reviews_100, no_negative_7d, no_negative_30d и no_disputes (из 4), причём no_disputes не засчитывается при disputes_state=untracked. Качество сервиса = no_delay_complaints + no_support_silence (из 2). Правила совпали с SSR на 74/74 карточках, но trust_score не является суммой счётчиков: при одинаковых 2/6, 3/6, 4/4, 1/2 балл бывает от 43 до 75.

### Q03. Какие параметры, условия и правила (по коду /_nuxt/*.js, словарю RU i18n и отрендеренному SSR HTML) формируют все текстовые подписи, плашки/чипы, цвета/стили и вердикты на: (а) странице обменника /{slug} (шапка, блок CTA, Обзор надёжности/шкала, статус- и мета-чипы, таблица сигналов, FAQ), (б) карточке в каталоге /exchangers и блоке похожих обменников, (в) строке/карточке обменника в таблице направлений (ExchangeTable / DirectionExchangerConditions)?

Страница обменника: двухцветный балл (зелёный от 70, иначе оранжевый), нейтральный чип «Возврат: N из 6», чип «Проверка KYC и AML» по aml_check.code и мета-чипы доступности, городов, отзывов и споров. Каталог и похожие обменники: строки Trust Score, Возврат, KYC, Проверка AML с готовыми label/tone из JSON. Таблица направлений: трёхцветный балл, плашки «Макс. доверие» и «Лучший курс» по серверным флагам и раскрываемые условия возврата и проверки. Содержимое строк таблицы сигналов, текст summary и классы бейджей счётчиков по материалам не устанавливаются.

### Q04. Какие расхождения, противоречия и пробелы существуют между документацией (/methodology и docs/knowledge), клиентским кодом /_nuxt/*.js, фактически отрендеренным SSR HTML карточек и реальным расчётом trust_score на массиве из 9 полных снимков (включая независимую ревизию утверждений и списка конфликтов из docs/knowledge)?

Числовая модель базы знаний и её основные конфликты подтверждаются. Новые расхождения: у 19/74 обменников сценарий E, дающий +4, противоречит aml_check, по которому строится чип; сигнал freeze увеличивает счётчик KYC / AML; порог 100 отзывов считается не по тому числу, что показано в шапке; у двух карточек «0 из 6» в шапке соответствует «Возврат не описан» в данных каталога. Одновременно фигурируют три версии методики: v1.4 на сайте, v1.3 в истории балла, v1.1 на карточке. Тексты /methodology, /faq, /rating, /partners, /about и блога проверить нельзя: в материалах есть только их пересказ.

# Разбор

## Метод и статус проверки
- Расчёты выполнены вручную по D09. `analysis.py` приложен, но мной **не запускался**; его вывод здесь не приводится.
- Снимок 8 (последний) дан целиком, снимки 0–7 восстановлены через секцию различий.
- Серверного кода нет, поэтому формула является реконструкцией по данным, а не цитатой исходника.

## Q01. Балл
| Компонент | Поле | Вклад |
|---|---|---|
| База | — | 50 |
| Исход AML | aml_outcome | manual_review +4; freeze −14; не описан 0 |
| Выход из AML | aml_recover_path | described +8; unclear 0; denied 0 (один случай) |
| KYC | kyc_mode | optional и depends_on_amount +2; required −2; не описан 0 |
| Возврат по AML без KYC | kyc_refund_aml_no_kyc | true +4; false и null 0 |
| Сценарии firm | A, B, C, E, F | +1, +2, +3, +4, +3 |
| Споры | open_disputes_count | 0: 0; 1: −6; 2: −10 |

**Независимость проверки.** Относительные веса получаются из разностей между карточками, без текстов `score_changes` (C03). Тексты истории дают второе подтверждение. Абсолютный ноль для «не описан» держится только на cryptoxchange.

**Не наблюдалось:** D=firm, refusal, aml_outcome=refund, no_kyc=true, три и более спора, балл null или 0, балл от 85.

**Потолок.** Наблюдавшиеся веса дают не более 81, и onlycrypto уже на этом уровне.

**Неразделимое.** У sapsanexcc одновременно denied и комиссия 15%. Комиссии 20, 30 и 90% у других обменников дают 0, поэтому denied=0 вероятно, но строго не доказано.

## Q02. Счётчики
| Счётчик | Правило | Совпадение с SSR |
|---|---|---|
| Возвраты /6 | число firm = coverage_score | 74/74 |
| KYC / AML /6 | true среди 4 AML- и 2 KYC-сигналов | 74/74 |
| Отзывы /4 | true среди 4 сигналов; no_disputes исключается при untracked | 74/74 (без поправки 72/74) |
| Качество сервиса /2 | no_delay_complaints + no_support_silence | 74/74 |

Сигналы восстанавливаются из полей:
- `kyc_outcome_described` = kyc_freeze_on_refusal; передача регулятору не учитывается.
- `kyc_not_required` = режим не required и required_always=false.
- `aml_outcome_refund` = recover_path described.
- `min_reviews_100` = total_reviews_count от 100.
- `execution_under_30min` согласуется с eta_p50, а не со средним: у catchange среднее 37.52, p50 28.10, сигнал true. На счётчики и балл он не влияет.

Счётчик KYC / AML считает истинные утверждения, а не благоприятные: заморозка (−14 к баллу) добавляет в него единицу так же, как решение сервиса (+4 к баллу).

## Q03. Подписи
### (а) Страница обменника
- **Балл в шапке и CTA:** `#00b774` от 70, иначе `#ff652b`; при null прочерк.
- **Чип возврата:** нейтральный, `#f7f8fa`, текст `rgba(0,0,0,0.5)`. Индикатор внутри: 0 — `#ff652b`, от 4 — `#00b774`.
- **Чип AML:** no_refund — `#ff652b`; refund_no_docs — `#00b774`; остальные нейтральные.
- **Код aml_check** восстанавливается так: есть aml_no_refund → no_refund; иначе aml_no_docs=refund → refund_no_docs; иначе aml_with_docs=refund → refund_after_docs; иначе service_decides; иначе not_described (74/74).
- **Срок в чипе:** берётся из соответствующего term и только при firm=true.
- **Споры:** untracked → «Споры: не отслеживаются»; иначе число споров или «Нет споров».
- **FAQ:** тексты приходят готовыми с сервера.

### (б) Каталог и похожие
- Класс строки балла: `xc-row--{trust_tier}`; классы значений: `xc-row__value--{tone}`.
- Лицензия показывается только здесь (alfabitorg), в шапке её нет.
- В каталоге AML у 69 обменников — «На усмотрение сервиса», тогда как в шапке у 51 из них другой исход.

### (в) Направления
- Цвет балла: серый без числа, `#00b774` от 70, `#ff652b` от 35, `#f01d2b` ниже.
- Порядок ролей: both, best_choice, best_price, остальные.
- Вкладки 35+, 70+ и 85+ скрываются, если подходящих обменников нет.
- «Возврат»: строки «Обещан», «Решает сервис», «Удержание».
- «Проверка»: порог, триггеры, документы, срок, исход с документами и без, случаи отказа.

## Q04. Ревизия конфликтов базы знаний
| № | Итог |
|---|---|
| 1. Версии | Подтверждён |
| 2. Методика и веса | Веса подтверждены; текст методики известен только из D05 |
| 3. Ранжирование | Порядок каталога подтверждён, но доступных теперь 50, недоступных 24; тексты других страниц не проверяемы |
| 4. Счётчики в блоге | Счётчики карточек подтверждены, блог не проверяем |
| 5. Источник споров | BestChange и нулевые issues подтверждены, /faq не проверяем |
| 6. Отзывы в FAQ | Подтверждён: отзывы названы в FAQ, но в балл не входят |
| 7. Плашки | Подтверждён кодом, словарём и SSR; старые ключи остались в словаре |
| 8. AML-плашка и балл | Числа 2/2/1 и 38/18/12/1 подтверждены; цитата FAQ sapsanexcc не проверяема |
| 9. KYC обязателен | Подтверждён и дополнен обратным случаем xchaingerapp |

**Новые расхождения:** C09 (заморозка повышает счётчик), C22 (19 несовпадений сценария E), C23, C25, C26. Кроме того, aria-label шкалы читает балл как процент, хотя методика, по D05, предостерегает от вероятностной трактовки.

## Рекомендации
1. Разобрать 19 карточек с `refund_scenario_e_mismatch`: от решения зависит ±4 балла.
2. Не засчитывать заморозку как положительный пункт KYC / AML или переименовать счётчик.
3. Передавать в таблицу сигналов фактическую версию методики.
4. Использовать один источник числа отзывов либо подписать оба.
5. Различать «0 из 6» и «не описан» в шапке.
6. Для закрытия пробелов выгрузить функцию li(), текст /methodology, SSR одного направления, CSS каталога и kyc_info.triggers.

## Воспроизводимость
Скрипт читает документы из stdin, восстанавливает 9 снимков, проверяет формулу по полям p.* и c.*, отдельно решает систему для весов, сверяет историю, счётчики, чипы, вердикты и подписи каталога. Несовпадения печатаются поимённо.

## Независимый запуск analysis.py

parsed: {"diff_rows": 55, "exchangers": 74, "score_changes": 71, "vocab": 154, "width_errors": []}
diffs: {"field_changes": 102, "inconsistent_with_latest": []}
formula_p: {"match": 666, "mismatches": [], "total": 666}
formula_c: {"match": 666, "mismatches": [], "total": 666}
weights_from_snapshots_only: {"distinct_rows": 48, "rank": 14, "solution": {"A": "1", "B": "2", "C": "3", "E": "4", "F": "3", "aml_no_kyc": "4", "denied": "-8", "depends": "0", "disp1": "-6", "disp2": "-10", "freeze": "-18", "ref_64": "64", "required": "-4", "unclear": "-8"}, "unknowns": 14}
score_changes: {"mismatches": [], "numeric_pairs": 58, "numeric_pairs_match": 58, "old_null": 13, "segments": 68, "segments_match_weights": 68, "total": 71, "versions": ["v1.3"], "without_cause": 11}
score_change_chains_latest: {"chain_breaks": [], "last_new_equals_current": 31, "slugs": 31}
constant_fields_inseparable_from_base: {"c.legal_address": "", "c.refund_summary_present": "1", "c.resolved_issues_count": "0", "c.support_silence_complaints_last_30d": "", "c.unresolved_issues_count": "0", "c.user_satisfaction_rate": "", "p.ki.no_kyc": "0", "p.ri.explicit_refusal": "0", "s.aml.aml_outcome_unclear": "0", "s.legalization.has_legal_address": "unknown", "s.quality.no_support_silence": "unknown", "s.sources.no_recent_exclusions": "unknown"}
varying_fields_outside_formula_distinct_values: {"c.avg_execution_minutes": 5, "c.delay_complaints_last_30d": 3, "c.eta_p50_minutes": 5, "c.eta_p90_minutes": 5, "c.kyc_freeze_on_refusal": 2, "c.kyc_refund_standard_no_kyc": 2, "c.kyc_regulator_on_refusal": 2, "c.kyc_required_always": 2, "c.license_status": 2, "c.negative_reviews_last_14d": 5, "c.negative_reviews_last_30d": 6, "c.negative_reviews_last_7d": 4, "c.office_address_present": 2, "c.on_bestchange": 2, "c.on_trustpilot": 2, "c.refund_coverage_score": 6, "c.refund_has_aml": 2, "c.total_reviews_count": 112, "c.total_reviews_last_30d": 79, "p.ac.aml_no_docs": 4, "p.ac.aml_no_docs_term": 12, "p.ac.aml_no_refund": 5, "p.ac.aml_refund_fee_cap": 3, "p.ac.aml_refund_fee_pct": 6, "p.ac.aml_stop_high_risk_pct": 8, "p.ac.aml_stop_pct": 18, "p.ac.aml_with_docs": 3, "p.ac.aml_with_docs_term": 19, "p.ac.chip_term": 12, "p.ac.code": 5, "p.ac.refund_fee_max_pct": 10, "p.ac.review_reasons": 2, "p.aml.label": 2, "p.aml.tone": 2, "p.available": 2, "p.disputes_state": 2, "p.has_license": 2, "p.id": 74, "p.ki.freeze_on_refusal": 2, "p.ki.refund_standard_no_kyc": 2, "p.ki.regulator_on_refusal": 2, "p.ki.required_always": 2, "p.kyc.label": 6, "p.kyc.tone": 4, "p.no_disputes": 2, "p.refund.label": 4, "p.refund.score": 6, "p.refund.tone": 2, "p.ri.aml_gated": 2, "p.ri.coverage_score": 6, "p.ri.fee_max_pct": 11, "p.ri.has_aml": 2, "s.aml.aml_outcome_freeze": 2, "s.aml.aml_outcome_manual_review": 2, "s.aml.aml_outcome_refund": 2, "s.kyc.kyc_not_required": 2, "s.kyc.kyc_outcome_described": 2, "s.legalization.has_office": 2, "s.licenses.has_license": 2, "s.performance.execution_under_30min": 3, "s.quality.no_delay_complaints": 3, "s.refund.refund_good_coverage": 2, "s.refund.refund_has_aml": 2, "s.refund.refund_medium_coverage": 2, "s.refund.refund_none": 2, "s.reviews.min_reviews_100": 2, "s.reviews.no_negative_7d": 3, "s.reviews_disputes.no_disputes": 2, "s.reviews_disputes.no_negative_30d": 3, "s.sources.on_bestchange": 2, "s.sources.on_trustpilot": 2}
ui_checks_match_total: {"aml_check_code_rule": [74, 74], "catalog_chips_except_city": [74, 74], "catalog_row_refund": [19, 19], "catalog_row_trust": [41, 41], "chip_term_rule": [74, 74], "city_count_header_vs_catalog": [74, 74], "cnt_kyc_aml": [74, 74], "cnt_refund": [74, 74], "cnt_reviews_plain_sum": [72, 74], "cnt_reviews_untracked_rule": [74, 74], "cnt_service": [74, 74], "coverage_is_firm_count": [74, 74], "dom_cta_same_as_header": [74, 74], "dom_header_color": [74, 74], "dom_header_score": [74, 74], "dom_meta_disputes": [74, 74], "dom_meta_unavailable": [74, 74], "dom_policy_chips": [74, 74], "dom_verdict": [74, 74], "label_aml": [74, 74], "label_kyc": [73, 74], "label_refund": [74, 74], "review_reason_equals_E_conflict": [74, 74], "sig_aml_outcome_refund": [74, 74], "sig_kyc_not_required": [74, 74], "sig_kyc_outcome_described": [74, 74], "sig_min_reviews_100": [74, 74], "trust_tier": [74, 74]}
ui_mismatches: {"cnt_reviews_plain_sum": [["eecrypto", "0/4", "1/4"], ["samurai-exchange", "0/4", "1/4"]], "label_kyc": [["atm24pro", ["Без обязательного KYC", "positive"], ["KYC по риску", "neutral"]]]}
dist p.trust_tier: {"high": 35, "moderate": 38, "risk": 1}
dist p.ri.aml_outcome: {"freeze": 5, "manual_review": 69}
dist p.ri.aml_recover_path: {"denied": 1, "described": 68, "unclear": 5}
dist p.ki.mode: {"depends_on_amount": 5, "optional": 63, "required": 6}
dist p.ki.refund_aml_no_kyc: {"0": 31, "1": 14, "null": 29}
dist p.ac.code: {"no_refund": 12, "not_described": 3, "refund_after_docs": 22, "refund_no_docs": 17, "service_decides": 20}
dist p.available: {"0": 24, "1": 50}
dist p.open_disputes: {"0": 68, "1": 6}
dist p.disputes_state: {"fresh": 72, "untracked": 2}
dist p.sc.D: {"discretion": 12, "not_covered": 62}
dist p.ri.fee_max_pct: {"0": 2, "1": 2, "10": 12, "12": 1, "15": 1, "2": 1, "20": 1, "30": 1, "5": 42, "90": 1, "null": 10}
E_vs_aml_check_conflicts: {"count": 19, "items": [["1mile", "discretion", "refund_after_docs"], ["bitok777", "discretion", "refund_after_docs"], ["btcchange24com", "discretion", "no_refund"], ["coins-black", "discretion", "refund_after_docs"], ["cryptoxchange", "discretion", "refund_no_docs"], ["cyber-money", "firm", "service_decides"], ["exway", "discretion", "refund_after_docs"], ["garantiya", "firm", "service_decides"], ["lemonchik", "firm", "service_decides"], ["nadex", "discretion", "refund_after_docs"], ["payex24", "firm", "service_decides"], ["poteme", "discretion", "no_refund"], ["samurai-exchange", "firm", "service_decides"], ["sapsanexcc", "discretion", "refund_after_docs"], ["tochkaobmena", "discretion", "refund_after_docs"], ["uniochangecom", "firm", "service_decides"], ["vsemobmen", "discretion", "refund_after_docs"], ["waybit", "discretion", "refund_after_docs"], ["yaobmen", "discretion", "no_refund"]]}
chip_no_docs_without_bonus: ["catchange", "crystalmoney", "metka", "onemoment"]
bonus_without_chip_no_docs: ["cyber-money"]
chip_no_refund_but_E_firm: ["baksmany", "blablamoney", "easyswap", "mchanger", "monetkins", "the-grail", "tsunami", "xchangiccom"]
kyc_label_vs_mode: [["alfabitorg", "optional", "1"], ["crystalmoney", "optional", "1"], ["xchaingerapp", "required", "0"]]
reviews_shown_equal_signal_field: ["eecrypto", "lemoonpl", "samurai-exchange"]
reviews_shown_ge_100_but_signal_false: [["bitcoinobmennik", 575, 99], ["changeproject", 7982, 84], ["cripthub", 16404, 95], ["crystalmoney", 740, 97], ["echange", 1502, 77], ["exway", 2932, 62], ["multikassa", 1056, 73], ["onlycrypto", 1280, 70], ["ru-bas", 2513, 44]]
zero_firm_but_not_described: ["lemoonpl", "xchaingerapp"]
same_counters_score_range: {"0/6,2/6,1/4,0/2": [32, 60, 4], "1/6,3/6,4/4,1/2": [64, 72, 5], "1/6,4/6,4/4,1/2": [65, 68, 8], "2/6,3/6,4/4,1/2": [43, 75, 6], "2/6,4/6,3/4,1/2": [71, 73, 2], "2/6,4/6,4/4,1/2": [69, 75, 10], "3/6,3/6,4/4,1/2": [68, 78, 3], "3/6,4/6,0/4,0/2": [65, 72, 2], "3/6,4/6,4/4,1/2": [70, 72, 3], "4/6,3/6,3/4,1/2": [73, 78, 4], "4/6,4/6,4/4,1/2": [73, 79, 5]}
catalog_order_available_then_score: true
fallback_hypothetical_true_over_all_signals: {"max": 61, "min": 22, "note": "denominator is an assumption, no null scores in data", "sample": [["111obmen", 68, 52], ["1mile", 72, 48], ["24paybanks", 64, 52], ["alfabitorg", 32, 35], ["atm24pro", 38, 43]], "signals": 23}
code_markers: {"default_version_v1_1": true, "direction_three_colors": true, "fallback_text_present": false, "two_color_header": true}
