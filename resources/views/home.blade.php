@extends('layouts.app')

@section('title', 'Nadoswap — Главная')

@push('styles')
<style>
    .home-card {
        max-width: 560px;
        margin: 48px auto;
        padding: 28px;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 12px;
    }
    .home-card h1 {
        margin: 0 0 8px;
        font-size: 22px;
        font-weight: 650;
    }
    .home-card p {
        margin: 0 0 20px;
        color: var(--muted);
    }
    .home-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 10px 16px;
        border-radius: 8px;
        background: var(--accent);
        color: #ffffff;
        font-weight: 600;
        text-decoration: none;
    }
    .home-link:hover {
        opacity: 0.92;
    }
</style>
@endpush

@section('content')
    <div class="home-card">
        <h1>Nadoswap — локальные снимки</h1>
        <p>Просмотр собранных данных каталога и карточек обменников без сетевых запросов.</p>
        <a class="home-link" href="{{ route('snapshots.index') }}">Открыть таблицу обменников →</a>
    </div>
@endsection
