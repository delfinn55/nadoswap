@extends('layouts.app')

@section('title', 'Nadoswap Test — Главная')

@push('styles')
<style>
    .home-card {
        max-width: 600px;
        margin: 56px auto;
        padding: 32px 36px;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(46, 52, 56, 0.04);
    }
    .home-card h1 {
        margin: 0 0 10px;
        font-size: 28px;
        line-height: 1.25;
    }
    .home-card p {
        margin: 0 0 24px;
        color: var(--muted);
        font-size: 16px;
    }
    .home-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 10px 18px;
        border-radius: 9px;
        background: var(--accent);
        color: #fffdf7;
        font-family: var(--font-serif);
        font-size: 15px;
        font-weight: 700;
        text-decoration: none;
        transition: background-color 0.15s ease;
    }
    .home-link:hover {
        background: var(--accent-hover);
        color: #fffdf7;
    }
</style>
@endpush

@section('content')
    <div class="home-card">
        <h1>Nadoswap — локальные снимки</h1>
        <p>Просмотр собранных данных каталога и карточек обменников без сетевых запросов.</p>
        <a class="home-link" href="{{ $navUrls['snapshots'] ?? route('snapshots.index') }}">Открыть таблицу обменников →</a>
    </div>
@endsection
