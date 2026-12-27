@php
    $sessionsUrl = $navUrls['sessions'] ?? route('research.index');
    $steps = [
        ['Подготовил локальный проект на Laravel', 'Настроил окружение, сбор карточек и просмотр сохранённых снимков. Для публикации сделал статическую версию проекта.', [
            'f7524d3f#part-0' => 'Antigravity · Проект Laravel',
            'fbbde298#part-0' => 'Antigravity · Статический экспорт',
        ]],
        ['Проверил методику NadoSwap и собрал базу знаний', 'Изучил /methodology, /faq, /about, /partners и /blog. Нашёл скрипты, которые формируют карточку. По расписанию сохранял данные обменников в локальном проекте. Затем провёл независимый аудит базы знаний и внёс исправления.', [
            '4c61c344#part-0' => 'Claude Code · Отбор страниц',
            'aad73d86#part-6' => 'Antigravity · Скрипты и источники',
            'f7524d3f#part-3' => 'Antigravity · Снимки',
            '225010c8#part-0' => 'Claude Code · Аудит',
        ]],
        ['Написал multi-model-analysis на LangGraph', 'Взял за основу опыт первого тестового задания. Добавил выбор моделей для независимых аналитиков и аудитора, подготовил скилл для запуска из разных харнессов. Провёл ревью кода и проверил работу приложения.', [
            '01a2a255#part-20' => 'Codex · Проектирование',
            '01a2a255#part-48' => 'Codex · Реализация и скилл',
            '02cbd1cc#part-0' => 'Claude Code · Ревью',
            '02cbd1cc#part-35' => 'Claude Code · LangGraph',
            '01a2b90b#part-24' => 'Codex · Доступ к сайтам',
        ]],
        ['Выяснил, от чего зависят балл и подпись', 'С помощью multi-model-analysis сопоставил методику, скрипты и снимки. Проверил, какое поле связано с бонусом +4 и как формируется текст на карточке.', [
            'eea21962#part-0' => 'Antigravity · Анализ параметров',
            'eea21962#part-80' => 'Antigravity · Выводы аудитора',
            '01a2a7d3#part-28' => 'Codex · Проверка гипотезы',
        ]],
        ['Сверил карточку OneMoment с правилами', 'Выяснил, когда деньги можно вернуть без документов и к какому случаю относится срок 7–10 рабочих дней.', [
            '01a2a7d3#part-16' => 'Codex · Карточка',
            '01a2a7d3#part-22' => 'Codex · Правила OneMoment',
        ], ['onemoment' => 'OneMoment']],
        ['Нашёл ещё три таких расхождения', 'Проверил все 74 карточки, затем сопоставил подписи с правилами каждого из трёх обменников. Проверил исправление на том же снимке.', [
            '01a2b90b#part-32' => 'Codex · Границы выборки',
            '01a2b90b#part-39' => 'Codex · Правила и автотест',
            '01a2a7d3#part-32' => 'Codex · Сверка карточек',
        ], ['catchange' => 'CatChange', 'crystalmoney' => 'CrystalMoney', 'metka' => 'Metka']],
        ['Отдельно проверил обратный случай', 'У CyberMoney подпись допускает решение сервиса, но в данных есть признак бонуса. Ветка возврата без документов помечена aml_no_docs = hold.', [
            '01a2b90b#part-58' => 'Codex · Сверка отчётов',
            '01a2b90b#part-61' => 'Codex · CyberMoney',
        ], ['cyber-money' => 'CyberMoney']],
    ];
@endphp
<section id="journal">
    <div class="section-head"><h2>Этапы решения</h2><a class="all-sessions" href="{{ $sessionsUrl }}">Все 10 сессий →</a></div>
    <ol class="stages">
        @foreach($steps as $step)
            <li>
                <h3>{{ $step[0] }}</h3>
                <p>{{ $step[1] }}</p>
                @foreach($step[3] ?? [] as $slug => $name)
                    @php($card = $cards[$slug])
                    <div class="evidence">
                        <a href="https://nadoswap.com/{{ $slug }}" target="_blank" rel="noopener">{{ $name }} ↗</a>
                        <span>«{{ $card['label'] }}»</span>
                        <code>refund_aml_no_kyc = {{ json_encode($card['kyc_refund_aml_no_kyc']) }}</code>
                        <b>{{ $card['trust_score'] }} {{ $card['kyc_refund_aml_no_kyc'] ? '(с +4)' : '(без +4)' }}</b>
                    </div>
                @endforeach
                <div class="dialog-links">
                    @foreach($step[2] as $link => $caption)
                        @php([$key, $anchor] = explode('#', $link))
                        <a href="{{ isset($navUrls) ? $sessionsUrl.$key.'/' : route('research.show', $key) }}#{{ $anchor }}">{{ $caption }}</a>
                    @endforeach
                </div>
                @if($loop->iteration === 6)
                    <details>
                        <summary>Промпты, ответы трёх аналитиков и проверка аудитора</summary>
                        @include('aml-journal')
                    </details>
                @endif
            </li>
        @endforeach
    </ol>
</section>
