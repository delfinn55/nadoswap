@extends('layouts.app')
@section('title', 'Сессии исследования · NadoSwap')
@include('sessions.styles')
@section('content')
<section class="research">
    <a href="{{ $navUrls['home'] ?? route('home') }}#journal">← Этапы решения</a>
    <div class="heading">
        <h1>Сессии исследования</h1>
        @if($archive ?? false)<a class="download" href="{{ $archive }}" download>Скачать архив ↓</a>@endif
    </div>
    <p>В диалогах оставлены запросы и ответы по проекту. Выберите тему, чтобы перейти к нужной части разговора.</p>
    @if($isStaticExport ?? false)
        <p class="desc">В архиве все {{ count($sessions) }} опубликованных диалогов. Для каждого есть Markdown для чтения и JSONL для обработки.</p>
    @elseif($archive ?? false)
        <p class="desc">В ZIP входят {{ count($sessions) }} исходных JSONL без редактирования. Они содержат служебные записи и локальные пути. Проверьте архив перед передачей другим людям.</p>
    @endif
    <div class="tools">
        <input id="query" type="search" aria-label="Поиск по теме или ID" placeholder="Найти по теме или ID сессии">
        <select class="report-select" id="source" aria-label="Харнесс">
            <option value="">Все харнессы</option>
            @foreach(array_unique(array_column($sessions, 'source')) as $name)<option>{{ $name }}</option>@endforeach
        </select>
        <span class="desc" id="count" aria-live="polite">Показано {{ count($sessions) }} из {{ count($sessions) }}</span>
    </div>
    @foreach($sessions as $key => $entry)
        @php($url = isset($navUrls) ? "./$key/" : route('research.show', $key))
        <article class="entry" data-source="{{ $entry['source'] }}" data-id="{{ $entry['id'] }}">
            <div><span class="tag" data-source="{{ $entry['source'] }}">{{ $entry['source'] }}</span>
                <div class="desc">{{ date('d.m.Y', strtotime($entry['date'])) }}</div>
            </div>
            <div>
                <h2><a href="{{ $url }}">{{ $entry['title'] }} →</a></h2>
                <div class="desc">ID {{ $key }} · Реплик в подборке — {{ $entry['count'] }}</div>
                <div class="topics">
                    @foreach($entry['parts'] as $n => $part)<a href="{{ $url }}#part-{{ $n }}">{{ $part }}</a>@endforeach
                </div>
            </div>
        </article>
    @endforeach
    <p hidden id="empty">Таких сессий нет. Измените запрос или выберите другой харнесс.</p>
</section>
<script>
    const query = document.getElementById('query'), source = document.getElementById('source');
    const entries = document.querySelectorAll('.entry');
    function filterSessions() {
        let count = 0;
        for (const row of entries) {
            const text = row.textContent + ' ' + row.dataset.id;
            row.hidden = (source.value && row.dataset.source !== source.value) || !text.toLowerCase().includes(query.value.trim().toLowerCase());
            if (!row.hidden) count++;
        }
        document.getElementById('count').textContent = 'Показано ' + count + ' из ' + entries.length;
        document.getElementById('empty').hidden = count > 0;
    }
    query.addEventListener('input', filterSessions);
    source.addEventListener('change', filterSessions);
    filterSessions();
</script>
@endsection
