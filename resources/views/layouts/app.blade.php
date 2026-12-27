@php
    $faviconUrl = $navUrls['favicon'] ?? '/favicon.svg';
    $homeUrl = $navUrls['home'] ?? route('home');
    $snapshotsUrl = $navUrls['snapshots'] ?? route('snapshots.index');
    $repositoriesUrl = $navUrls['repositories'] ?? route('repositories');
    $issuesUrl = $navUrls['issues'] ?? route('issues');
    $sessionsUrl = $navUrls['sessions'] ?? route('research.index');
    $resolvedActiveNav = $activeNav ?? match (true) {
        request()->routeIs('snapshots.*') => 'snapshots',
        request()->routeIs('repositories', 'multi-model-analysis') => 'repositories',
        request()->routeIs('issues') => 'issues',
        request()->routeIs('research.*') => 'sessions',
        default => 'home',
    };
@endphp
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ $faviconUrl }}">
    <title>@yield('title', 'Nadoswap Test')</title>
    <style>
        :root {
            --bg: #fbf7ec;
            --surface: #fffdf7;
            --surface-alt: #f4eee0;
            --surface-hover: #f7f1e3;
            --border: #e5dec9;
            --border-strong: #d5ccb3;
            --text: #2e3438;
            --heading: #263036;
            --muted: #6f6a5c;
            --accent: #8c5a2b;
            --accent-hover: #734820;
            --accent-soft: #f2e8d5;
            --accent-ring: rgba(140, 90, 43, 0.18);
            --code-bg: #f3ecdc;
            --pos-bg: #e7f0e4;
            --pos-text: #2f5c37;
            --neu-bg: #f1ebdd;
            --neu-text: #595448;
            --neg-bg: #f6e3df;
            --neg-text: #8c342b;
            --warn-bg: #f8eccf;
            --warn-text: #865718;
            --font-serif: Georgia, serif;
            --font-sans: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }
        * { box-sizing: border-box; }
        html { scrollbar-gutter: stable; }
        body {
            margin: 0;
            font-family: var(--font-sans);
            background: var(--bg);
            color: var(--text);
            line-height: 1.53;
            font-size: 16px;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3 {
            color: var(--heading);
            font-family: var(--font-serif);
            font-weight: 700;
            letter-spacing: -0.01em;
        }
        code {
            font-family: var(--font-mono);
            font-size: 0.88em;
            background: var(--code-bg);
            color: var(--heading);
            padding: 1px 6px;
            border-radius: 5px;
        }
        a {
            color: var(--accent);
        }
        a:hover {
            color: var(--accent-hover);
        }
        .report-select {
            appearance: none;
            display: block;
            min-width: 0;
            max-width: 100%;
            min-height: 46px;
            padding: 10px 40px 10px 14px;
            border: 1px solid #9db7ab;
            border-radius: 8px;
            background: var(--bg) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='18' height='18' viewBox='0 0 18 18'%3E%3Cpath d='m4 7 5 5 5-5' fill='none' stroke='%23006c55' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") no-repeat right 14px center;
            color: var(--heading);
            font: inherit;
            line-height: 1.4;
            text-overflow: ellipsis;
            cursor: pointer;
        }
        .report-select:is(:hover, :focus-visible, :open) { border-color: var(--accent); }
        .report-select option {
            color: var(--heading);
            background: var(--surface);
            font: inherit;
        }
        .report-select option:checked {
            background: #e7eddf;
            color: var(--accent-hover);
            font-weight: 600;
        }
        @supports (appearance: base-select) {
            @media (forced-colors: none) {
                .report-select, .report-select::picker(select) { appearance: base-select; }
                .report-select::picker-icon { display: none; }
                .report-select::picker(select) {
                    inline-size: anchor-size(width);
                    min-inline-size: 0;
                    margin-block: 5px;
                    padding: 5px;
                    background: var(--surface);
                    border: 1px solid var(--border-strong);
                    border-radius: 12px;
                    box-shadow: 0 8px 24px #152f2c1a;
                }
                .report-select option {
                    padding: 10px;
                    min-height: 44px;
                    border-radius: 7px;
                    gap: 8px;
                    white-space: normal;
                    cursor: pointer;
                }
                .report-select option::checkmark { order: 1; margin-left: auto; color: var(--accent); }
                .report-select option:not(:checked):hover { background: var(--surface-hover); }
                .report-select option:focus-visible { outline: 2px solid var(--accent); outline-offset: -2px; }
            }
        }
        @media (forced-colors: active) {
            .report-select { appearance: auto; background-image: none; padding-right: 10px; }
        }
        .topbar {
            --border: #e5dec9;
            --muted: #516662;
            --heading: #152f2c;
            --surface-alt: #e7eddf;
            --accent-hover: #034339;
            position: sticky;
            top: 0;
            z-index: 20;
            background: rgba(251, 247, 236, 0.94);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
        }
        .topbar-inner {
            max-width: 1220px;
            margin: 0 auto;
            padding: 0 28px;
            height: 54px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }
        .brand {
            display: grid;
            place-items: center;
            flex: 0 0 44px;
            height: 44px;
            border-radius: 12px;
        }
        .nav {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .nav a {
            display: inline-flex;
            align-items: center;
            height: 34px;
            padding: 0 13px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            color: var(--muted);
            text-decoration: none;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .nav a:hover {
            color: var(--heading);
            background: var(--surface-alt);
        }
        .nav a.active {
            color: var(--accent-hover);
            background: var(--accent-soft);
        }
        .container {
            max-width: 1440px;
            margin: 0 auto;
            padding: 26px 28px 48px;
        }
        @media (max-width: 920px) {
            .topbar { position: static; }
            .topbar-inner {
                flex-wrap: wrap;
                height: auto;
                padding: 10px 16px 8px;
                gap: 4px 16px;
            }
            .brand {
                margin-inline: auto;
            }
            .nav {
                flex-basis: 100%;
                flex-wrap: wrap;
                gap: 4px;
                margin-left: -7px;
            }
            .nav a {
                padding: 0 7px;
                font-size: 13px;
            }
        }
        @media (max-width: 560px) {
            .nav {
                width: 100%;
            }
            .container {
                padding: 22px 16px 40px;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a href="{{ $homeUrl }}" class="brand">
            <img src="{{ $faviconUrl }}" width="38" height="38" alt="NadoSwap Test — на главную">
        </a>
        <nav class="nav" aria-label="Основная навигация">
            <a href="{{ $homeUrl }}" @class(['active' => $resolvedActiveNav === 'home'])>Решение задания</a>
            <a href="{{ $snapshotsUrl }}" @class(['active' => $resolvedActiveNav === 'snapshots'])>Снимки обменников</a>
            <a href="{{ $sessionsUrl }}" @class(['active' => $resolvedActiveNav === 'sessions'])>Переписка с ИИ</a>
            <a href="{{ $repositoriesUrl }}" @class(['active' => $resolvedActiveNav === 'repositories'])>Репозитории</a>
            <a href="{{ $issuesUrl }}" @class(['active' => $resolvedActiveNav === 'issues'])>Выявленные проблемы</a>
        </nav>
    </div>
</header>

<main class="container">
    @yield('content')
</main>

@stack('scripts')
</body>
</html>
