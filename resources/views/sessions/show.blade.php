@extends('layouts.app')
@section('title', $entry['title'].' · NadoSwap')
@include('sessions.styles')
@section('content')
<section class="research" id="start">
    <a href="{{ $navUrls['sessions'] ?? route('research.index') }}">← Все сессии</a>
    <div class="heading">
        <h1>{{ $entry['title'] }}</h1>
        @if($archive ?? false)<a class="download" href="{{ $archive }}" download>Скачать сессию ↓</a>@endif
    </div>
    <div class="meta">
        <span class="tag" data-source="{{ $entry['source'] }}">{{ $entry['source'] }}</span>
        <span>{{ date('d.m.Y', strtotime($entry['date'])) }}</span><span>{{ $entry['id'] }}</span>
    </div>
    @if($isStaticExport ?? false)
        <p class="desc">В архиве опубликованная переписка в форматах Markdown и JSONL.</p>
    @elseif($archive ?? false)
        <p class="desc">На странице показана подборка реплик. В ZIP находится полный исходный файл со служебными данными.</p>
    @endif
    <nav class="topics" aria-label="Темы диалога">
        @foreach($entry['parts'] as $n => $part)<a href="#part-{{ $n }}">{{ $part }}</a>@endforeach
    </nav>
    @php
        // Resolve references from the original workstation without changing the transcript files.
        $links = [
            'href="http://127.0.0.1:13088/"' => 'href="'.e($navUrls['home'] ?? route('home')).'"',
            'href="http://127.0.0.1:13088/multi-model-analysis"' => 'href="'.e($navUrls['multi_model_analysis'] ?? route('multi-model-analysis')).'"',
            'href="docs/knowledge/' => 'href="https://github.com/delfinn55/nadoswap/blob/main/docs/knowledge/',
            'href="resources/views/' => 'href="https://github.com/delfinn55/nadoswap/blob/main/resources/views/',
            '<a href="~/Downloads/NadoSwap/2.%20trustscore-analysis">NadoSwap</a>' => '<code>NadoSwap</code>',
        ];
    @endphp
    @foreach($messages as $message)
        @if($message['part'])<h2 class="chapter" id="part-{{ $message['number'] }}">{{ $message['part'] }}</h2>@endif
        <article class="bubble {{ $message['role'] }}">
            <div class="speaker">{{ $message['role'] === 'user' ? 'Пользователь' : $entry['source'] }}</div>
            @php
                $html = strtr(Illuminate\Support\Str::markdown($message['text'], ['html_input' => 'escape', 'allow_unsafe_links' => false]), $links);
                $html = preg_replace(
                    '~<a href="((?:https?:)?//(?!delfinn55\.github\.io/nadoswap(?:[/#?"]|$))[^"]*)"~i',
                    '<a href="$1" target="_blank" rel="noopener"',
                    $html,
                );
            @endphp
            {!! $html !!}
        </article>
    @endforeach
    <div class="heading"><a href="{{ $navUrls['sessions'] ?? route('research.index') }}">← Все сессии</a><a href="#start">К началу ↑</a></div>
</section>
@endsection
