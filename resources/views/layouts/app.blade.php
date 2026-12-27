<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Nadoswap')</title>
    <style>
        :root {
            --bg: #f6f7f9;
            --surface: #ffffff;
            --border: #e2e6ec;
            --text: #14181f;
            --muted: #5d6778;
            --accent: #1d4ed8;
            --pos-bg: #e7f6ec;
            --pos-text: #166534;
            --neu-bg: #f1f3f6;
            --neu-text: #374151;
            --neg-bg: #fdecec;
            --neg-text: #991b1b;
            --warn-bg: #fef5e7;
            --warn-text: #92400e;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.45;
            font-size: 14px;
        }
        .topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
        }
        .topbar-inner {
            max-width: 1440px;
            margin: 0 auto;
            padding: 0 24px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }
        .brand {
            font-size: 15px;
            font-weight: 700;
            color: var(--text);
            text-decoration: none;
            letter-spacing: -0.01em;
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
            padding: 0 12px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            color: var(--muted);
            text-decoration: none;
        }
        .nav a:hover {
            color: var(--text);
            background: var(--neu-bg);
        }
        .nav a.active {
            color: var(--accent);
            background: #eff4ff;
            font-weight: 600;
        }
        .container {
            max-width: 1440px;
            margin: 0 auto;
            padding: 20px 24px 40px;
        }
    </style>
    @stack('styles')
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a href="{{ route('home') }}" class="brand">Nadoswap</a>
        <nav class="nav" aria-label="Основная навигация">
            <a href="{{ route('home') }}" @class(['active' => request()->routeIs('home')])>Главная</a>
            <a href="{{ route('snapshots.index') }}" @class(['active' => request()->routeIs('snapshots.*')])>Снимки</a>
        </nav>
    </div>
</header>

<main class="container">
    @yield('content')
</main>

@stack('scripts')
</body>
</html>
