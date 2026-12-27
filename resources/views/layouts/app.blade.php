@php
    $faviconUrl = $navUrls['favicon'] ?? '/favicon.svg';
    $homeUrl = $navUrls['home'] ?? route('home');
    $snapshotsUrl = $navUrls['snapshots'] ?? route('snapshots.index');
    $multiModelUrl = $navUrls['multi_model_analysis'] ?? route('multi-model-analysis');
    $issuesUrl = $navUrls['issues'] ?? route('issues');
    $resolvedActiveNav = $activeNav ?? (
        request()->routeIs('snapshots.*')
            ? 'snapshots'
            : (request()->routeIs('multi-model-analysis')
                ? 'multi-model-analysis'
                : (request()->routeIs('issues') ? 'issues' : 'home'))
    );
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
            --font-serif: Georgia, "Iowan Old Style", "Palatino Linotype", "Times New Roman", serif;
            --font-sans: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: var(--font-serif);
            background: var(--bg);
            color: var(--text);
            line-height: 1.55;
            font-size: 15px;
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
        .topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: rgba(251, 247, 236, 0.94);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
        }
        .topbar-inner {
            max-width: 1440px;
            margin: 0 auto;
            padding: 0 28px;
            height: 54px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }
        .brand {
            font-family: var(--font-serif);
            font-size: 17px;
            font-weight: 700;
            color: var(--heading);
            text-decoration: none;
            letter-spacing: -0.01em;
        }
        .brand:hover {
            color: var(--accent);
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
            font-family: var(--font-serif);
            font-size: 15px;
            font-weight: 500;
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
            font-weight: 700;
        }
        .container {
            max-width: 1440px;
            margin: 0 auto;
            padding: 26px 28px 48px;
        }
        @media (max-width: 560px) {
            .topbar-inner {
                flex-wrap: wrap;
                height: auto;
                padding: 10px 16px 8px;
                gap: 4px 16px;
            }
            .nav {
                margin-left: -13px;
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
        <a href="{{ $homeUrl }}" class="brand">Nadoswap Test</a>
        <nav class="nav" aria-label="Основная навигация">
            <a href="{{ $snapshotsUrl }}" @class(['active' => $resolvedActiveNav === 'snapshots'])>Снимки обменников</a>
            <a href="{{ $multiModelUrl }}" @class(['active' => $resolvedActiveNav === 'multi-model-analysis'])>Multi-model analysis</a>
            <a href="{{ $issuesUrl }}" @class(['active' => $resolvedActiveNav === 'issues'])>Проблемы Nadoswap</a>
        </nav>
    </div>
</header>

<main class="container">
    @yield('content')
</main>

@stack('scripts')
</body>
</html>
