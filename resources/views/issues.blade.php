@extends('layouts.app')

@section('title', 'Nadoswap Test — Проблемы Nadoswap')

@php
    $assetsPrefix = $navUrls['assets_prefix'] ?? '/';
    $mobileExchangeImg = $assetsPrefix.'images/issues/mobile-exchange-widget.jpg';
    $mobileTrustImg = $assetsPrefix.'images/issues/mobile-trust-overview.jpg';
@endphp

@push('styles')
<style>
    .issues-page {
        max-width: 1120px;
        margin: 0 auto;
        font-size: 15.5px;
    }

    /* Hero */
    .issues-hero {
        padding: 28px 32px 26px;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 14px;
        box-shadow: 0 2px 14px rgba(46, 52, 56, 0.04);
    }
    .issues-eyebrow {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        font-family: var(--font-sans);
        font-size: 12.5px;
        font-weight: 600;
        color: var(--muted);
        letter-spacing: 0.02em;
        text-transform: uppercase;
    }
    .issues-hero h1 {
        margin: 10px 0 10px;
        font-size: 34px;
        line-height: 1.18;
    }
    .issues-lead {
        margin: 0 0 18px;
        max-width: 820px;
        font-size: 16.5px;
        color: var(--text);
        line-height: 1.55;
    }
    .decision-box {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 13px 16px;
        border-radius: 10px;
        background: var(--accent-soft);
        border: 1px solid var(--border-strong);
        font-size: 14.5px;
        line-height: 1.5;
    }
    .decision-box strong {
        color: var(--heading);
    }
    .decision-tag {
        flex-shrink: 0;
        padding: 2px 9px;
        border-radius: 6px;
        background: var(--accent);
        color: #fffdf7;
        font-family: var(--font-sans);
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        margin-top: 2px;
    }

    /* Priority KPI & Filter Bar */
    .summary-bar {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-top: 20px;
    }
    .filter-card {
        appearance: none;
        text-align: left;
        cursor: pointer;
        padding: 14px 16px;
        border-radius: 11px;
        border: 1.5px solid var(--border);
        background: var(--surface);
        font-family: inherit;
        transition: border-color 0.15s ease, transform 0.12s ease, box-shadow 0.15s ease;
    }
    .filter-card:hover {
        border-color: var(--border-strong);
        transform: translateY(-1px);
        box-shadow: 0 3px 10px rgba(46, 52, 56, 0.06);
    }
    .filter-card.is-active {
        border-color: var(--accent);
        box-shadow: 0 0 0 3px var(--accent-ring);
    }
    .filter-card--high.is-active {
        border-color: var(--neg-text);
        box-shadow: 0 0 0 3px rgba(140, 52, 43, 0.15);
    }
    .filter-card--medium.is-active {
        border-color: var(--warn-text);
        box-shadow: 0 0 0 3px rgba(134, 87, 24, 0.15);
    }
    .filter-card--low.is-active {
        border-color: var(--neu-text);
        box-shadow: 0 0 0 3px rgba(89, 84, 72, 0.15);
    }
    .filter-card__top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 4px;
    }
    .filter-card__num {
        font-family: var(--font-sans);
        font-size: 26px;
        font-weight: 800;
        line-height: 1.1;
        color: var(--heading);
    }
    .filter-card--high .filter-card__num { color: var(--neg-text); }
    .filter-card--medium .filter-card__num { color: var(--warn-text); }
    .filter-card--low .filter-card__num { color: var(--neu-text); }
    .filter-card__desc {
        font-family: var(--font-sans);
        font-size: 12.5px;
        line-height: 1.35;
        color: var(--muted);
    }

    /* Badges */
    .badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 9px;
        border-radius: 999px;
        font-family: var(--font-sans);
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .badge--high { background: var(--neg-bg); color: var(--neg-text); border: 1px solid #e4bdb6; }
    .badge--medium { background: var(--warn-bg); color: var(--warn-text); border: 1px solid #e3cb96; }
    .badge--low { background: var(--neu-bg); color: var(--neu-text); border: 1px solid var(--border-strong); }
    .badge--all { background: var(--accent-soft); color: var(--accent-hover); border: 1px solid var(--border-strong); }

    .surface-tag {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 6px;
        background: var(--surface-alt);
        border: 1px solid var(--border);
        font-family: var(--font-sans);
        font-size: 12px;
        font-weight: 500;
        color: var(--muted);
        white-space: nowrap;
    }

    /* Overview Matrix */
    .matrix-section {
        margin-top: 26px;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 14px;
        overflow: hidden;
    }
    .matrix-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 22px 12px;
        border-bottom: 1px solid var(--border);
        background: var(--surface-alt);
    }
    .matrix-header h2 {
        margin: 0;
        font-size: 19px;
    }
    .matrix-header span {
        font-family: var(--font-sans);
        font-size: 12.5px;
        color: var(--muted);
    }
    .matrix-wrap {
        overflow-x: auto;
    }
    .matrix-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }
    .matrix-table th {
        text-align: left;
        padding: 10px 14px;
        font-family: var(--font-sans);
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--muted);
        border-bottom: 1px solid var(--border);
        background: #faf5e8;
        white-space: nowrap;
    }
    .matrix-table td {
        padding: 10px 14px;
        border-bottom: 1px solid var(--border);
        vertical-align: top;
    }
    .matrix-table tbody tr:last-child td {
        border-bottom: none;
    }
    .matrix-table tbody tr:hover {
        background: var(--surface-hover);
    }
    .matrix-table a.matrix-link {
        font-weight: 700;
        color: var(--heading);
        text-decoration: none;
    }
    .matrix-table a.matrix-link:hover {
        color: var(--accent);
        text-decoration: underline;
    }
    .matrix-num {
        font-family: var(--font-mono);
        font-weight: 700;
        color: var(--muted);
        width: 36px;
    }
    .matrix-impact {
        color: var(--muted);
        font-family: var(--font-sans);
        font-size: 13px;
        line-height: 1.4;
    }

    /* Priority Group Sections */
    .priority-group {
        margin-top: 38px;
    }
    .priority-group__header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
        padding-bottom: 10px;
        border-bottom: 2px solid var(--border);
    }
    .priority-group__header h2 {
        margin: 0;
        font-size: 24px;
    }
    .priority-group__hint {
        font-family: var(--font-sans);
        font-size: 13.5px;
        color: var(--muted);
    }

    /* Issue Cards */
    .issue-list {
        display: flex;
        flex-direction: column;
        gap: 18px;
    }
    .issue-card {
        position: relative;
        background: var(--surface);
        border: 1px solid var(--border);
        border-left-width: 4px;
        border-radius: 12px;
        padding: 22px 24px 20px;
        box-shadow: 0 1px 6px rgba(46, 52, 56, 0.035);
        scroll-margin-top: 72px;
    }
    .issue-card--high { border-left-color: var(--neg-text); }
    .issue-card--medium { border-left-color: var(--warn-text); }
    .issue-card--low { border-left-color: var(--neu-text); }

    .issue-card__head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 10px;
        margin-bottom: 8px;
    }
    .issue-card__num {
        font-family: var(--font-mono);
        font-size: 13px;
        font-weight: 700;
        color: var(--muted);
    }
    .issue-card h3 {
        margin: 0 0 12px;
        font-size: 20px;
        line-height: 1.3;
    }
    .issue-card__summary {
        margin: 0 0 14px;
        color: var(--text);
        line-height: 1.55;
    }

    /* Side-by-side comparison */
    .compare-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
        margin: 12px 0 14px;
    }
    .compare-box {
        padding: 13px 15px;
        border-radius: 9px;
        border: 1px solid var(--border);
        background: var(--surface-alt);
        font-size: 14.5px;
        line-height: 1.5;
    }
    .compare-box--expected {
        background: #faf6eb;
        border-color: var(--border-strong);
    }
    .compare-box--actual {
        background: #fbf2ef;
        border-color: #e4c4bc;
    }
    .compare-box--solution {
        background: #f1f6ef;
        border-color: #c2d6bc;
    }
    .compare-box__label {
        display: block;
        margin-bottom: 6px;
        font-family: var(--font-sans);
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--muted);
    }
    .compare-box--actual .compare-box__label { color: var(--neg-text); }
    .compare-box--solution .compare-box__label { color: var(--pos-text); }

    .issue-points {
        margin: 8px 0 12px;
        padding-left: 20px;
    }
    .issue-points li {
        margin-bottom: 7px;
        line-height: 1.52;
    }
    .issue-points li:last-child {
        margin-bottom: 0;
    }

    /* Stat pills inside cards */
    .stat-row {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin: 10px 0 14px;
    }
    .stat-pill {
        display: inline-flex;
        align-items: baseline;
        gap: 6px;
        padding: 5px 11px;
        border-radius: 8px;
        background: var(--surface-alt);
        border: 1px solid var(--border);
        font-family: var(--font-sans);
        font-size: 13px;
        color: var(--text);
    }
    .stat-pill strong {
        font-family: var(--font-mono);
        font-size: 13.5px;
        color: var(--heading);
    }

    /* Verdict / Resolution footer inside card */
    .issue-verdict {
        margin-top: 12px;
        padding: 10px 14px;
        border-radius: 8px;
        background: var(--surface-alt);
        border: 1px solid var(--border);
        font-size: 14px;
        line-height: 1.5;
    }
    .issue-verdict strong {
        color: var(--heading);
    }

    .is-hidden {
        display: none !important;
    }

    /* Screenshot thumbnails */
    .shot-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 14px;
        margin: 14px 0 4px;
    }
    .shot-thumb {
        appearance: none;
        display: flex;
        flex-direction: column;
        padding: 0;
        text-align: left;
        cursor: zoom-in;
        background: var(--surface-alt);
        border: 1px solid var(--border-strong);
        border-radius: 10px;
        overflow: hidden;
        font-family: inherit;
        transition: border-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
    }
    .shot-thumb:hover {
        border-color: var(--accent);
        transform: translateY(-2px);
        box-shadow: 0 6px 18px rgba(46, 52, 56, 0.09);
    }
    .shot-thumb:focus-visible {
        outline: 3px solid var(--accent-ring);
        outline-offset: 2px;
    }
    .shot-thumb__frame {
        position: relative;
        width: 100%;
        aspect-ratio: 16 / 10;
        background: #ffffff;
        border-bottom: 1px solid var(--border);
        overflow: hidden;
    }
    .shot-thumb__frame img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 6px;
    }
    .shot-thumb__zoom {
        position: absolute;
        right: 10px;
        bottom: 10px;
        padding: 3px 9px;
        border-radius: 999px;
        background: rgba(38, 48, 54, 0.82);
        color: #fffdf7;
        font-family: var(--font-sans);
        font-size: 11.5px;
        font-weight: 600;
        letter-spacing: 0.02em;
    }
    .shot-thumb__cap {
        padding: 10px 13px 11px;
        font-family: var(--font-sans);
        font-size: 13px;
        line-height: 1.4;
        color: var(--text);
    }
    .shot-thumb__cap strong {
        display: block;
        margin-bottom: 2px;
        color: var(--heading);
        font-size: 13.5px;
    }

    /* Lightbox Popup */
    .mobile-comparison {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 235px), 1fr));
        gap: 14px;
    }
    .mobile-comparison .shot-thumb {
        display: grid;
        grid-template-rows: subgrid;
        grid-row: span 2;
        gap: 0;
        background: white;
    }
    .mobile-comparison .shot-thumb__cap {
        background: var(--surface-alt);
    }
    .mobile-comparison .shot-thumb__frame {
        aspect-ratio: auto;
        border: 0;
        padding-bottom: 36px;
    }
    .mobile-comparison .shot-thumb__frame img {
        height: auto;
        max-width: 400px;
        margin: auto;
    }
    .lightbox {
        position: fixed;
        inset: 0;
        z-index: 100;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px;
        background: rgba(24, 28, 31, 0.84);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
    }
    .lightbox[hidden] {
        display: none;
    }
    .lightbox__panel {
        position: relative;
        max-width: min(1080px, 94vw);
        max-height: 92vh;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 12px;
    }
    .lightbox__stage {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #ffffff;
        border-radius: 12px;
        padding: 10px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.45);
    }
    .lightbox__img {
        display: block;
        max-width: min(1020px, 88vw);
        max-height: 78vh;
        width: auto;
        height: auto;
        object-fit: contain;
        border-radius: 6px;
    }
    .lightbox__caption {
        max-width: 780px;
        text-align: center;
        font-family: var(--font-sans);
        font-size: 14px;
        line-height: 1.45;
        color: #f4eee0;
    }
    .lightbox__close {
        position: fixed;
        top: 18px;
        right: 22px;
        width: 40px;
        height: 40px;
        border: 1px solid rgba(255, 253, 247, 0.25);
        border-radius: 999px;
        background: rgba(38, 48, 54, 0.85);
        color: #fffdf7;
        font-family: var(--font-sans);
        font-size: 22px;
        line-height: 1;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .lightbox__close:hover {
        background: rgba(140, 90, 43, 0.95);
    }
    .lightbox__nav {
        position: fixed;
        top: 50%;
        transform: translateY(-50%);
        width: 42px;
        height: 42px;
        border: 1px solid rgba(255, 253, 247, 0.25);
        border-radius: 999px;
        background: rgba(38, 48, 54, 0.8);
        color: #fffdf7;
        font-family: var(--font-sans);
        font-size: 20px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .lightbox__nav:hover {
        background: rgba(140, 90, 43, 0.95);
    }
    .lightbox__nav--prev { left: 18px; }
    .lightbox__nav--next { right: 18px; }

    .gauge-control {
        display: grid;
        grid-template-columns: auto 1fr auto;
        align-items: center;
        gap: 8px 12px;
        margin-top: 18px;
        font-size: 14px;
    }
    .gauge-control label { grid-column: 1 / -1; }
    .gauge-control input {
        width: 100%;
        margin: 0;
        accent-color: #915015;
        cursor: pointer;
    }
    .gauge-comparison {
        --angle: 138.6deg;
        --tone: #00b774;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 154px), 1fr));
        gap: 10px;
        margin: 16px 0;
    }
    .gauge-example {
        padding: 14px 10px;
        border: 1px solid var(--border);
        border-radius: 10px;
        background: var(--surface-alt);
        text-align: center;
        font-size: 14px;
        line-height: 1.45;
    }
    .gauge-example small {
        display: block;
        color: var(--muted);
        font-size: 13px;
        margin-top: 6px;
    }
    .gauge-dial {
        position: relative;
        width: min(92%, 190px);
        aspect-ratio: 2;
        margin: 18px auto 10px;
        display: grid;
        align-items: end;
        font: bold clamp(20px, 4vw, 28px)/1 var(--font-mono);
        --arc: #ff0000, #ff612a 40.68deg, #bcd700 90deg, #0097ff 135deg, #00d53f 180deg;
    }
    .gauge-dial--solid {
        --arc: var(--tone) 0deg 180deg;
    }
    .gauge-dial--levels {
        --arc: #e45048 0deg 63deg, #f69340 63deg 126deg, #00b774 126deg 153deg, #00734b 153deg 180deg;
    }
    .gauge-dial::before {
        content: "";
        position: absolute;
        inset: 0;
        background: conic-gradient(from 270deg at 50% 100%, var(--arc));
        mask: radial-gradient(circle at 50% 100%, transparent 59%, black 59.5% 70%, transparent 70.7%);
    }
    .gauge-dial:not(.gauge-dial--levels)::before {
        background: conic-gradient(from 270deg at 50% 100%, transparent var(--angle), #deddd6 var(--angle)),
                    conic-gradient(from 270deg at 50% 100%, var(--arc));
    }
    .gauge-dial::after {
        content: "";
        position: absolute;
        left: calc(50% - 46% * cos(var(--angle)));
        bottom: calc(92% * sin(var(--angle)));
        transform: translate(-50%, 50%);
        width: 11%;
        aspect-ratio: 1;
        box-sizing: border-box;
        border: 2px solid #28282d;
        border-radius: 50%;
        background: white;
    }
    .shot-grid--single {
        grid-template-columns: minmax(0, 420px);
    }

    @media (max-width: 860px) {
        .summary-bar {
            grid-template-columns: repeat(2, 1fr);
        }
        .compare-grid,
        .shot-grid {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 560px) {
        .issues-hero {
            padding: 20px 18px;
        }
        .issues-hero h1 {
            font-size: 26px;
        }
        .issue-card {
            padding: 18px 16px;
        }
        .priority-group__header {
            flex-wrap: wrap;
        }
    }
    @media print {
        .topbar,
        .summary-bar {
            display: none !important;
        }
        .issue-card {
            break-inside: avoid;
            box-shadow: none;
        }
    }
</style>
@endpush

@section('content')
<div class="issues-page">
    <section class="issues-hero">
        <div class="issues-eyebrow">
            <span>Аудит nadoswap.com</span>
            <span>·</span>
            <span>26–27.12.2026</span>
            <span>·</span>
            <span>11 полных снимков (814 записей) + live-проверка</span>
        </div>
        <h1>Проблемы и расхождения на nadoswap.com</h1>
        <p class="issues-lead">
            Реестр из 15 подтверждённых проблем и расхождений между методикой TrustScore, публичным API, клиентским кодом, дизайном/вёрсткой и информационными страницами сайта. Все факты перепроверены по живым страницам, 39 JS-чанкам и снимкам каталога до <code>20261227-192556-xemvt4</code>.
        </p>
        <div class="decision-box">
            <span class="decision-tag">Эталон</span>
            <div>
                <strong>Главный источник по механике оценки:</strong>
                <a href="https://nadoswap.com/methodology" target="_blank" rel="noopener">/methodology</a>, версия <code>v1.4</code> (обновлена 06.10.2026). Описания на других страницах, которые с ней расходятся, считаются устаревшими.
            </div>
        </div>

        <div class="summary-bar" role="group" aria-label="Фильтр по приоритету">
            <button type="button" class="filter-card is-active" data-filter="all">
                <div class="filter-card__top">
                    <span class="filter-card__num">15</span>
                    <span class="badge badge--all">Все</span>
                </div>
                <div class="filter-card__desc">Полный список проверенных расхождений</div>
            </button>
            <button type="button" class="filter-card filter-card--high" data-filter="high">
                <div class="filter-card__top">
                    <span class="filter-card__num">5</span>
                    <span class="badge badge--high">High</span>
                </div>
                <div class="filter-card__desc">Утечка формулы API, ошибки расчёта AML/KYC и две модели оценки</div>
            </button>
            <button type="button" class="filter-card filter-card--medium" data-filter="medium">
                <div class="filter-card__top">
                    <span class="filter-card__num">5</span>
                    <span class="badge badge--medium">Medium</span>
                </div>
                <div class="filter-card__desc">Отзывы, 3 версии методики, плашки, SLA и мобильная вёрстка</div>
            </button>
            <button type="button" class="filter-card filter-card--low" data-filter="low">
                <div class="filter-card__top">
                    <span class="filter-card__num">5</span>
                    <span class="badge badge--low">Low</span>
                </div>
                <div class="filter-card__desc">UI-отличия, цвета шкалы, порядок <code>/rating</code>, закрытые веса и <code>/blog</code></div>
            </button>
        </div>
    </section>

    <section class="matrix-section" aria-label="Карта проблем">
        <div class="matrix-header">
            <h2>Карта проблем — быстрый обзор</h2>
            <span>Нажмите на название, чтобы перейти к деталям и доказательствам</span>
        </div>
        <div class="matrix-wrap">
            <table class="matrix-table">
                <thead>
                    <tr>
                        <th>№</th>
                        <th>Приоритет</th>
                        <th>Проблема</th>
                        <th>Поверхности</th>
                        <th>Ключевой факт</th>
                    </tr>
                </thead>
                <tbody>
                    <tr data-priority="high">
                        <td class="matrix-num">01</td>
                        <td><span class="badge badge--high">High</span></td>
                        <td><a class="matrix-link" href="#issue-1">Избыточная выгрузка в публичном API</a></td>
                        <td><span class="surface-tag">API / SSR</span></td>
                        <td class="matrix-impact">217–235 полей, 30/31 <code>canonical_signals</code> не нужны UI; формула восстановлена на 814/814</td>
                    </tr>
                    <tr data-priority="high">
                        <td class="matrix-num">02</td>
                        <td><span class="badge badge--high">High</span></td>
                        <td><a class="matrix-link" href="#issue-2">Плашка AML и данные для балла</a></td>
                        <td><span class="surface-tag">Карточка</span> <span class="surface-tag">TrustScore</span></td>
                        <td class="matrix-impact">У 5/5 <code>freeze</code> плашка молчит о заморозке; 5 исключений по <code>+4</code>; 19 флагов mismatch</td>
                    </tr>
                    <tr data-priority="high">
                        <td class="matrix-num">03</td>
                        <td><span class="badge badge--high">High</span></td>
                        <td><a class="matrix-link" href="#issue-3">«KYC обязателен» и вклад KYC в балл</a></td>
                        <td><span class="surface-tag">Карточка</span> <span class="surface-tag">TrustScore</span></td>
                        <td class="matrix-impact">Сдвиг ±4 балла у 3 обменников (<code>AlfaBit</code>, <code>CrystalMoney</code>, <code>XChainger</code>) + <code>ATM24</code></td>
                    </tr>
                    <tr data-priority="high">
                        <td class="matrix-num">04</td>
                        <td><span class="badge badge--high">High</span></td>
                        <td><a class="matrix-link" href="#issue-4">Правила <code>/methodology</code> (v1.4) vs веса (v1.3)</a></td>
                        <td><span class="surface-tag">/methodology</span> <span class="surface-tag">TrustScore</span></td>
                        <td class="matrix-impact">26 обменников получают <code>+12</code> за <code>manual_review + described</code> без твёрдого обещания</td>
                    </tr>
                    <tr data-priority="high">
                        <td class="matrix-num">05</td>
                        <td><span class="badge badge--high">High</span></td>
                        <td><a class="matrix-link" href="#issue-5">Две модели оценки на сайте</a></td>
                        <td><span class="surface-tag">/rating</span> <span class="surface-tag">/partners</span> <span class="surface-tag">/about</span></td>
                        <td class="matrix-impact">На <code>/rating</code> рядом стоят v1.4 и старая формула со «скоростью» и «блокчейном»</td>
                    </tr>
                    <tr data-priority="medium">
                        <td class="matrix-num">06</td>
                        <td><span class="badge badge--medium">Medium</span></td>
                        <td><a class="matrix-link" href="#issue-6">Отзывы и расхождение счётчиков</a></td>
                        <td><span class="surface-tag">FAQ / JSON-LD</span> <span class="surface-tag">Карточка</span></td>
                        <td class="matrix-impact">74/74 FAQ включают отзывы в TrustScore; на 71/74 счётчик шапки не совпадает с базой (9 прямых противоречий)</td>
                    </tr>
                    <tr data-priority="medium">
                        <td class="matrix-num">07</td>
                        <td><span class="badge badge--medium">Medium</span></td>
                        <td><a class="matrix-link" href="#issue-7">Три версии методики одновременно</a></td>
                        <td><span class="surface-tag">/methodology</span> <span class="surface-tag">JS</span> <span class="surface-tag">API</span></td>
                        <td class="matrix-impact">На сайте одновременно <code>v1.4</code>, дефолтная <code>v1.1</code> (74/74) и <code>v1.3</code> в <code>score_changes</code></td>
                    </tr>
                    <tr data-priority="medium">
                        <td class="matrix-num">08</td>
                        <td><span class="badge badge--medium">Medium</span></td>
                        <td><a class="matrix-link" href="#issue-8">Плашки в <code>/methodology</code> и на карточках</a></td>
                        <td><span class="surface-tag">/methodology</span> <span class="surface-tag">Карточка</span> <span class="surface-tag">Каталог</span></td>
                        <td class="matrix-impact">Нет отдельных плашек AML/KYC, «заморозки», «Возврат: не описан» и цветной комиссии</td>
                    </tr>
                    <tr data-priority="medium">
                        <td class="matrix-num">09</td>
                        <td><span class="badge badge--medium">Medium</span></td>
                        <td><a class="matrix-link" href="#issue-9">Жалобы на задержку выплаты и SLA</a></td>
                        <td><span class="surface-tag">/faq</span> <span class="surface-tag">Карточка</span></td>
                        <td class="matrix-impact">В <code>/faq</code> обещана кнопка «Написать отзыв» и SLA-таймер, но их нет ни в UI, ни в формуле</td>
                    </tr>
                    <tr data-priority="medium">
                        <td class="matrix-num">10</td>
                        <td><span class="badge badge--medium">Medium</span></td>
                        <td><a class="matrix-link" href="#issue-10">Проблемы с вёрсткой для мобильных</a></td>
                        <td><span class="surface-tag">Мобильный UI</span> <span class="surface-tag">Карточка</span></td>
                        <td class="matrix-impact">Обрезаются суммы, курс, город и описание TrustScore; маркер шкалы наезжает на цифру балла (2 скриншота)</td>
                    </tr>
                    <tr data-priority="low">
                        <td class="matrix-num">11</td>
                        <td><span class="badge badge--low">Low</span></td>
                        <td><a class="matrix-link" href="#issue-11">Мелкие расхождения в UI фронтенда</a></td>
                        <td><span class="surface-tag">D9JA2YpB.js</span> <span class="surface-tag">4_nC0-fV.js</span></td>
                        <td class="matrix-impact"><code>AlfaBit</code> (32 балла) оранжевый на своей странице вместо красного; разная обработка <code>0</code> и <code>null</code></td>
                    </tr>
                    <tr data-priority="low">
                        <td class="matrix-num">12</td>
                        <td><span class="badge badge--low">Low</span></td>
                        <td><a class="matrix-link" href="#issue-12">Несогласованная цветовая шкала в «Обзоре надёжности»</a></td>
                        <td><span class="surface-tag">TrustGauge</span> <span class="surface-tag">UX / дизайн</span></td>
                        <td class="matrix-impact">При балле <code>77</code> («Высокий») маркер в синей зоне <code>#0097FF</code>, слева остаётся яркий красный хвост, а зелёный почти не виден</td>
                    </tr>
                    <tr data-priority="low">
                        <td class="matrix-num">13</td>
                        <td><span class="badge badge--low">Low</span></td>
                        <td><a class="matrix-link" href="#issue-13">Порядок обменников на <code>/rating</code></a></td>
                        <td><span class="surface-tag">/rating</span> <span class="surface-tag">ByuE0mtb.js</span></td>
                        <td class="matrix-impact">Заявлено «по убыванию TrustScore», фактически скачок на 47→48 месте (42 → 73) без пояснения</td>
                    </tr>
                    <tr data-priority="low">
                        <td class="matrix-num">14</td>
                        <td><span class="badge badge--low">Low</span></td>
                        <td><a class="matrix-link" href="#issue-14">Не опубликованы веса и формула ранжирования</a></td>
                        <td><span class="surface-tag">/methodology</span></td>
                        <td class="matrix-impact">В документации нет весов и формулы выдачи; 6+ редких ветвей ни разу не наблюдались (0/814)</td>
                    </tr>
                    <tr data-priority="low">
                        <td class="matrix-num">15</td>
                        <td><span class="badge badge--low">Low</span></td>
                        <td><a class="matrix-link" href="#issue-15">Счётчики и описание TrustScore в <code>/blog</code></a></td>
                        <td><span class="surface-tag">/blog</span></td>
                        <td class="matrix-impact">В статье от 19.11.2026 указано «Возвраты (из 4)» и «Споры (из 2)», споры исключены из TrustScore</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    {{-- HIGH --}}
    <section class="priority-group" data-group="high">
        <div class="priority-group__header">
            <span class="badge badge--high">High · 5</span>
            <h2>Критические проблемы</h2>
            <span class="priority-group__hint">Утечка внутренней логики API, искажения расчёта TrustScore и прямые противоречия по рискам</span>
        </div>

        <div class="issue-list">
            {{-- #1 --}}
            <article class="issue-card issue-card--high" id="issue-1" data-priority="high">
                <div class="issue-card__head">
                    <span class="issue-card__num">#01</span>
                    <span class="badge badge--high">High</span>
                    <span class="surface-tag">Публичный API</span>
                    <span class="surface-tag">SSR __NUXT_DATA__</span>
                    <span class="surface-tag">Безопасность / архитектура</span>
                </div>
                <h3>Избыточная выгрузка данных в публичном API (утечка внутренней кухни и формулы TrustScore)</h3>
                <p class="issue-card__summary">
                    Публичные данные карточки обменника (встроенные в SSR <code>__NUXT_DATA__</code> без авторизации из <code>/api/v1/exchangers/catalog/{slug}</code> и <code>/api/v1/exchangers/{id}/signals</code>; в снимках — <code>profile.json</code> + <code>trust-signals.json</code>) отдают наружу на порядок больше данных, чем требуется интерфейсу, и позволяют без доступа к бэкенду восстановить формулу TrustScore.
                </p>

                <div class="stat-row">
                    <span class="stat-pill"><strong>10,9–29,0 КБ</strong> minified JSON (медиана 18,4 КБ; <code>onemoment</code> — 19,2 КБ)</span>
                    <span class="stat-pill"><strong>217–235</strong> статических листовых полей на карточку</span>
                    <span class="stat-pill"><strong>30 из 31</strong> полей <code>canonical_signals</code> не читаются UI</span>
                    <span class="stat-pill"><strong>814/814</strong> совпадений восстановленной формулы</span>
                </div>

                <div class="compare-grid">
                    <div class="compare-box compare-box--actual">
                        <span class="compare-box__label">Что лишнего отдаётся сейчас (подтверждено по 39 JS-чанкам)</span>
                        <ul class="issue-points">
                            <li><strong><code>canonical_signals</code> (31 поле) и дубли:</strong> 14 полей зеркалят <code>profile.json</code> (74/74), фронтенд читает только <code>canonical_signals.trust_score</code>. Из остальных 30 полей: 3 всегда <code>null</code> (<code>legal_address</code>, <code>support_silence_complaints_last_30d</code>, <code>user_satisfaction_rate</code>), 2 всегда <code>0</code> (<code>resolved_issues_count</code>, <code>unresolved_issues_count</code>), 3 поля скорости <code>null</code> у 71/74. Пустой <code>route_signals</code> (814/814) и неиспользуемый <code>policy_changes</code> (67/74, ~2,4 КБ minified, 0 обращений в JS).</li>
                            <li><strong>Служебные поля QA и парсера:</strong> <code>refund_info.aml_check.review_reasons</code> (<code>["refund_scenario_e_mismatch"]</code> у 19/74), <code>confidence</code> (<code>0.7</code>, <code>0.8</code>) и <code>expires_at</code> в 23 объектах <code>computed_signals</code>, заметки <code>score_changes[].note</code> (<code>manual_override</code>, <code>data_update</code>, <code>ratings:calculate-all (scheduled)</code>) и дамп <code>signal_changes</code> (13/71).</li>
                            <li><strong>Шпаргалка формулы:</strong> сырые признаки (<code>aml_outcome</code>, <code>aml_recover_path</code>, <code>kyc_mode</code>, <code>refund_aml_no_kyc</code>, <code>scenarios.A..F</code>) рядом с <code>score_changes</code>, где лежат <code>old_score</code>, <code>new_score</code> и точные веса в скобках (<code>(+18)</code>, <code>(−10)</code>, <code>(+8)</code>, <code>(±6)</code>, <code>(±4)</code>, <code>(±2)</code>) — 58/58 прямых переходов.</li>
                        </ul>
                    </div>
                    <div class="compare-box compare-box--solution">
                        <span class="compare-box__label">Рекомендуемый минимальный набор «только для рендера»</span>
                        <ul class="issue-points">
                            <li><strong>Шапка, CTA и каталог:</strong> метаданные (<code>name</code>, <code>slug</code>, <code>url</code>, <code>logo</code>, <code>domain_name</code>, <code>available</code>, <code>referral_url</code>, <code>city</code>, <code>city_slug</code>, <code>city_extra</code>, <code>has_license</code>, <code>summary</code>, <code>reviews_total</code>, готовая подпись споров), оценка (<code>trust_score</code>, <code>trust_tier</code>, <code>verdict</code>, <code>checked_at</code>, <code>methodology_version</code>), плашки (<code>refund_coverage</code> 0..6, готовые <code>{label, tone}</code> для чипа и 3 строк каталога).</li>
                            <li><strong>Обзор надёжности и таблица сигналов:</strong> 4 готовых под-счётчика и собранные строки (<code>criterion</code>, <code>detail</code>, <code>result</code>, <code>tone</code>, <code>source</code>, <code>checked_at</code>, <code>disputes</code>) — без <code>canonical_signals</code>, <code>computed_signals</code>, <code>confidence</code>, <code>expires_at</code> и <code>policy_changes</code> (с синхронным упрощением <code>TrustLayer</code> в <code>D9JA2YpB.js</code>).</li>
                            <li><strong>История и условия:</strong> точки графика <code>{date, score}</code> и список событий без <code>note</code>, <code>signal_changes</code> и весов в скобках; для <code>DirectionExchangerConditions</code> и <code>ExchangeConfirmModal</code> — только отображаемые строки + <code>evidence</code> и <code>policy_urls</code> без <code>review_reasons</code>.</li>
                        </ul>
                    </div>
                </div>
            </article>

            {{-- #2 --}}
            <article class="issue-card issue-card--high" id="issue-2" data-priority="high">
                <div class="issue-card__head">
                    <span class="issue-card__num">#02</span>
                    <span class="badge badge--high">High</span>
                    <span class="surface-tag">Карточка обменника</span>
                    <span class="surface-tag">BFmkijY2.js</span>
                    <span class="surface-tag">TrustScore</span>
                </div>
                <h3>Плашка AML и данные, по которым считается балл</h3>
                <p class="issue-card__summary">
                    Плашка в шапке карточки (и в таблице направлений, функция <code>M</code> в <code>BFmkijY2.js</code>) строится только по <code>refund_info.aml_check.code</code> и <code>chip_term</code>, а TrustScore — по отдельным полям <code>canonical_signals</code> (<code>aml_outcome</code>, <code>aml_recover_path</code>, <code>kyc_refund_aml_no_kyc</code>). Проверено на 74 карточках снимка <code>20261227-192556-xemvt4</code>.
                </p>

                <ul class="issue-points">
                    <li><strong>5 обменников с <code>aml_outcome = freeze</code> (<code>−14</code>):</strong> плашка в шапке о заморозке не говорит (в <code>BFmkijY2.js</code> такого кода нет, хотя в каталоге у всех 5 выводится «Могут заморозить средства»): 2 × «решает сервис» (<code>AlfaBit</code>, <code>Samurai Exchange</code>), 2 × «порядок возврата не описан» (<code>ATM24</code>, <code>Nimlab</code>), 1 × «вернут после документов за 7 дней» (<code>SapsanEx</code>).</li>
                    <li><strong>69 обменников с <code>aml_outcome = manual_review</code>:</strong> вклад <code>aml_outcome</code> одинаковый (<code>+4</code>), причём 68 из 69 дополнительно получают <code>+8</code> за <code>aml_recover_path = described</code> (кроме <code>Lemoon</code>), а плашки разные: 38 × «вернут…» (17 без документов, 21 после документов), 18 × «решает сервис», <strong>12 × «могут не вернуть»</strong> (все 12 получают <code>+12</code> за <code>manual_review + described</code>), 1 × «порядок возврата не описан».</li>
                    <li><strong>5 исключений «вернут без документов» vs бонус <code>kyc_refund_aml_no_kyc</code> (<code>+4</code>):</strong> 4 обменника показывают зелёную плашку <code>refund_no_docs</code>, но имеют <code>kyc_refund_aml_no_kyc = false/null</code> и не получают <code>+4</code> (<a href="https://nadoswap.com/catchange" target="_blank" rel="noopener">CatChange</a>, <a href="https://nadoswap.com/crystalmoney" target="_blank" rel="noopener">CrystalMoney</a>, <a href="https://nadoswap.com/metka" target="_blank" rel="noopener">Metka</a>, <a href="https://nadoswap.com/onemoment" target="_blank" rel="noopener">OneMoment</a>), а <a href="https://nadoswap.com/cyber-money" target="_blank" rel="noopener">CyberMoney</a> показывает «решает сервис» (<code>aml_no_docs = hold</code>), но получает <code>+4</code> (<code>kyc_refund_aml_no_kyc = true</code>).</li>
                    <li><strong>19 из 74 карточек с внутренним флагом конфликта:</strong> <code>refund_info.aml_check.review_reasons = ["refund_scenario_e_mismatch"]</code> — расхождение между сценарием <code>E</code> («после AML-проверки») и блоком <code>aml_check</code>.</li>
                </ul>

                <div class="issue-verdict">
                    <strong>Прямое противоречие внутри одной живой страницы — <a href="https://nadoswap.com/sapsanexcc" target="_blank" rel="noopener">SapsanEx</a>:</strong> в шапке и CTA-блоке — «вернут после документов за 7 дней», в таблице сигналов — «AML: заморозка средств — Да», а в FAQ (и JSON-LD <code>FAQPage</code>) — «При AML-проверке средства замораживаются, возврат после блокировки не предусмотрен».
                </div>
            </article>

            {{-- #3 --}}
            <article class="issue-card issue-card--high" id="issue-3" data-priority="high">
                <div class="issue-card__head">
                    <span class="issue-card__num">#03</span>
                    <span class="badge badge--high">High</span>
                    <span class="surface-tag">Карточка / Каталог</span>
                    <span class="surface-tag">TrustScore</span>
                </div>
                <h3>«KYC обязателен» и вклад KYC в балл</h3>
                <p class="issue-card__summary">
                    По <a href="https://nadoswap.com/methodology" target="_blank" rel="noopener">/methodology</a> обязательная верификация для всех снижает оценку, проверка по подозрению поднимает её, а отсутствие данных даёт <code>0</code>. Фактически (814/814 записей по 11 снимкам и переходы в <code>score_changes</code> у <code>cryptoxchange</code> <code>+2</code>, <code>crystalmoney</code> <code>+4</code>, <code>multixchange</code> <code>±4</code>) балл зависит только от <code>kyc_mode</code> (<code>optional</code> / <code>depends_on_amount</code> = <code>+2</code>, <code>required</code> = <code>−2</code>), тогда как таблица сигналов и <code>kyc_info.summary</code> читают <code>kyc_required_always</code>, а каталог и FAQ ставят «обязателен» при любом из двух полей.
                </p>

                <ul class="issue-points">
                    <li><strong>Завышение на 4 балла (<code>+2</code> вместо <code>−2</code>):</strong> у <a href="https://nadoswap.com/alfabitorg" target="_blank" rel="noopener">AlfaBit</a> (<code>32</code> вместо <code>28</code>) и <a href="https://nadoswap.com/crystalmoney" target="_blank" rel="noopener">CrystalMoney</a> (<code>68</code> вместо <code>64</code>) стоит <code>kyc_required_always = true</code> (в каталоге «KYC обязателен», в таблице «Обязателен», в FAQ «Верификация обязательна»), но <code>kyc_mode = optional</code> → получают <code>+2</code>. У CrystalMoney конфликт виден прямо на странице: рядом с «Требование KYC: Обязателен» в истории изменений записано <code>64 → 68</code> (<code>KYC: обязателен всем → по риску или сумме (+4)</code>).</li>
                    <li><strong>Обратный кейс — занижение на 4 балла (<code>−2</code> вместо <code>+2</code>):</strong> у <a href="https://nadoswap.com/xchaingerapp" target="_blank" rel="noopener">XChainger</a> (<code>60</code> вместо <code>64</code>) задано <code>kyc_required_always = false</code>, в таблице «При проверке», в <code>kyc_info.summary</code> — «KYC проводится на основе AML-риска», но <code>kyc_mode = required</code> → в каталоге/FAQ «KYC обязателен», а в балл идёт <code>−2</code>.</li>
                    <li><strong>Смежный случай «нет данных»:</strong> у <a href="https://nadoswap.com/atm24pro" target="_blank" rel="noopener">ATM24</a> (<code>38</code>) в таблице «Требование KYC: Не описан» и в <code>kyc_info.summary</code> «условия верификации в документах не описаны» (<code>no_kyc = false</code>, <code>triggers = null</code>), но выводится зелёная плашка «Без обязательного KYC», FAQ про проверку «при подозрительной операции» и <code>kyc_mode = optional</code> (<code>+2</code> вместо <code>0</code>).</li>
                </ul>
            </article>

            {{-- #4 --}}
            <article class="issue-card issue-card--high" id="issue-4" data-priority="high">
                <div class="issue-card__head">
                    <span class="issue-card__num">#04</span>
                    <span class="badge badge--high">High</span>
                    <span class="surface-tag">/methodology v1.4</span>
                    <span class="surface-tag">score_changes v1.3</span>
                </div>
                <h3>Качественные правила <code>/methodology</code> (v1.4) vs фактические веса <code>score_changes</code> (v1.3)</h3>

                <div class="compare-grid">
                    <div class="compare-box compare-box--expected">
                        <span class="compare-box__label">Заявлено в /methodology («Как считается оценка»)</span>
                        <ul class="issue-points">
                            <li><strong>Поднимают:</strong> твёрдое письменное обещание вернуть деньги при застревании на проверке, закрытые твёрдым «вернём» типовые ситуации и KYC по риску.</li>
                            <li><strong>Снижают:</strong> «заморозим» без объяснения дальнейшей судьбы средств, обязательный KYC для всех, прямое «не вернём» («особенно про застрявший на проверке платёж») и открытые споры.</li>
                            <li><strong>Не влияет (<code>0</code>):</strong> «усмотрение» и «нет данных». «Решает сервис» описано только в разделе плашек как нейтральная серая плашка.</li>
                        </ul>
                    </div>
                    <div class="compare-box compare-box--actual">
                        <span class="compare-box__label">Фактически в расчёте (814/814 записей, 11 снимков)</span>
                        <ul class="issue-points">
                            <li>В сценариях <code>A..F</code> статус <code>discretion</code> действительно даёт <code>0</code>, но отдельное поле <code>aml_outcome = manual_review</code> («решает сервис») даёт <strong><code>+4</code></strong> (подтверждено: <code>cryptoxchange</code> <code>+4</code>, <code>garantiya</code> <code>−14 → +4</code> = <code>+18</code>).</li>
                            <li>Крупные невыделенные плюсы: <code>aml_recover_path = described</code> (<strong><code>+8</code></strong>) и <code>kyc_refund_aml_no_kyc = true</code> (<strong><code>+4</code></strong>). В итоге <strong>26 из 74</strong> обменников получают <code>+12</code> за <code>manual_review + described</code> без твёрдого обещания возврата (<code>scenarios.E != firm</code>), и ещё 1 (<code>lemoonpl</code>) — <code>+4</code> при <code>unclear</code>.</li>
                            <li><code>aml_recover_path = denied</code> даёт <strong><code>0</code></strong> (как <code>unclear</code>), без доп. штрафа сверх <code>freeze (−14)</code>. Случай один (<a href="https://nadoswap.com/sapsanexcc" target="_blank" rel="noopener">SapsanEx</a>, 43 балла, <code>fee_max_pct = 15%</code>; статистически коллинеарно с 15%, но все прочие комиссии <code>0–90%</code> на 73 обменниках дают <code>0</code>).</li>
                        </ul>
                    </div>
                </div>
            </article>

            {{-- #5 --}}
            <article class="issue-card issue-card--high" id="issue-5" data-priority="high">
                <div class="issue-card__head">
                    <span class="issue-card__num">#05</span>
                    <span class="badge badge--high">High</span>
                    <span class="surface-tag">/rating</span>
                    <span class="surface-tag">/partners</span>
                    <span class="surface-tag">/about</span>
                </div>
                <h3>Две модели оценки на сайте</h3>

                <div class="compare-grid">
                    <div class="compare-box compare-box--expected">
                        <span class="compare-box__label">Актуальная модель (/methodology v1.4)</span>
                        <p style="margin:0;">TrustScore строится на письменных документах обменника и открытых спорах на внешних площадках. В выдаче учитываются <strong>курс и TrustScore</strong>. Скорости выплат, «завершаемости сделок» и блокчейна среди факторов нет.</p>
                    </div>
                    <div class="compare-box compare-box--actual">
                        <span class="compare-box__label">Устаревшая модель на ключевых страницах</span>
                        <ul class="issue-points">
                            <li><a href="https://nadoswap.com/rating" target="_blank" rel="noopener">/rating</a> (противоречие прямо внутри страницы): между актуальной шапкой и финальным дисклеймером v1.4 стоит старая формула <code>R = RateScore + TrustScore + SpeedScore</code>, где TrustScore определяется «Завершаемостью сделок», и заявление о записи обменов «на блокчейн».</li>
                            <li><code>/rating</code>, нижний блок «Почему нас выбирают?»: «Ранжируем по скорости и надёжности», «Отзывы только по ID сделки», «завершённые сделки в блокчейн-журнале», «Быстрое закрытие повышает рейтинг, игнор — снижает».</li>
                            <li><a href="https://nadoswap.com/partners" target="_blank" rel="noopener">/partners</a>: ранжирование по «скорости, завершенных обменов и качества поддержки», «on-chain журналу», «On-chain-прозрачность: рейтинг нельзя подкрутить» и «диспут-центр 24/7».</li>
                            <li><a href="https://nadoswap.com/about" target="_blank" rel="noopener">/about</a>: «реальный курс, надёжность и скорость», сбор данных о «скорости выплат», выбор «по курсу, доверию и скорости» (эта же фраза осталась в глобальном <code>og:image:alt</code>, даже на <code>/methodology</code>).</li>
                        </ul>
                    </div>
                </div>

                <div class="issue-verdict">
                    <strong>По решению устарели:</strong> старый блок с формулой и блок «Почему нас выбирают?» на <code>/rating</code>, описание на <code>/partners</code>, упоминания скорости на <code>/about</code> и в <code>og:image:alt</code>.
                </div>
            </article>
        </div>
    </section>

    {{-- MEDIUM --}}
    <section class="priority-group" data-group="medium">
        <div class="priority-group__header">
            <span class="badge badge--medium">Medium · 5</span>
            <h2>Существенные расхождения</h2>
            <span class="priority-group__hint">Противоречия в описании факторов, версиях методики, плашках, обещаниях SLA и мобильной вёрстке</span>
        </div>

        <div class="issue-list">
            {{-- #6 --}}
            <article class="issue-card issue-card--medium" id="issue-6" data-priority="medium">
                <div class="issue-card__head">
                    <span class="issue-card__num">#06</span>
                    <span class="badge badge--medium">Medium</span>
                    <span class="surface-tag">FAQ / JSON-LD</span>
                    <span class="surface-tag">Карточка</span>
                    <span class="surface-tag">/methodology</span>
                </div>
                <h3>Отзывы: противоречие формулировок и рассинхрон счётчиков</h3>

                <ul class="issue-points">
                    <li><strong>FAQ и JSON-LD <code>FAQPage</code> (74/74 карточек RU и EN):</strong> во всех карточках (снимки <code>20261227-145752-ymj5pg</code> и <code>20261227-192556-xemvt4</code>, включая <code>alfabitorg</code> и <code>/en/onemoment</code>) указано, что TrustScore — это «оценка надёжности Nadoswap по отзывам, возвратам, KYC/AML и спорам» с разбивкой «возвраты X из 6, KYC / AML Y из 6, отзывы Z из 4, качество сервиса W из 2». В «Обзоре надёжности» и таблице <code>#trust-sig-reviews</code> группа «Отзывы: Z из 4» объединяет 3 невлияющих признака отзывов с влияющими «Нерешёнными спорами».</li>
                    <li><strong><code>/methodology</code> и фактический расчёт:</strong> отзывов среди факторов TrustScore нет — они упомянуты только в условии плашки «Лучший курс» («с 30 и более отзывами»). По всем 11 полным снимкам (814 записей и 750 <code>score_changes</code>) поля отзывов (<code>negative_reviews_*</code>, <code>total_reviews_count</code>, <code>total_reviews_last_30d</code>) на <code>trust_score</code> не влияют (0 расхождений с формулой без отзывов). Подвал сайта (в т. ч. на <code>/methodology</code>) также пишет: «Мы анализируем отзывы, споры, политику возвратов и другие сигналы…».</li>
                    <li><strong>Рассинхрон счётчиков отзывов на одной странице (71/74 карточек):</strong> отображаемый в шапке, CTA и FAQ <code>reviews_total</code> расходится с <code>canonical_signals.total_reviews_count</code> на 71 из 74 карточек (на 69 больше, на 2 меньше, совпадение лишь на 3). Поскольку <code>min_reviews_100</code> считается по <code>total_reviews_count</code>, на <strong>9 из 74 карточек</strong> возникает прямое противоречие: в шапке указано от 575 до 16 404 отзывов (например, у <a href="https://nadoswap.com/cripthub" target="_blank" rel="noopener">CriptHub</a> — «16404 отзыва» при <code>total_reviews_count = 95</code>), а в таблице сигналов ниже — «Минимум 100 отзывов: Нет».</li>
                </ul>

                <div class="issue-verdict">
                    <strong>По решению:</strong> описание TrustScore в FAQ/JSON-LD карточек устарело; дополнительно требуется синхронизировать источник счётчика отзывов между шапкой (<code>reviews_total</code>) и <code>canonical_signals.total_reviews_count</code>.
                </div>
            </article>

            {{-- #7 --}}
            <article class="issue-card issue-card--medium" id="issue-7" data-priority="medium">
                <div class="issue-card__head">
                    <span class="issue-card__num">#07</span>
                    <span class="badge badge--medium">Medium</span>
                    <span class="surface-tag">/methodology</span>
                    <span class="surface-tag">D9JA2YpB.js</span>
                    <span class="surface-tag">score_changes</span>
                </div>
                <h3>Три версии методики одновременно (<code>v1.4</code> / <code>v1.1</code> / <code>v1.3</code>)</h3>

                <div class="stat-row">
                    <span class="stat-pill"><strong>v1.4</strong> на <code>/methodology</code> (06.10.2026)</span>
                    <span class="stat-pill"><strong>v1.1</strong> в 74/74 карточках (<code>.xts__meta</code>)</span>
                    <span class="stat-pill"><strong>v1.3</strong> во всех <code>score_changes</code> (28.11–26.12.2026)</span>
                </div>

                <ul class="issue-points">
                    <li><strong><code>/methodology</code>:</strong> <code>v1.4</code> (обновлена 06.10.2026; в EN — <code>v1.4 · updated Oct 6, 2026</code>).</li>
                    <li><strong>Карточки обменников:</strong> «Методика v1.1» в блоке Trust Signals (<code>.xts__meta</code>) на всех 74/74 карточках снимка <code>20261227-192556-xemvt4</code> и во всех 11 полных снимках (в EN — <code>Methodology v1.1</code>). Это значение по умолчанию в коде (<code>methodologyVersion: {default: "v1.1"}</code> в <code>D9JA2YpB.js</code>): при вызове <code>ExchangerTrustSignalsTable</code> из <code>TrustLayer</code> проп не передаётся.</li>
                    <li><strong>История <code>score_changes</code>:</strong> во всех 59 записях сохранённого журнала (<code>2. trustscore-analysis/source/journal.json</code>) и во всех 68 записях снимка <code>20261227-192556-xemvt4</code> стоит <code>methodology_version: "v1.3"</code> (включая начисление <code>+4</code> у <a href="https://nadoswap.com/cryptoxchange" target="_blank" rel="noopener">CryptoXchange</a> 08.12.2026), хотя даты записей (28.11–26.12.2026 UTC) позже выхода <code>v1.4</code>.</li>
                </ul>

                <div class="issue-verdict">
                    <strong>По решению:</strong> актуальна <code>v1.4</code>, однако проверка <strong>814 записей по 11 полным снимкам</strong> (11 × 74 обменника) показывает 100% совпадение текущих <code>trust_score</code> с весами из <code>score_changes</code> (<code>v1.3</code>).
                </div>
            </article>

            {{-- #8 --}}
            <article class="issue-card issue-card--medium" id="issue-8" data-priority="medium">
                <div class="issue-card__head">
                    <span class="issue-card__num">#08</span>
                    <span class="badge badge--medium">Medium</span>
                    <span class="surface-tag">/methodology</span>
                    <span class="surface-tag">BFmkijY2.js</span>
                    <span class="surface-tag">Каталог</span>
                </div>
                <h3>Плашки в <code>/methodology</code> и на карточках</h3>

                <div class="compare-grid">
                    <div class="compare-box compare-box--expected">
                        <span class="compare-box__label">Описано в /methodology («Плашки на карточке»)</span>
                        <ul class="issue-points">
                            <li>Отдельные плашки «Проверка AML» (зелёная «вернут» / серая «решает сервис» / красная «заморозка» / нет плашки) и «KYC» (5 вариантов).</li>
                            <li>Разделение «Возврат: X из 6» и «Возврат: не описан» (подчёркнуто, что «0 из 6» и «не описан» — разные статусы).</li>
                            <li>В раскрытой карточке — цветная «Комиссия при возврате» (зелёная «Без удержания», от 20% — красная зона).</li>
                        </ul>
                        <p style="margin:8px 0 0; font-size:13.5px; color:var(--muted);">Старые ключи остались в словаре <code>xbzeENFZ.js</code> (<code>exchange.table.signals.chips.*</code>), но не используются.</p>
                    </div>
                    <div class="compare-box compare-box--actual">
                        <span class="compare-box__label">Фактически в UI (74/74 карточек + направления)</span>
                        <ul class="issue-points">
                            <li>В шапке, CTA и карточках направлений (<code>BFmkijY2.js</code>; 31/31 на <code>/obmen-tether-trc20-na-btc</code>) — одна общая плашка «Проверка KYC и AML: …» с 5 значениями (<code>ts3.chips</code>): «вернут без документов» (зелёная, 17), «вернут после документов» (серая, 22), «решает сервис» (серая, 20), «могут не вернуть» (оранжевая, 12), «порядок возврата не описан» (серая, 3). «Заморозки» и красного статуса нет.</li>
                            <li>«Возврат: не описан» на карточке нет — даже у <code>xchaingerapp</code> и <code>lemoonpl</code> (все 6 сценариев <code>not_covered</code>) стоит «Возврат: 0 из 6». В раскрытой карточке направления вместо цветной комиссии — обычная текстовая строка «Удержание».</li>
                            <li>В каталоге и «Похожих обменниках» (<code>CwQWRun5.js</code>) строки «KYC» и «Проверка AML» отдельные, но с другими подписями («На усмотрение сервиса», «Могут заморозить средства», «KYC при крупных суммах»).</li>
                        </ul>
                    </div>
                </div>
            </article>

            {{-- #9 --}}
            <article class="issue-card issue-card--medium" id="issue-9" data-priority="medium">
                <div class="issue-card__head">
                    <span class="issue-card__num">#09</span>
                    <span class="badge badge--medium">Medium</span>
                    <span class="surface-tag">/faq</span>
                    <span class="surface-tag">Карточка</span>
                    <span class="surface-tag">TrustScore</span>
                </div>
                <h3>Жалобы на задержку выплаты и несуществующий SLA-таймер</h3>

                <div class="compare-grid">
                    <div class="compare-box compare-box--expected">
                        <span class="compare-box__label">Обещано в /faq (RU и EN, включая JSON-LD)</span>
                        <p style="margin:0;">На вопрос «Что если обменник „пропал“ или задерживает выплату?» указано: <em>«Нажмите „Написать отзыв“ в карточке обменника. Мы уведомим обменник, зафиксируем SLA‑таймер и эскалируем при нарушении. Это напрямую влияет на его рейтинг и видимость.»</em></p>
                    </div>
                    <div class="compare-box compare-box--actual">
                        <span class="compare-box__label">Фактически на сайте и в данных (20261227-192556-xemvt4)</span>
                        <ul class="issue-points">
                            <li>Кнопки «Написать отзыв» и SLA-механики на карточках и в 39 JS-чанках нет; в <code>/methodology</code> учитываются только открытые споры на внешних площадках.</li>
                            <li><code>resolved_issues_count = 0</code> и <code>unresolved_issues_count = 0</code> у всех 74/74; в <code>score_changes</code> (68 записей) все 40 споровых изменений приходят только с BestChange.</li>
                            <li>У единственного обменника с <code>delay_complaints_last_30d = 1</code> (<a href="https://nadoswap.com/alfabitorg" target="_blank" rel="noopener">AlfaBit</a>) балл без спора (<code>38</code>) равен обменникам с <code>0</code>/<code>null</code> жалоб (<code>atm24pro</code>, <code>nimlabeu</code>). Единственный эффект — снижение UI-счётчика «Качество сервиса» с <code>1 из 2</code> до <code>0 из 2</code> (источник <code>Reviews scan</code>).</li>
                        </ul>
                    </div>
                </div>

                <div class="issue-verdict">
                    <strong>По решению устарело:</strong> описание в <a href="https://nadoswap.com/faq" target="_blank" rel="noopener">/faq</a>.
                </div>
            </article>

            {{-- #10 --}}
            <article class="issue-card issue-card--medium" id="issue-10" data-priority="medium">
                <div class="issue-card__head">
                    <span class="issue-card__num">#10</span>
                    <span class="badge badge--medium">Medium</span>
                    <span class="surface-tag">Мобильная вёрстка</span>
                    <span class="surface-tag">Страница обменника</span>
                </div>
                <h3>Проблемы с вёрсткой для мобильных на странице обменника</h3>
                <p class="issue-card__summary">
                    На узких экранах на странице обменника (пример — <a href="https://nadoswap.com/onemoment" target="_blank" rel="noopener">OneMoment</a>) ключевые блоки не перестраиваются адаптивно: обрезаются суммы, курс, город и описание надёжности, а элементы шкалы TrustScore наезжают друг на друга.
                </p>

                <ul class="issue-points">
                    <li><strong>Виджет обмена («Онлайн / Наличные»):</strong> три колонки («Отдаю», «Получаю», «Локация») сжимаются в одну строку вместо переноса — обрезаются введённые суммы (<code>700.0…</code>, <code>60103…</code>), строки курса (<code>1 USDTTRC20 ≈</code>, <code>1 CASHRUB ≈ 0…</code>) и название города (<code>Мо…</code>), а селекторы валют выходят за комфортные отступы.</li>
                    <li><strong>Блок «Обзор надёжности»:</strong> левая карточка со шкалой <code>TrustGauge</code> не вмещает контент рядом с правой колонкой счётчиков — маркер на дуге наезжает прямо на цифру <code>77</code>, а текст описания под вердиктом «Высокий уровень доверия» обрезается по правому краю (<code>…при неверной</code>, <code>…техническ</code>, <code>…и по</code>).</li>
                </ul>

                @foreach ([
                    [
                        'title' => 'Виджет обмена «Наличные»',
                        'current' => $mobileExchangeImg,
                        'proposal' => $assetsPrefix.'images/issues/mobile-exchange-proposal.svg',
                        'problem' => 'Суммы, курс и город обрезаны справа.',
                        'solution' => 'Поля идут друг под другом. Суммы, курс и город приведены для примера.',
                    ],
                    [
                        'title' => 'Обзор надёжности OneMoment',
                        'current' => $mobileTrustImg,
                        'proposal' => $assetsPrefix.'images/issues/mobile-trust-proposal.svg',
                        'problem' => 'Маркер наезжает на «77», описание обрезано справа.',
                        'solution' => 'Балл по центру дуги. Описание занимает всю ширину, счётчики перенесены под него.',
                    ],
                ] as $example)
                    <h4>{{ $example['title'] }}</h4>
                    <div class="mobile-comparison">
                        @foreach (['current' => 'Сейчас', 'proposal' => 'Предлагаемый макет'] as $key => $label)
                            @php($detail = $example[$key === 'current' ? 'problem' : 'solution'])
                            <button type="button" class="shot-thumb"
                                data-lightbox-src="{{ $example[$key] }}"
                                data-lightbox-caption="{{ $example['title'] }} · {{ $label }}. {{ $detail }}">
                                <span class="shot-thumb__cap">
                                    <strong>{{ $label }}</strong>
                                    {{ $detail }}
                                </span>
                                <span class="shot-thumb__frame">
                                    <img src="{{ $example[$key] }}" alt="{{ $example['title'] }} — {{ $label }}" loading="lazy">
                                    <span class="shot-thumb__zoom">Увеличить ↗</span>
                                </span>
                            </button>
                        @endforeach
                    </div>
                @endforeach
            </article>
        </div>
    </section>

    {{-- LOW --}}
    <section class="priority-group" data-group="low">
        <div class="priority-group__header">
            <span class="badge badge--low">Low · 5</span>
            <h2>Минорные расхождения и пробелы</h2>
            <span class="priority-group__hint">Латентные или локальные UI-отличия, цвета шкалы, сортировка списка, пробелы документации и устаревший блог</span>
        </div>

        <div class="issue-list">
            {{-- #11 --}}
            <article class="issue-card issue-card--low" id="issue-11" data-priority="low">
                <div class="issue-card__head">
                    <span class="issue-card__num">#11</span>
                    <span class="badge badge--low">Low</span>
                    <span class="surface-tag">D9JA2YpB.js</span>
                    <span class="surface-tag">4_nC0-fV.js</span>
                </div>
                <h3>Мелкие расхождения в UI фронтенда (<code>D9JA2YpB.js</code> vs <code>4_nC0-fV.js</code>)</h3>
                <ul class="issue-points">
                    <li><strong>Красная зона в <code>/methodology</code>:</strong> всё ниже 35 — красная зона («такие обменники мы отдельно помечаем»).</li>
                    <li><strong><code>D9JA2YpB.js</code> (страница обменника):</strong> значение <code>0</code> получает подпись «Недостаточно данных» (<code>o &gt; 0 ? "Низкий уровень доверия" : "Недостаточно данных"</code>), а все три цветных виджета TrustScore — <code>ExchangerPageHeader</code>, <code>ExchangerCtaCard</code> и <code>TrustScoreChart</code> — используют только 2 цвета (<code>&gt;= 70</code> зелёный <code>#00b774</code>, <code>&lt; 70</code> оранжевый <code>#ff652b</code>; красного <code>#f01d2b</code> в чанке нет).</li>
                    <li><strong><code>4_nC0-fV.js</code> (направления):</strong> <code>DirectionExchangerCard</code>, <code>DirectionRateComparison</code> и сайдбар используют 3 цвета — число <code>0</code> попадает в красную зону (<code>#f01d2b</code>), серый (<code>rgba(0,0,0,0.5)</code>) применяется только при отсутствии числа (<code>null</code> / <code>typeof !== "number"</code>).</li>
                    <li><strong>Запасной процент при <code>null</code> (установлено по коду <code>li()</code> в <code>D9JA2YpB.js</code>):</strong> при <code>trust_score = null</code> и непустом <code>computed_signals</code> вместо «Недостаточно данных» выводится <code>Math.round(E.score / E.total * 100)</code> (доля сигналов <code>"true"</code> в 8 группах без <code>on_exnode</code>/<code>on_both_sources</code>), выглядящий как TrustScore, а в шапке и CTA — оранжевый «—». В 11 снимках карточек с <code>null</code> нет (0/74).</li>
                    <li><strong>Видимый эффект на проде:</strong> единственный обменник красной зоны — <a href="https://nadoswap.com/alfabitorg" target="_blank" rel="noopener">AlfaBit</a> (32 балла) — на своей странице отображается оранжевым в шапке, CTA и графике, хотя в каталоге, на <code>/rating</code> и в направлениях он красный.</li>
                </ul>
            </article>

            {{-- #12 --}}
            <article class="issue-card issue-card--low" id="issue-12" data-priority="low">
                <div class="issue-card__head">
                    <span class="issue-card__num">#12</span>
                    <span class="badge badge--low">Low</span>
                    <span class="surface-tag">TrustGauge</span>
                    <span class="surface-tag">D9JA2YpB.js</span>
                    <span class="surface-tag">UX / дизайн цвета</span>
                </div>
                <h3>Несогласованная цветовая шкала в блоке «Обзор надёжности» (<code>TrustGauge</code>)</h3>
                <p class="issue-card__summary">
                    Шкала <code>TrustGauge</code> в блоке «Обзор надёжности» использует фиксированный 5-цветный градиент от <code>0</code> до <code>100</code>, который не совпадает с порогами уровней доверия Nadoswap (<code>35 / 70 / 85</code>) и визуально создаёт тревожное впечатление даже у обменников с высоким рейтингом (например, <a href="https://nadoswap.com/onemoment" target="_blank" rel="noopener">OneMoment</a>, 77 баллов — 6-е место в каталоге).
                </p>

                <div class="gauge-control">
                    <label for="gauge-score">Пример TrustScore · <strong><output for="gauge-score">77</output> из 100</strong></label>
                    <span>0</span>
                    <input id="gauge-score" type="range" min="0" max="100" step="1" value="77">
                    <span>100</span>
                </div>
                <div class="gauge-comparison" role="group" aria-label="Сравнение шкал TrustScore">
                    <div class="gauge-example">
                        <strong>Сейчас</strong>
                        <div class="gauge-dial">77</div>
                        Градиент
                        <small>Цвет плавно меняется без привязки к порогам доверия.</small>
                    </div>
                    <div class="gauge-example">
                        <strong>Вариант 1</strong>
                        <div class="gauge-dial gauge-dial--solid">77</div>
                        Один цвет
                        <small>Вся активная дуга меняет цвет вместе с уровнем доверия.</small>
                    </div>
                    <div class="gauge-example">
                        <strong>Вариант 2</strong>
                        <div class="gauge-dial gauge-dial--levels">77</div>
                        Цветовые зоны
                        <small>Маркер показывает положение балла относительно порогов 35, 70 и 85.</small>
                    </div>
                </div>

                <ul class="issue-points">
                    <li><strong>Противоречие собственной палитре уровней:</strong> по <code>/methodology</code> и шапке карточки <code>70–84</code> — зелёная зона («Высокий уровень доверия», <code>#00b774</code>). На шкале <code>TrustGauge</code> в точке <code>77</code> дуга окрашена в <strong>сине-голубой (<code>#0097FF</code>)</strong>, которого нет в легенде уровней, а чистый зелёный (<code>#00D53F</code>) начинается только у <code>100</code> (при фактическом потолке формулы <code>81</code>).</li>
                    <li><strong>Неисчезающий «красный хвост»:</strong> поскольку активная дуга всегда закрашивается от <code>0</code> до текущего балла, самая яркая красно-оранжевая треть (<code>0–35</code>) постоянно остаётся на экране слева даже у лидеров каталога, а зелёный участок на <code>77</code> почти не виден.</li>
                    <li><strong>Усиление тревожности правым блоком:</strong> рядом на том же экране счётчики <code>KYC / AML: 3 из 6</code> и <code>Качество сервиса: 1 из 2</code> (фактический максимум в каталоге) подсвечены тёплым красновато-оранжевым фоном, усиливая диссонанс с вердиктом «Высокий уровень доверия».</li>
                </ul>

                <div class="shot-grid shot-grid--single">
                    <button
                        type="button"
                        class="shot-thumb"
                        data-lightbox-src="{{ $mobileTrustImg }}"
                        data-lightbox-caption="Блок «Обзор надёжности OneMoment» (балл 77): слева на дуге доминирует красно-оранжевый сегмент, маркер на 77 стоит в синей зоне (#0097FF), а зелёный почти не виден."
                    >
                        <span class="shot-thumb__frame">
                            <img src="{{ $mobileTrustImg }}" alt="Цветовая шкала TrustGauge при балле 77 в блоке Обзор надёжности" loading="lazy">
                            <span class="shot-thumb__zoom">Увеличить ↗</span>
                        </span>
                        <span class="shot-thumb__cap">
                            <strong>Пример: OneMoment (77 баллов)</strong>
                            Высокий уровень доверия, но на шкале красный хвост и синий цвет на 77
                        </span>
                    </button>
                </div>

                <div class="issue-verdict">
                    <strong>Рекомендация:</strong> красить активную дугу одним цветом текущего уровня (<code>&lt; 35</code> красный, <code>35–69</code> оранжевый, <code>70+</code> зелёный) либо привязать границы цветовых зон к реальным порогам методики (<code>35 / 70 / 85</code>) без постороннего синего <code>#0097FF</code>.
                </div>
            </article>

            {{-- #13 --}}
            <article class="issue-card issue-card--low" id="issue-13" data-priority="low">
                <div class="issue-card__head">
                    <span class="issue-card__num">#13</span>
                    <span class="badge badge--low">Low</span>
                    <span class="surface-tag">/rating</span>
                    <span class="surface-tag">ByuE0mtb.js</span>
                </div>
                <h3>Порядок обменников на <code>/rating</code></h3>
                <div class="compare-grid">
                    <div class="compare-box compare-box--expected">
                        <span class="compare-box__label">Заявлено на /rating (и /en/rating)</span>
                        <p style="margin:0;">«Обменники расположены по убыванию TrustScore.»</p>
                    </div>
                    <div class="compare-box compare-box--actual">
                        <span class="compare-box__label">Фактически на live /rating и в снимках</span>
                        <p style="margin:0;">Список разбит на две группы: сначала доступные (<code>available = true</code>), затем временно недоступные (<code>available = false</code>), и только внутри групп — по убыванию балла. Граница динамическая (в 11 снимках — от <code>47/27</code> до <code>50/24</code>): в снимке <code>20261227-192556-xemvt4</code> и на live — на 47-м месте <strong>Samurai Exchange (42)</strong>, на 48-м — <strong>GetBit (73)</strong> (47 доступных / 27 недоступных).</p>
                    </div>
                </div>
                <div class="issue-verdict">
                    <strong>Причина в коде:</strong> <code>RatingExchangersList</code> (<code>/_nuxt/ByuE0mtb.js</code>) берёт готовый порядок <code>getCatalog</code> (как в <code>/exchangers</code>), не пересортировывает его по <code>trust_score</code> и не отображает статус <code>available</code> — на <code>/rating</code> нет ни пояснения, ни бейджа «Временно недоступен».
                </div>
            </article>

            {{-- #14 --}}
            <article class="issue-card issue-card--low" id="issue-14" data-priority="low">
                <div class="issue-card__head">
                    <span class="issue-card__num">#14</span>
                    <span class="badge badge--low">Low</span>
                    <span class="surface-tag">/methodology</span>
                    <span class="surface-tag">Документация</span>
                </div>
                <h3>Не опубликованы веса и формула ранжирования</h3>
                <p class="issue-card__summary">
                    Это пробел в документации <a href="https://nadoswap.com/methodology" target="_blank" rel="noopener">/methodology</a> (v1.4), а не противоречие между страницами: опубликованы только стартовые 50 баллов, качественное направление факторов и границы уровней (<code>35</code>, <code>70</code>, <code>85</code>).
                </p>
                <ul class="issue-points">
                    <li>Большая часть весов (<code>v1.3</code>) сейчас фактически раскрывается побочно через утечку API <code>score_changes</code> (см. <a href="#issue-1">п. 1</a>) и подтверждается на <strong>814/814</strong> записях по 11 полным снимкам (и 58/58 прямых переходах). После закрытия утечки из п. 1 веса без публикации на <code>/methodology</code> перестанут быть видны снаружи.</li>
                    <li>Остаются неизвестными (не опубликованы и ни разу не встречаются в 74 обменниках за все 11 снимков, <code>0/814</code>): сценарий <code>D</code> («изменение курса») со статусом <code>firm</code>, статус <code>refusal</code> и <code>explicit_refusal = true</code>, <code>aml_outcome = refund</code>, <code>no_kyc = true</code> (<code>kyc_mode = none</code>), <code>kyc_refund_standard_no_kyc = true</code>, штраф при <code>≥ 3</code> открытых спорах, а также формула сортировки выдачи (соотношение курса и TrustScore).</li>
                </ul>
            </article>

            {{-- #15 --}}
            <article class="issue-card issue-card--low" id="issue-15" data-priority="low">
                <div class="issue-card__head">
                    <span class="issue-card__num">#15</span>
                    <span class="badge badge--low">Low</span>
                    <span class="surface-tag">/blog</span>
                </div>
                <h3>Счётчики и описание TrustScore в <code>/blog</code></h3>
                <ul class="issue-points">
                    <li>В статье <a href="https://nadoswap.com/blog/nadyozhnye-obmenniki-kriptovalyut" target="_blank" rel="noopener">/blog/nadyozhnye-obmenniki-kriptovalyut</a> (обновлена 19.11.2026 — позже <code>/methodology</code> v1.4) перечислены счётчики «Возвраты (из 4)», «KYC / AML (из 6)», «Отзывы (из 4)», «Споры (из 2)». На карточках (74/74 в <code>20261227-192556-xemvt4</code>) у первого счётчика знаменатель <strong>6</strong> («Возвраты X из 6»), а четвёртый называется <strong>«Качество сервиса W из 2»</strong> (якорь <code>#trust-sig-disputes</code>) и строится по <code>Reviews scan</code>, а не по документам обменника, как утверждается в статье. В <code>/methodology</code> описан только «Возврат: X из 6».</li>
                    <li>В <a href="https://nadoswap.com/blog/kak-vybrat-nadezhny-obmennik-2025" target="_blank" rel="noopener">/blog/kak-vybrat-nadezhny-obmennik-2025</a> (обновлена 06.08.2026) и <code>/blog/nadyozhnye-obmenniki-kriptovalyut</code> TrustScore описан как оценка только по документам («нет цитаты, нет ни плюса, ни минуса»), а открытые споры отнесены к внешним данным без упоминания их влияния на балл — хотя по <code>/methodology</code> и <code>score_changes</code> 1 или 2 открытых спора на BestChange напрямую снимают <code>−6</code> / <code>−10</code>.</li>
                </ul>
            </article>
        </div>
    </section>
</div>

<div class="lightbox" id="issues-lightbox" role="dialog" aria-modal="true" aria-label="Просмотр скриншота" hidden>
    <button type="button" class="lightbox__close" id="lightbox-close" aria-label="Закрыть">×</button>
    <button type="button" class="lightbox__nav lightbox__nav--prev" id="lightbox-prev" aria-label="Предыдущий скриншот">‹</button>
    <div class="lightbox__panel">
        <div class="lightbox__stage">
            <img class="lightbox__img" id="lightbox-img" alt="">
        </div>
        <div class="lightbox__caption" id="lightbox-caption"></div>
    </div>
    <button type="button" class="lightbox__nav lightbox__nav--next" id="lightbox-next" aria-label="Следующий скриншот">›</button>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const slider = document.getElementById('gauge-score');
        const scoreOutput = document.querySelector('.gauge-control output');
        const comparison = document.querySelector('.gauge-comparison');
        const dials = comparison.querySelectorAll('.gauge-dial');
        const updateGauges = () => {
            const score = slider.valueAsNumber;
            const tone = score < 35 ? '#e45048' : score < 70 ? '#f69340' : score < 85 ? '#00b774' : '#00734b';
            comparison.style.setProperty('--angle', (score * 1.8) + 'deg');
            comparison.style.setProperty('--tone', tone);
            scoreOutput.value = slider.value;
            dials.forEach((dial) => { dial.textContent = slider.value; });
        };
        slider.addEventListener('input', updateGauges);
        updateGauges();

        const buttons = document.querySelectorAll('.filter-card[data-filter]');
        const groups = document.querySelectorAll('.priority-group[data-group]');
        const rows = document.querySelectorAll('.matrix-table tbody tr[data-priority]');

        const applyFilter = (level) => {
            buttons.forEach((btn) => {
                btn.classList.toggle('is-active', btn.dataset.filter === level);
            });
            groups.forEach((group) => {
                group.classList.toggle('is-hidden', level !== 'all' && group.dataset.group !== level);
            });
            rows.forEach((row) => {
                row.classList.toggle('is-hidden', level !== 'all' && row.dataset.priority !== level);
            });
        };

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => applyFilter(btn.dataset.filter || 'all'));
        });

        /* Lightbox for issue screenshots */
        const thumbs = Array.from(document.querySelectorAll('.shot-thumb[data-lightbox-src]'));
        const lightbox = document.getElementById('issues-lightbox');
        const imgEl = document.getElementById('lightbox-img');
        const captionEl = document.getElementById('lightbox-caption');
        const closeBtn = document.getElementById('lightbox-close');
        const prevBtn = document.getElementById('lightbox-prev');
        const nextBtn = document.getElementById('lightbox-next');

        if (!lightbox || !thumbs.length) return;

        let activeIndex = 0;

        const showIndex = (idx) => {
            activeIndex = (idx + thumbs.length) % thumbs.length;
            const thumb = thumbs[activeIndex];
            const img = thumb.querySelector('img');
            imgEl.src = thumb.dataset.lightboxSrc || '';
            imgEl.alt = img ? img.alt : '';
            captionEl.textContent = thumb.dataset.lightboxCaption || '';
        };

        const openLightbox = (idx) => {
            showIndex(idx);
            lightbox.hidden = false;
            document.body.style.overflow = 'hidden';
            closeBtn.focus();
        };

        const closeLightbox = () => {
            lightbox.hidden = true;
            document.body.style.overflow = '';
            thumbs[activeIndex]?.focus();
        };

        thumbs.forEach((thumb, idx) => {
            thumb.addEventListener('click', () => openLightbox(idx));
        });

        closeBtn.addEventListener('click', closeLightbox);
        prevBtn.addEventListener('click', () => showIndex(activeIndex - 1));
        nextBtn.addEventListener('click', () => showIndex(activeIndex + 1));

        lightbox.addEventListener('click', (event) => {
            if (event.target === lightbox) closeLightbox();
        });

        document.addEventListener('keydown', (event) => {
            if (lightbox.hidden) return;
            if (event.key === 'Escape') closeLightbox();
            if (event.key === 'ArrowLeft') showIndex(activeIndex - 1);
            if (event.key === 'ArrowRight') showIndex(activeIndex + 1);
        });
    })();
</script>
@endpush
