@extends('layouts.app')
@section('title', 'Репозитории · NadoSwap')

@push('styles')
<style>
    :root { --heading: #152f2c; --text: #223d37; --accent: #006c55; --accent-hover: #044337; }
    .container { max-width: 1220px; }
    .repositories { max-width: 1000px; margin: 20px auto 48px; }
    .repositories h1 { font: normal clamp(32px, 4vw, 52px)/1.1 var(--font-serif); letter-spacing: -.035em; margin: 0 0 28px; }
    .repo-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 350px), 1fr)); gap: 20px; }
    .repo-grid article { display: flex; flex-direction: column; padding: clamp(20px, 3vw, 32px); background: var(--surface); border: 1px solid var(--border); border-radius: 16px; }
    .repo-grid small { font: 600 13px var(--font-mono); color: var(--accent); }
    .repo-grid h2 { margin: 14px 0 10px; font-size: clamp(24px, 3vw, 32px); line-height: 1.15; }
    .repo-grid p { margin: 0 0 28px; }
    .repo-grid footer { margin-top: auto; display: flex; flex-wrap: wrap; gap: 12px 20px; align-items: center; font-weight: 600; font-size: 15px; text-underline-offset: 4px; }
    .repo-grid .github { background: var(--accent); color: white; border-radius: 10px; padding: 10px 16px; text-decoration: none; }
    .repo-grid .github:hover { background: var(--accent-hover); }
</style>
@endpush

@section('content')
<section class="repositories">
    <h1>Репозитории</h1>
    <div class="repo-grid">
        <article>
            <small>PHP / Laravel</small>
            <h2>NadoSwap</h2>
            <p>Приложение сохраняет снимки карточек обменников. В коде можно проверить, как условия возврата после AML влияют на подпись и балл TrustScore.</p>
            <footer>
                <a class="github" href="https://github.com/delfinn55/nadoswap" target="_blank" rel="noopener" aria-label="Открыть NadoSwap на GitHub">GitHub ↗</a>
                <a href="{{ $navUrls['home'] ?? route('home') }}#journal">Этапы решения →</a>
            </footer>
        </article>
        <article>
            <small>Python / LangGraph</small>
            <h2>Multi-model analysis</h2>
            <p>Три модели независимо изучают карточки и правила обменников. Аудитор сверяет их выводы с источниками и отмечает расхождения.</p>
            <footer>
                <a class="github" href="https://github.com/delfinn55/multi-model-analysis" target="_blank" rel="noopener" aria-label="Открыть Multi-model analysis на GitHub">GitHub ↗</a>
                <a href="{{ $navUrls['multi_model_analysis'] ?? route('multi-model-analysis') }}">Как устроен анализ →</a>
            </footer>
        </article>
    </div>
</section>
@endsection
