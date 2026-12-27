@extends('layouts.app')

@section('title', 'Nadoswap Test — Multi-model analysis')

@push('styles')
<style>
    .mma {
        max-width: 1080px;
        margin: 0 auto;
        font-size: 16px;
        --you-bg: var(--pos-bg);
        --you-line: #a9c6a5;
        --you-text: var(--pos-text);
        --analyst-bg: var(--warn-bg);
        --analyst-line: #dcc48b;
        --analyst-text: #75490f;
        --auditor-bg: #e3eaf0;
        --auditor-line: #a9bccb;
        --auditor-text: #2f4d64;
        --app-bg: var(--neu-bg);
        --app-line: var(--border-strong);
        --app-text: var(--neu-text);
    }
    .mma section { margin-top: 52px; }
    .mma h1 {
        margin: 14px 0 12px;
        font-size: 36px;
        line-height: 1.18;
    }
    .mma h2 {
        margin: 0 0 8px;
        font-size: 25px;
        line-height: 1.25;
    }
    .mma h3 {
        margin: 0 0 4px;
        font-size: 17px;
        line-height: 1.35;
    }
    .mma p { margin: 0 0 12px; }
    .mma-text { max-width: 720px; }
    .mma .mma-after { margin-top: 18px; }
    .mma-lead {
        max-width: 760px;
        font-size: 19px;
        line-height: 1.5;
    }
    .mma-button {
        display: inline-flex;
        align-items: center;
        margin-top: 8px;
        padding: 10px 18px;
        border-radius: 9px;
        background: var(--accent);
        color: #fffdf7;
        font-size: 15px;
        font-weight: 700;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }
    .mma-button:hover {
        background: var(--accent-hover);
        color: #fffdf7;
    }
    .mma-button:focus-visible {
        outline: 3px solid var(--accent-ring);
        outline-offset: 2px;
    }

    /* Общая схема */
    .mma-flow {
        display: grid;
        grid-template-columns: 1fr 30px 1.35fr 30px 1.15fr 30px 1fr;
        align-items: stretch;
        margin: 34px 0 0;
        padding: 0;
        list-style: none;
    }
    .mma-flow > li { display: contents; }
    .mma-node {
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 18px;
        border-width: 1px;
        border-style: solid;
        border-radius: 12px;
    }
    .mma-node strong {
        display: block;
        margin-bottom: 4px;
        font-size: 18px;
        line-height: 1.3;
    }
    .mma-node span {
        font-size: 15px;
        line-height: 1.45;
    }
    .mma-arrow {
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--muted);
        font-family: var(--font-sans);
        font-size: 20px;
    }
    .is-you { background: var(--you-bg); border-color: var(--you-line); color: var(--you-text); }
    .is-analyst { background: var(--analyst-bg); border-color: var(--analyst-line); color: var(--analyst-text); }
    .is-auditor { background: var(--auditor-bg); border-color: var(--auditor-line); color: var(--auditor-text); }
    .is-app { background: var(--app-bg); border-color: var(--app-line); color: var(--app-text); }
    .mma-trio {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 6px;
        margin-bottom: 10px;
    }
    .mma-trio b {
        padding: 9px 4px;
        border: 1px solid var(--analyst-line);
        border-radius: 8px;
        background: var(--surface);
        font-size: 14px;
        line-height: 1.25;
        text-align: center;
    }

    /* Три фазы */
    .mma-phases {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 18px;
        margin: 22px 0 0;
        padding: 0;
        list-style: none;
    }
    .mma-phase {
        padding: 18px 16px;
        border: 1px solid var(--border);
        border-radius: 12px;
        background: var(--surface);
    }
    .mma-phase svg {
        display: block;
        width: 100%;
        max-width: 360px;
        height: auto;
        margin: 12px auto 14px;
    }
    .mma-phase p {
        margin: 0;
        font-size: 15px;
    }
    .mma-phase text {
        font-family: var(--font-serif);
        font-size: 14px;
        font-weight: 700;
        text-anchor: middle;
        fill: var(--heading);
    }
    .mma-phase text.tight { font-size: 13px; }
    .mma-phase text.small {
        font-size: 13px;
        font-weight: 400;
    }
    .mma-phase rect { stroke-width: 1; }
    .fill-app { fill: var(--app-bg); stroke: var(--app-line); }
    .fill-analyst { fill: var(--analyst-bg); stroke: var(--analyst-line); }
    .fill-auditor { fill: var(--auditor-bg); stroke: var(--auditor-line); }
    .fill-closed { fill: none; stroke: var(--muted); stroke-dasharray: 5 4; }
    .mma-line { fill: none; stroke: var(--muted); stroke-width: 1.5; }
    .mma-wall { stroke: var(--border-strong); stroke-width: 1.5; stroke-dasharray: 4 5; }
    .mma-head { fill: var(--muted); }

    /* Пример */
    .mma-example {
        margin-top: 18px;
        padding: 20px 22px;
        border: 1px solid var(--border);
        border-radius: 12px;
        background: var(--surface);
    }
    .mma-example dl {
        display: grid;
        grid-template-columns: max-content 1fr;
        gap: 4px 16px;
        margin: 0 0 16px;
    }
    .mma-example dt { color: var(--muted); }
    .mma-example dd { margin: 0; }
    .mma-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 15px;
    }
    .mma-table th {
        padding: 8px 12px 8px 0;
        color: var(--muted);
        font-size: 14px;
        font-weight: 600;
        text-align: left;
    }
    .mma-table td {
        padding: 11px 12px 11px 0;
        border-top: 1px solid var(--border);
        vertical-align: top;
    }
    .mma-verdict {
        display: inline-block;
        padding: 2px 9px;
        border-radius: 6px;
        font-weight: 700;
        white-space: nowrap;
    }
    .mma-verdict.yes { background: var(--pos-bg); color: var(--pos-text); }
    .mma-verdict.part { background: var(--warn-bg); color: #75490f; }
    .mma-verdict.no { background: var(--neg-bg); color: var(--neg-text); }

    /* Шаги */
    .mma-steps {
        margin: 20px 0 0;
        padding: 0;
        list-style: none;
        counter-reset: step;
    }
    .mma-steps li {
        position: relative;
        display: grid;
        grid-template-columns: 34px 112px 1fr;
        gap: 0 16px;
        padding-bottom: 20px;
        counter-increment: step;
    }
    .mma-steps li::before {
        content: counter(step);
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 34px;
        border: 1px solid var(--border-strong);
        border-radius: 50%;
        background: var(--surface);
        color: var(--heading);
        font-weight: 700;
        font-variant-numeric: lining-nums;
    }
    .mma-steps li:not(:last-child)::after {
        content: "";
        position: absolute;
        top: 34px;
        bottom: 0;
        left: 17px;
        width: 1px;
        background: var(--border-strong);
    }
    .mma-who {
        align-self: start;
        margin-top: 4px;
        padding: 2px 8px;
        border-width: 1px;
        border-style: solid;
        border-radius: 6px;
        font-size: 14px;
        font-weight: 700;
        text-align: center;
    }
    .mma-steps h3 { padding-top: 5px; }
    .mma-steps p {
        max-width: 720px;
        margin: 0;
    }
    .mma-steps code { white-space: nowrap; }

    .mma-files {
        display: grid;
        grid-template-columns: max-content 1fr;
        gap: 10px 22px;
        margin: 16px 0 0;
    }
    .mma-files dd { margin: 0; }
    .mma-notes {
        max-width: 760px;
        margin: 12px 0 0;
        padding-left: 20px;
    }
    .mma-notes li { margin-bottom: 10px; }

    @media (max-width: 860px) {
        .mma section { margin-top: 42px; }
        .mma h1 { margin-top: 0; font-size: 30px; }
        .mma h2 { font-size: 23px; }
        .mma-lead { font-size: 18px; }
        .mma-flow { grid-template-columns: 1fr; }
        .mma-arrow { height: 32px; }
        .mma-arrow span { transform: rotate(90deg); }
        .mma-phases { grid-template-columns: 1fr; }
    }
    @media (max-width: 620px) {
        .mma-example { padding: 16px; }
        .mma-example dl,
        .mma-files { grid-template-columns: 1fr; gap: 2px; }
        .mma-example dd,
        .mma-files dd { margin-bottom: 10px; }
        .mma-table thead {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip-path: inset(50%);
        }
        .mma-table tr {
            display: block;
            padding: 12px 0;
            border-top: 1px solid var(--border);
        }
        .mma-table td {
            display: block;
            padding: 3px 0;
            border: 0;
        }
        .mma-steps li { grid-template-columns: 34px 1fr; }
        .mma-who { justify-self: start; }
        .mma-steps li > div { grid-column: 2; }
    }
</style>
@endpush

@section('content')
<article class="mma">
    <a href="{{ $navUrls['repositories'] ?? route('repositories') }}">← Репозитории</a>
    <h1>Multi-model analysis</h1>
    <p class="mma-lead">
        Программа задаёт один вопрос нескольким ИИ-моделям. Они отвечают независимо друг от друга,
        а ещё одна модель, аудитор, сверяет каждый ответ с исходными материалами.
        В отчёте видно, что подтвердилось, а что нет.
    </p>
    <a class="mma-button" href="https://github.com/delfinn55/multi-model-analysis" target="_blank" rel="noopener">Открыть репозиторий на GitHub</a>

    <ol class="mma-flow" aria-label="Общая схема работы">
        <li>
            <div class="mma-node is-you">
                <strong>Вы</strong>
                <span>Задаёте вопрос и выбираете материалы</span>
            </div>
            <div class="mma-arrow" aria-hidden="true"><span>→</span></div>
        </li>
        <li>
            <div class="mma-node is-analyst">
                <div class="mma-trio" aria-hidden="true"><b>Модель 1</b><b>Модель 2</b><b>Модель 3</b></div>
                <strong>Аналитики</strong>
                <span>Отвечают порознь и не видят чужих ответов</span>
            </div>
            <div class="mma-arrow" aria-hidden="true"><span>→</span></div>
        </li>
        <li>
            <div class="mma-node is-auditor">
                <strong>Аудитор</strong>
                <span>Сначала решает задачу сам, затем проверяет ответы, не зная их авторов</span>
            </div>
            <div class="mma-arrow" aria-hidden="true"><span>→</span></div>
        </li>
        <li>
            <div class="mma-node is-you">
                <strong>Отчёт</strong>
                <span>Вы видите выводы, доказательства и найденные ошибки</span>
            </div>
        </li>
    </ol>

    <section aria-labelledby="mma-why">
        <h2 id="mma-why">Зачем спрашивать несколько моделей</h2>
        <p class="mma-text">
            Одна модель может ошибиться и при этом отвечать уверенно. По самому ответу это часто не видно.
            Когда модели отвечают независимо, расхождения показывают, где искать ошибку,
            а аудитор проверяет спорные места по материалам.
        </p>
    </section>

    <section aria-labelledby="mma-roles">
        <h2 id="mma-roles">Как взаимодействуют аналитики и аудитор</h2>
        <p class="mma-text">
            Напрямую они не общаются. Все данные между ними передаёт программа, и каждый видит только то, что ему положено на этом этапе.
        </p>
        <ol class="mma-phases">
            <li class="mma-phase">
                <h3>1. Аналитики отвечают порознь</h3>
                <svg viewBox="0 0 320 226" role="img" aria-label="Одни и те же материалы получают три аналитика. Каждый пишет свой ответ отдельно от других.">
                    <defs><marker id="mma-head-1" viewBox="0 0 8 8" refX="7" refY="4" markerWidth="7" markerHeight="7" orient="auto"><path class="mma-head" d="M0 0 8 4 0 8z"/></marker></defs>
                    <rect class="fill-app" x="50" y="6" width="220" height="38" rx="8"/><text x="160" y="30">Вопрос и материалы</text>
                    <path class="mma-line" marker-end="url(#mma-head-1)" d="M120 44 54 88"/>
                    <path class="mma-line" marker-end="url(#mma-head-1)" d="M160 44V88"/>
                    <path class="mma-line" marker-end="url(#mma-head-1)" d="M200 44 266 88"/>
                    <path class="mma-wall" d="M107 92V222M213 92V222"/>
                    <rect class="fill-analyst" x="6" y="92" width="92" height="44" rx="8"/><text x="52" y="119" class="tight">Аналитик 1</text>
                    <rect class="fill-analyst" x="114" y="92" width="92" height="44" rx="8"/><text x="160" y="119" class="tight">Аналитик 2</text>
                    <rect class="fill-analyst" x="222" y="92" width="92" height="44" rx="8"/><text x="268" y="119" class="tight">Аналитик 3</text>
                    <path class="mma-line" marker-end="url(#mma-head-1)" d="M52 136V176"/>
                    <path class="mma-line" marker-end="url(#mma-head-1)" d="M160 136V176"/>
                    <path class="mma-line" marker-end="url(#mma-head-1)" d="M268 136V176"/>
                    <rect class="fill-app" x="6" y="180" width="92" height="38" rx="8"/><text x="52" y="204">Ответ</text>
                    <rect class="fill-app" x="114" y="180" width="92" height="38" rx="8"/><text x="160" y="204">Ответ</text>
                    <rect class="fill-app" x="222" y="180" width="92" height="38" rx="8"/><text x="268" y="204">Ответ</text>
                </svg>
                <p>У всех одинаковые материалы. Подсмотреть чужой ответ нельзя, поэтому ошибка одного не передаётся другим.</p>
            </li>
            <li class="mma-phase">
                <h3>2. Аудитор решает задачу сам</h3>
                <svg viewBox="0 0 320 226" role="img" aria-label="Аудитор получает те же материалы и пишет своё решение. Ответы аналитиков ему пока не показывают.">
                    <defs><marker id="mma-head-2" viewBox="0 0 8 8" refX="7" refY="4" markerWidth="7" markerHeight="7" orient="auto"><path class="mma-head" d="M0 0 8 4 0 8z"/></marker></defs>
                    <rect class="fill-app" x="6" y="6" width="180" height="38" rx="8"/><text x="96" y="30">Вопрос и материалы</text>
                    <path class="mma-line" marker-end="url(#mma-head-2)" d="M96 44V88"/>
                    <rect class="fill-auditor" x="6" y="92" width="180" height="44" rx="8"/><text x="96" y="119">Аудитор</text>
                    <path class="mma-line" marker-end="url(#mma-head-2)" d="M96 136V176"/>
                    <rect class="fill-app" x="6" y="180" width="180" height="38" rx="8"/><text x="96" y="204">Своё решение</text>
                    <path class="mma-wall" d="M200 6V222"/>
                    <rect class="fill-closed" x="214" y="82" width="100" height="64" rx="8"/>
                    <text class="small" x="264" y="103">Ответы</text><text class="small" x="264" y="120">аналитиков</text><text class="small" x="264" y="137">закрыты</text>
                </svg>
                <p>Чужих ответов он ещё не видел, поэтому они не могут повлиять на его решение.</p>
            </li>
            <li class="mma-phase">
                <h3>3. Аудитор проверяет вслепую</h3>
                <svg viewBox="0 0 320 226" role="img" aria-label="Аудитор получает ответы под буквами A, B и C без имён авторов, сверяет их с материалами и своим решением и выносит вердикт по каждому тезису.">
                    <defs><marker id="mma-head-3" viewBox="0 0 8 8" refX="7" refY="4" markerWidth="7" markerHeight="7" orient="auto"><path class="mma-head" d="M0 0 8 4 0 8z"/></marker></defs>
                    <rect class="fill-analyst" x="6" y="6" width="92" height="38" rx="8"/><text x="52" y="30">Ответ A</text>
                    <rect class="fill-analyst" x="114" y="6" width="92" height="38" rx="8"/><text x="160" y="30">Ответ B</text>
                    <rect class="fill-analyst" x="222" y="6" width="92" height="38" rx="8"/><text x="268" y="30">Ответ C</text>
                    <path class="mma-line" marker-end="url(#mma-head-3)" d="M54 44 120 82"/>
                    <path class="mma-line" marker-end="url(#mma-head-3)" d="M160 44V82"/>
                    <path class="mma-line" marker-end="url(#mma-head-3)" d="M266 44 200 82"/>
                    <rect class="fill-auditor" x="40" y="86" width="240" height="54" rx="8"/><text x="160" y="108">Аудитор</text><text class="small" x="160" y="127">+ материалы и своё решение</text>
                    <path class="mma-line" marker-end="url(#mma-head-3)" d="M160 140V176"/>
                    <rect class="fill-app" x="40" y="180" width="240" height="38" rx="8"/><text x="160" y="204">Вердикт по каждому тезису</text>
                </svg>
                <p>Программа перемешивает ответы и заменяет имена моделей буквами, чтобы аудитор судил по содержанию.</p>
            </li>
        </ol>
    </section>

    <section aria-labelledby="mma-example">
        <h2 id="mma-example">Пример проверки</h2>
        <p class="mma-text">Пример выдуманный и упрощённый.</p>
        <div class="mma-example">
            <dl>
                <dt>Материал</dt>
                <dd>Заказы: январь — 120, февраль — 95, март — 120</dd>
                <dt>Вопрос</dt>
                <dd>В каком месяце было больше всего заказов?</dd>
            </dl>
            <table class="mma-table">
                <thead>
                    <tr><th scope="col">Ответ</th><th scope="col">Вердикт аудитора</th><th scope="col">Почему</th></tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>A:</strong> в январе и марте, по 120</td>
                        <td><span class="mma-verdict yes">Подтверждено</span></td>
                        <td>Совпадает с материалом</td>
                    </tr>
                    <tr>
                        <td><strong>B:</strong> в январе, 120</td>
                        <td><span class="mma-verdict part">Верно частично</span></td>
                        <td>Число верное, но пропущен март</td>
                    </tr>
                    <tr>
                        <td><strong>C:</strong> в марте, 130</td>
                        <td><span class="mma-verdict no">Опровергнуто</span></td>
                        <td>В материале указано 120</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="mma-text mma-after">
            Аудитору запрещено решать большинством голосов: если две модели ошиблись одинаково, их ответ всё равно неверный.
            Когда материалов не хватает, он так и пишет: «недостаточно данных» или «проверить нельзя».
        </p>
    </section>

    <section aria-labelledby="mma-steps">
        <h2 id="mma-steps">Запуск шаг за шагом</h2>
        <p class="mma-text">
            Цветная метка показывает, кто действует. Для тех, кто откроет код, в конце описания указано имя шага.
        </p>
        <ol class="mma-steps">
            <li>
                <span class="mma-who is-you">Вы</span>
                <div>
                    <h3>Настраиваете запуск</h3>
                    <p>Выбираете число аналитиков (по умолчанию три), модель для каждого из них и для аудитора, глубину проверки и лимит времени.</p>
                </div>
            </li>
            <li>
                <span class="mma-who is-app">Программа</span>
                <div>
                    <h3>Проверяет, что модели отвечают</h3>
                    <p>Отправляет каждой короткий пробный запрос. <code>preflight</code></p>
                </div>
            </li>
            <li>
                <span class="mma-who is-you">Вы</span>
                <div>
                    <h3>Уточняете задачу</h3>
                    <p>Формулируете вопросы и критерии, указываете файлы и тексты, на которые можно опираться. <code>interview</code></p>
                </div>
            </li>
            <li>
                <span class="mma-who is-app">Программа</span>
                <div>
                    <h3>Готовит материалы</h3>
                    <p>Делает снимок выбранных файлов, старается отсеять файлы с паролями и ключами и собирает задания для моделей. <code>prepare</code></p>
                </div>
            </li>
            <li>
                <span class="mma-who is-you">Вы</span>
                <div>
                    <h3>Утверждаете запуск</h3>
                    <p>Смотрите готовые задания и состав материалов. Без вашего согласия аналитики не начнут. <code>approve</code></p>
                </div>
            </li>
            <li>
                <span class="mma-who is-analyst">Аналитики</span>
                <div>
                    <h3>Отвечают одновременно</h3>
                    <p>Работают только с переданными материалами, без интернета и других инструментов. Для каждого тезиса указывают источник. <code>worker</code></p>
                </div>
            </li>
            <li>
                <span class="mma-who is-app">Программа</span>
                <div>
                    <h3>Принимает ответы</h3>
                    <p>Если ответ оформлен неверно или модель вызвала инструмент, просит ответить заново, всего до трёх попыток. Если не помогло, спрашивает вас, что делать. <code>gather</code></p>
                </div>
            </li>
            <li>
                <span class="mma-who is-auditor">Аудитор</span>
                <div>
                    <h3>Решает задачу сам</h3>
                    <p>Получает те же материалы, но не видит ответов аналитиков. <code>baseline</code></p>
                </div>
            </li>
            <li>
                <span class="mma-who is-auditor">Аудитор</span>
                <div>
                    <h3>Проверяет ответы аналитиков</h3>
                    <p>Сверяет их тезисы с материалами и своим решением. При полной проверке разбирает все тезисы, при сокращённых — только часть. <code>compare</code></p>
                </div>
            </li>
            <li>
                <span class="mma-who is-you">Вы</span>
                <div>
                    <h3>Получаете отчёт</h3>
                    <p>Если остался важный спор, решаете: закончить, повторить анализ или добавить данные. <code>dispute</code></p>
                </div>
            </li>
        </ol>
    </section>

    <section aria-labelledby="mma-result">
        <h2 id="mma-result">Что вы получите</h2>
        <p class="mma-text">Результат сохраняется в обычных файлах. Начните с первого, остальные нужны для подробностей.</p>
        <dl class="mma-files">
            <dt><code>1-summary.md</code></dt><dd>короткие ответы на ваши вопросы</dd>
            <dt><code>2-final-report.md</code></dt><dd>полный отчёт с доказательствами, рекомендациями и ограничениями</dd>
            <dt><code>3-discrepancies.md</code></dt><dd>где ответы противоречат друг другу и к чему это ведёт</dd>
            <dt><code>4-comparison.md</code></dt><dd>сравнение ответов по каждому вопросу</dd>
            <dt><code>5-model-comparison.md</code></dt><dd>какая модель писала под какой буквой, её вердикты, время и токены</dd>
        </dl>
    </section>

    <section aria-labelledby="mma-limits">
        <h2 id="mma-limits">Что важно помнить</h2>
        <ul class="mma-notes">
            <li><strong>Аудитор тоже может ошибиться.</strong> Важные выводы проверяйте по материалам, на которые ссылается отчёт.</li>
            <li><strong>Проверка не выходит за пределы материалов.</strong> Если ошибка есть в них самих, программа может её не заметить.</li>
            <li><strong>Один запуск — это много запросов к моделям.</strong> Он расходует деньги или лимиты подписки. Для простого вопроса хватит одной модели.</li>
        </ul>
        <p class="mma-text mma-after">
            Исходный код:
            <a href="https://github.com/delfinn55/multi-model-analysis" target="_blank" rel="noopener">github.com/delfinn55/multi-model-analysis</a>
        </p>
    </section>
</article>
@endsection
