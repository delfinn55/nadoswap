@extends('layouts.app')

@section('title', 'TrustScore и возврат после AML · NadoSwap')

@php
    $snapshotId = '20261227-195938-k2dovj';
    $snapshotUrl = isset($navUrls['snapshots'])
        ? $navUrls['snapshots'].$snapshotId.'/'
        : route('snapshots.index', ['snapshot' => $snapshotId]);
    $fixture = 'tests/Fixtures/aml-20261227.json';
    $cards = collect(json_decode(file_get_contents(base_path($fixture)), true, flags: JSON_THROW_ON_ERROR))->keyBy('slug');
    $reviews = require resource_path('data/aml-reviews.php');
    $promises = $cards->where('code', 'refund_no_docs');
    $missing = $promises->reject(fn ($card) => $card['kyc_refund_aml_no_kyc'] === true);
    $cyber = $cards['cyber-money'];
    $cyberEstimate = \App\Nadoswap\AmlRefund::ServiceDecides->applyTo($cyber);
    $sources = ['app/Nadoswap/AmlRefund.php', 'resources/data/aml-reviews.php', 'tests/Unit/AmlRefundTest.php', 'tests/Fixtures/AmlRefundBefore.inc', $fixture];
@endphp

@push('styles')
<style>
    :root{--ink:#152f2c;--green:#006c55;--rust:#a43e25;--line:var(--border);--sage:#e7eddf;--muted:#516662;--heading:var(--ink);--accent:var(--green);--accent-hover:#034339}
    body{color:var(--ink)}
    .container{max-width:1220px}
    .container{padding-bottom:68px}
    .hero{display:grid;grid-template-columns:1.8fr 1fr;gap:6%;align-items:center;padding:34px 0 44px}
    .eyebrow,.kicker,th{font-size:12px;font-weight:700;letter-spacing:.09em;text-transform:uppercase}
    .eyebrow{color:var(--green);display:flex;gap:12px;align-items:center;flex-wrap:wrap}
    .eyebrow:before{content:'';width:30px;height:2px;background:currentColor}
    h1,h2,h3,p,blockquote,figure{margin:0}
    h1{font-size:clamp(40px,4.5vw,67px);letter-spacing:-.047em;line-height:1.04;font-weight:500;margin:18px 0 20px;text-wrap:balance}
    .lead{font-size:18px;max-width:64ch;color:#415852}
    .chart{background:var(--ink);color:white;border-radius:20px;padding:28px 30px;box-shadow:0 12px 30px #153c2d0b}
    .chart .kicker{color:#b9d8cf}
    .count{font:52px/1.15 var(--font-serif);margin:12px 0 4px;letter-spacing:-.04em}
    .count strong{color:#ffb090;font-weight:500}
    .bars{display:flex;gap:4px;margin:21px 0 16px;height:40px}
    .bars i{flex:1;border-radius:3px;background:#8dd4bc}
    .bars i.bad{background:repeating-linear-gradient(135deg,#ffac88 0 5px,#f39670 5px 7px)}
    .legend{display:flex;justify-content:space-between;gap:8px;font-size:14px;color:#aeefda}
    .legend b{color:#ffb090}
    .section-head{display:flex;align-items:baseline;justify-content:space-between;gap:12px;margin-bottom:16px;flex-wrap:wrap}
    h2{font-size:clamp(27px,3vw,36px);font-weight:500;letter-spacing:-.035em}
    .section-head a,a{font-weight:550;text-underline-offset:3px;text-decoration-thickness:1px}
    .section-head a,.note,small{font-size:14px}
    .note,small{display:block;color:var(--muted)}
    .note{margin-top:12px}
    .switch{display:inline-flex;gap:3px;background:var(--accent-soft);border-radius:10px;padding:4px}
    .switch button{color:#415852;border:0;background:none;cursor:pointer;border-radius:7px;font:600 14px var(--font-sans);padding:9px 14px}
    .switch button[aria-pressed="true"]{background:var(--surface);color:var(--ink);box-shadow:0 1px 4px #152f2c20}
    .table-wrap:not(.corrected) .after,.table-wrap.corrected .before{display:none}
    .corrected .badge{background:var(--sage);color:var(--green)}
    .criterion{max-width:82ch;margin:0 0 22px;color:#36524b}
    .criterion strong{color:var(--ink)}
    .code-links{display:flex;flex-wrap:wrap;gap:10px;margin:18px 0}
    .code-links a{padding:9px 14px;border:1px solid var(--border-strong);border-radius:9px;background:var(--surface);text-decoration:none}
    .code-links a:hover{background:var(--sage)}
    .code-links a:first-child{background:var(--green);color:white;border-color:var(--green)}
    .code-links a:first-child:hover{background:var(--accent-hover)}
    .table-wrap{border:1px solid var(--line);border-radius:16px;overflow:hidden;background:var(--surface)}
    table{width:100%;border-collapse:collapse;table-layout:fixed;font-size:15px}
    th,td{text-align:left;vertical-align:top;padding:22px 20px}
    th{background:var(--surface-alt);color:#47605a;padding-block:13px}
    th:nth-child(1){width:17%}th:nth-child(2){width:20%}th:nth-child(3){width:10%}
    td{border-top:1px solid var(--line)}
    td:first-child a{font-weight:700;font-size:17px;letter-spacing:-.025em}
    td small{margin-top:6px}
    td:nth-child(2){color:#394e49}
    .badge{display:inline-block;background:#fae7dd;color:var(--rust);border-radius:6px;font-size:14px;padding:3px 9px;font-weight:650}
    .verdict{font-weight:700;color:var(--rust)}
    blockquote{border-left:2px solid #92b6a8;padding-left:13px;margin-top:12px;color:#36524b}
    blockquote a{display:block;font-size:13px;margin-top:4px}
    details{scroll-margin-top:85px}
    summary{cursor:pointer;font-weight:600;color:var(--green);padding:14px 0}
    summary:hover{text-decoration:underline}
    .method{padding:6px 0 14px;max-width:88ch}
    #cyber-money{scroll-margin-top:85px;margin:20px 0;padding:clamp(18px,3vw,32px);border:1px solid #e2d6c1;border-radius:16px;background:#fcf1e2;break-inside:avoid}
    #cyber-money .kicker{color:var(--rust)}
    #cyber-money .section-head{align-items:center;margin:8px 0 12px}
    #cyber-money h2{line-height:1.15}
    #cyber-money .score-change{display:grid;grid-template-columns:1fr auto 1fr;align-items:baseline;text-align:center;gap:12px;font-size:26px;font-weight:650;font-variant-numeric:tabular-nums}
    #cyber-money .score-change small{font-size:12px;font-weight:500}
    #cyber-money blockquote{border-color:#c68158;margin:16px 0}
    code{overflow-wrap:anywhere;background:var(--code-bg)}
    .fix{display:grid;grid-template-columns:4fr 5fr;align-items:start;gap:36px;margin:24px 0 36px;padding:32px;border-radius:16px;background:var(--sage)}
    .fix p{margin-top:12px}
    .demo{min-width:0;align-self:center;background:var(--surface);border:1px solid var(--line);border-radius:12px;padding:22px}
    .outcomes{display:grid;grid-template-columns:1fr 1fr;margin:14px 0 16px;gap:20px}
    .outcomes section{display:flex;flex-direction:column}
    .outcomes h4{margin:0;color:var(--rust);font-size:14px}
    .outcomes section:last-child h4{color:var(--green)}
    .outcomes p{margin:6px 0 14px;flex:1;font-size:16px}
    .outcomes b{font-size:14px;font-variant-numeric:tabular-nums}
    .demo details{border-top:1px solid var(--line)}
    .demo details:not([open]) summary{padding-bottom:0}
    @media(max-width:540px),(min-width:801px) and (max-width:930px){
        .outcomes{grid-template-columns:1fr;gap:16px}
        .outcomes p{margin-bottom:6px}
    }
    .demo strong{display:block;font:24px/1.24 var(--font-serif);margin:12px 0}
    .demo label{display:block;line-height:1.4}
    #policy{width:100%;margin:10px 0 18px}
    .demo output{display:block;color:var(--green);font-weight:650}
    #journal{scroll-margin-top:90px;margin:44px 0}
    .all-sessions{background:var(--green);padding:10px 16px;color:white;border-radius:9px;text-decoration:none}
    .all-sessions:hover{color:white;background:#044337}
    .stages{list-style:none;padding:0;counter-reset:stage;border:1px solid var(--line);background:var(--surface);border-radius:16px}
    .stages li{position:relative;padding:22px 22px 22px clamp(50px,7vw,78px);counter-increment:stage;min-width:0}
    .stages li+li{border-top:1px solid var(--line)}
    .stages li:before{content:counter(stage,decimal-leading-zero);position:absolute;left:clamp(10px,2vw,24px);top:21px;background:var(--sage);color:var(--green);width:32px;line-height:32px;border-radius:50%;text-align:center;font-size:14px;font-weight:650}
    .stages h3{font:650 19px/1.4 var(--font-sans);overflow-wrap:anywhere}
    .stages p{color:#415852;margin:6px 0 12px;max-width:90ch;font-size:15px;overflow-wrap:anywhere}
    .dialog-links,.evidence{display:flex;gap:8px;flex-wrap:wrap;align-items:center;font-size:14px}
    .dialog-links a{border:1px solid var(--border-strong);padding:5px 10px;border-radius:7px;text-decoration:none}
    .dialog-links a:hover{background:var(--sage)}
    .evidence{margin:8px 0 12px;background:var(--surface-alt);border-radius:8px;padding:10px 12px;column-gap:16px}
    .evidence code{min-width:0}
    .evidence b{margin-left:auto}
    .proof{border-top:1px solid var(--line);margin-top:16px}
    .proof details{border-bottom:1px solid var(--line)}
    .proof summary{overflow-wrap:anywhere}
    pre{max-height:440px;overflow:auto;white-space:pre-wrap;overflow-wrap:anywhere;background:var(--ink);color:#e1f2eb;border-radius:10px;font:14px/1.6 var(--font-mono);padding:18px}
    :focus-visible{outline:3px solid #148764;outline-offset:3px}
    @media(max-width:970px){
        .hero{gap:26px;grid-template-columns:1.4fr 1fr}
        .chart{padding:22px}
        td,th{padding:16px 10px}
        td:first-child a{font-size:15px}
        .fix{padding:22px;gap:18px}
    }
    @media(max-width:800px){
        .hero,.fix{grid-template-columns:1fr}
        .hero{padding:12px 0 32px}
        .lead{font-size:16px}
        .chart{padding:20px}
        .count{font-size:40px}
        .bars{height:26px;margin:14px 0}
        .table-wrap{background:none;border:0;border-radius:0}
        table,tbody,td{display:block}
        thead{position:absolute;clip-path:inset(50%);width:1px;height:1px;overflow:hidden}
        tr{display:grid;grid-template-columns:1fr auto;gap:12px;background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:18px;margin-bottom:12px}
        td{padding:0;border:0;grid-column:1/-1}
        td:first-child{grid-column:1}
        td:first-child a{font-size:18px}
        td:nth-child(3){grid-area:1/2}
        td:nth-child(3):before{content:'+4? ';font-size:13px}
        td:nth-child(2):before{content:'Подпись · ';color:var(--muted)}
        .fix,.demo{padding:16px}
        .proof summary{font-size:14px}
    }
    @media print{.topbar,.proof,#policy,.demo label,summary{display:none}.container{padding:0}.hero,.fix{padding:10px 0}h1{font-size:32px}body,table{font-size:12px}td,th{padding:8px}tr{break-inside:avoid}.chart,.chart *{color:var(--ink)!important}.bars{display:none}}
</style>
@endpush

@section('content')
    <section class="hero">
        <div>
            <div class="eyebrow">TrustScore · Аудит возвратов · 28 декабря 2026</div>
            <h1>Четыре карточки обещают больше, чем правила</h1>
            <p class="lead">Клиент видит «вернут без документов» и рассчитывает получить деньги без проверки личности. Но обменник может запросить документы или задержать возврат. <strong>Сначала нужно уточнить подписи.</strong> За условный возврат +4 не начисляем.</p>
            <p class="note"><a href="https://claude.ai/artifact/Qj2jSG8tPtkrCPUbCr2vZ3" target="_blank" rel="noopener">Исходное задание «TrustScore спорит с подписью» ↗</a></p>
        </div>
        <figure class="chart">
            <figcaption class="kicker">Проверены все {{ $cards->count() }} обменника</figcaption>
            <div class="count"><strong>{{ $missing->count() }}</strong> из {{ $promises->count() }}</div>
            <div>обещают возврат без документов,<br>но не получают бонус за него</div>
            <div class="bars" aria-hidden="true">
                @foreach($promises->sortBy('kyc_refund_aml_no_kyc') as $card)
                    <i @class(['bad' => $card['kyc_refund_aml_no_kyc'] !== true])></i>
                @endforeach
            </div>
            <div class="legend"><b>{{ $missing->count() }} без бонуса</b><span>{{ $promises->count() - $missing->count() }} с бонусом +4</span></div>
        </figure>
    </section>

    <div class="section-head">
        <h2>Что говорят правила</h2>
        <div class="switch" role="group" aria-label="Версия карточек">
            <button type="button" aria-pressed="true" aria-controls="comparison">На сайте</button>
            <button type="button" aria-pressed="false" aria-controls="comparison">После правки</button>
        </div>
    </div>
    <p class="criterion"><strong>Когда начисляем +4?</strong> Только если правила гарантируют возврат без документов. Если решение остаётся за сервисом или зависит от дополнительных условий, обещать возврат клиенту нельзя.</p>
    <div class="table-wrap" id="comparison">
        <table aria-label="Расхождения в карточках и основания для исправления">
            <thead><tr><th>Обменник</th><th>Подпись</th><th>Есть +4?</th><th>Что неверно и почему</th></tr></thead>
            <tbody>
            @foreach($missing as $slug => $card)
                @php
                    $review = $reviews[$slug];
                    $fixed = $review['policy']->applyTo($card);
                @endphp
                <tr>
                    <td><a href="https://nadoswap.com/{{ $slug }}" target="_blank" rel="noopener">{{ $review['name'] }} ↗</a><small>TrustScore <span class="before">{{ $card['trust_score'] }}</span><span class="after">{{ $fixed['trust_score'] }}</span></small></td>
                    <td><span class="before">«{{ $card['label'] }}»</span><span class="after">{{ $fixed['label'] }}</span></td>
                    <td><span class="badge before">Нет</span><span class="badge after">{{ $fixed['kyc_refund_aml_no_kyc'] === true ? 'Да' : 'Нет' }}</span></td>
                    <td>
                        <span class="verdict before">Ошибка в подписи.</span> {{ $review['reason'] }}
                        <blockquote>«{{ $review['quote'] }}»<a href="{{ $review['url'] }}" target="_blank" rel="noopener">{{ $review['section'] }} ↗</a></blockquote>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p class="note">Правила проверены 28 декабря 2026 года. У всех подписей общий префикс «Проверка KYC и AML». KYC — проверка личности, AML — проверка происхождения средств. Ссылки ведут на действующие страницы.</p>
    <details>
        <summary>Как проверили все 74 карточки</summary>
        <div class="method">
            Сохранили <a href="https://nadoswap.com/exchangers" target="_blank" rel="noopener">8 страниц каталога</a> и 74 карточки без дублей и ошибок.
            Снимок <a href="{{ $snapshotUrl }}">{{ $snapshotId }}</a> начат 27 декабря в 22:59 по Москве.
            Сверили текст в шапке карточки с <code>refund_info.aml_check.code</code>.
            У 17 код равен <code>refund_no_docs</code>. Из них у 13 в загруженных данных
            <code>canonical_signals.kyc_refund_aml_no_kyc</code> равен <code>true</code>.
            У CatChange и Metka он равен <code>false</code>, у OneMoment и CrystalMoney — <code>null</code>.
            Отсутствие данных само по себе не означает отказ. Поэтому для каждой из четырёх карточек открыли правила.
            <p class="note">Вес +4 взят из условия задания. Связь с полем восстановлена по открытым данным и предыдущему аудиту.
            Внутренний код NadoSwap недоступен. В таблицу включили только обещания без бонуса. Снимок подтверждает пример OneMoment за 24 декабря на более позднюю дату.</p>
        </div>
    </details>

    <section class="fix">
        <div>
            <h2>Одно решение для подписи и балла</h2>
            <p>Сейчас подпись и бонус зависят от разных полей. В четырёх карточках частный случай превратился в общее обещание.</p>
            <p>После проверки правил сохраняем одно условие возврата. Только гарантия даёт +4 и подпись «Вернут без документов». Если есть ограничения, показываем их рядом со ссылкой на правила.</p>
            <p class="note">У OneMoment меняется только подпись. Бонус за возврат без документов и раньше не начислялся.</p>
        </div>
        <div class="demo">
            @php
                $original = $cards['onemoment'];
                $initial = $reviews['onemoment']['policy']->present($original);
            @endphp
            <h3 class="kicker">OneMoment</h3>
            <div class="outcomes">
                <section>
                    <h4>До исправления</h4>
                    <p>«{{ $original['label'] }}»</p>
                    <b>TrustScore {{ $original['trust_score'] }} · бонус +{{ $original['kyc_refund_aml_no_kyc'] ? 4 : 0 }}</b>
                </section>
                <section>
                    <h4>После исправления</h4>
                    <p>«{{ $initial['label'] }}»</p>
                    <b>TrustScore {{ $initial['score'] }} · бонус +{{ $initial['bonus'] }}</b>
                </section>
            </div>
            <details>
                <summary>Проверить другие сценарии</summary>
                <label for="policy">Условия возврата</label>
                <select class="report-select" id="policy">
                    @foreach(['Conditional' => 'Есть условия, как у OneMoment', 'Guaranteed' => 'Возврат гарантирован', 'ServiceDecides' => 'Решение за сервисом', 'DocumentsRequired' => 'Документы обязательны', 'Unknown' => 'Сведений недостаточно'] as $key => $title)
                        @php($result = constant(\App\Nadoswap\AmlRefund::class.'::'.$key)->present($cards['onemoment']))
                        <option value="{{ $key }}" data-label="{{ $result['label'] }}" data-score="{{ $result['score'] }}" data-bonus="{{ $result['bonus'] }}">{{ $title }}</option>
                    @endforeach
                </select>
                <div aria-live="polite">
                    <strong id="label">{{ $initial['label'] }}</strong>
                    <output for="policy" id="score">TrustScore {{ $initial['score'] }} · бонус +{{ $initial['bonus'] }}</output>
                </div>
                <small id="context">Исключение для высокого риска приведено в первой строке таблицы.</small>
            </details>
        </div>
    </section>

    <aside id="cyber-money" aria-labelledby="cyber-title">
        <div class="kicker">Дополнительная находка · обратный случай</div>
        <div class="section-head">
            <h2 id="cyber-title">CyberMoney получил +4 без гарантии возврата</h2>
            <div class="score-change" aria-label="TrustScore">
                <span>{{ $cyber['trust_score'] }}<small>На сайте</small></span>
                <span aria-hidden="true">→</span>
                <span>{{ $cyberEstimate['trust_score'] }}<small>Без бонуса</small></span>
            </div>
        </div>
        <p><strong class="verdict">Ошибка в балле.</strong> Подпись «{{ $cyber['label'] }}» в
            <a href="https://nadoswap.com/cyber-money" target="_blank" rel="noopener">карточке CyberMoney</a> соответствует правилам.
            При среднем риске сервис может вернуть деньги без документов. При высоком риске (от 70%) он блокирует операцию до проверки личности и источника средств.</p>
        <blockquote>«При Medium Risk, если риск не подтверждён или документы не предоставлены — возможен возврат за вычетом комиссии сети»
            <a href="https://cyber-money.org/aml" target="_blank" rel="noopener">AML-политика CyberMoney, версия 1.1, разделы 3 и 7 ↗</a>
        </blockquote>
        <p>В <a href="https://cyber-money.org/rules" target="_blank" rel="noopener">общем регламенте</a> упомянут возврат на банковские реквизиты плательщика при невозможности пройти верификацию. Это не гарантирует возврат криптовалюты после AML-проверки.</p>
        <p class="note">В данных карточки <code>aml_no_docs = hold</code>, но <code>kyc_refund_aml_no_kyc = true</code>.
            По восстановленной формуле этот признак даёт +4. Если убрать только этот бонус, получится {{ $cyberEstimate['trust_score'] }}.
            Тот же код снимает бонус и сохраняет подпись «решает сервис». Это отдельный пример. В список четырёх правок он не входит.</p>
    </aside>

    @include('solution-steps')

    <section id="code" style="scroll-margin-top:90px">
        <div class="section-head"><h2>Код и проверка</h2></div>
        <nav class="code-links" aria-label="Код на GitHub">
            <a href="https://github.com/delfinn55/nadoswap" target="_blank" rel="noopener">Репозиторий ↗</a>
            <a href="https://github.com/delfinn55/nadoswap/blob/main/app/Nadoswap/AmlRefund.php" target="_blank" rel="noopener">Исправление ↗</a>
            <a href="https://github.com/delfinn55/nadoswap/blob/main/tests/Unit/AmlRefundTest.php" target="_blank" rel="noopener">Автотест ↗</a>
        </nav>
        <p>На реконструкции старой логики тест упал на четырёх карточках. После исправления все семь тестов прошли. Расхождений в этом направлении осталось 0 из 74. Другие 70 карточек не изменились. В отдельной проверке CyberMoney тот же алгоритм снимает лишние 4 балла только один раз.</p>
        <details>
            <summary>Как повторить проверку до и после</summary>
            <p>Для запуска нужны PHP 8.4.1 или новее и Composer 2. В корне проекта установите зависимости, включая PHPUnit.</p>
            <pre><code>composer install</code></pre>
            <p>Запустите две команды по отдельности. Они используют один сохранённый снимок из 74 карточек (<code>tests/Fixtures/aml-20261227.json</code>) и работают без сети и базы данных.</p>
            <p><strong>1. До исправления — реконструкция по сохранённому снимку.</strong> Параметр <code>--bootstrap</code> подставляет реализацию из <code>AmlRefundBefore.inc</code>. Она берёт подпись из карточки, а бонус +4 определяет отдельно по полю <code>kyc_refund_aml_no_kyc</code>. Эта модель воспроизводит поведение, видимое в снимке. Git остаётся на текущем коммите.</p>
            <pre><code>vendor/bin/phpunit --bootstrap tests/Fixtures/AmlRefundBefore.inc --filter test_conditional_refund tests/Unit/AmlRefundTest.php</code></pre>
            <p><strong>Ожидаемый результат — 4 падения.</strong> Фильтр запускает один тест на четырёх карточках. Например, у OneMoment прежняя подпись обещает возврат без документов за 7–10 рабочих дней, а тест ожидает «Возврат без документов возможен при определённых условиях».</p>
            <p><strong>2. После исправления — текущая реализация.</strong> Без подстановки PHPUnit загружает исправленный <code>AmlRefund</code> и выполняет все тесты из файла.</p>
            <pre><code>vendor/bin/phpunit tests/Unit/AmlRefundTest.php</code></pre>
            <p><strong>Ожидаемый результат — 7 тестов проходят.</strong> На четырёх карточках подпись указывает на условия возврата, бонус остаётся нулевым, а TrustScore сохраняется. Остальные 70 карточек остаются без изменений.</p>
        </details>
        <div class="proof">
            @foreach($sources as $file)
                <details id="source-{{ $loop->index }}"><summary>{{ $file }}</summary>
                    <a download="{{ basename($file) }}" href="data:text/plain;charset=utf-8;base64,{{ base64_encode(file_get_contents(base_path($file))) }}">Скачать {{ basename($file) }}</a>
                    <pre>{{ file_get_contents(base_path($file)) }}</pre>
                </details>
            @endforeach
        </div>
    </section>
@endsection

@push('scripts')
<script>
    const buttons = document.querySelectorAll('.switch button');
    buttons.forEach((button, index) => button.addEventListener('click', () => {
        document.getElementById('comparison').classList.toggle('corrected', index === 1);
        buttons.forEach(item => item.setAttribute('aria-pressed', String(item === button)));
    }));

    const policy = document.getElementById('policy');
    function updateExample() {
        const {label, score, bonus} = policy.selectedOptions[0].dataset;
        document.getElementById('label').textContent = label;
        document.getElementById('score').textContent = 'TrustScore ' + score + ' · бонус +' + bonus;
        document.getElementById('context').textContent = policy.value === 'Conditional'
            ? 'Исключение для высокого риска приведено в первой строке таблицы.'
            : 'Условный пример. Реальные правила OneMoment не изменились.';
    }
    policy.addEventListener('change', updateExample);
    updateExample();
    function reveal() {
        const section = document.getElementById(location.hash.slice(1));
        if (section instanceof HTMLDetailsElement) section.open = true;
    }
    window.addEventListener('hashchange', reveal);
    reveal();
</script>
@endpush
