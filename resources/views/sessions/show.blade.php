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
    @if($archive ?? false)<p class="desc">На странице показана подборка реплик. В ZIP находится полный исходный файл со служебными данными.</p>@endif
    <nav class="topics" aria-label="Темы диалога">
        @foreach($entry['parts'] as $n => $part)<a href="#part-{{ $n }}">{{ $part }}</a>@endforeach
    </nav>
    @foreach($messages as $message)
        @if($message['part'])<h2 class="chapter" id="part-{{ $message['number'] }}">{{ $message['part'] }}</h2>@endif
        <article class="bubble {{ $message['role'] }}">
            <div class="speaker">{{ $message['role'] === 'user' ? 'Пользователь' : $entry['source'] }}</div>
            {!! Illuminate\Support\Str::markdown($message['text'], ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}
        </article>
    @endforeach
    <div class="heading"><a href="{{ $navUrls['sessions'] ?? route('research.index') }}">← Все сессии</a><a href="#start">К началу ↑</a></div>
</section>
@endsection
