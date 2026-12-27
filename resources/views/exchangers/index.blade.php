@extends('layouts.app')

@section('title', 'Nadoswap Test — Обменники — локальные снимки')

@push('styles')
<style>
    .header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 18px;
        margin-bottom: 22px;
    }
    .header h1 {
        margin: 0 0 6px;
        font-size: 28px;
        line-height: 1.22;
    }
    .subtitle {
        color: var(--muted);
        font-size: 14px;
    }
    .controls {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 14px;
    }
    .control-group {
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .control-label {
        font-family: var(--font-sans);
        font-size: 14px;
        font-weight: 600;
        color: var(--muted);
        white-space: nowrap;
        user-select: none;
    }
    .snapshot-switcher {
        display: inline-flex;
        align-items: center;
        border: 1px solid var(--border-strong);
        border-radius: 9px;
        background-color: var(--surface);
        box-shadow: 0 1px 2px rgba(46, 52, 56, 0.04);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
        overflow: hidden;
    }
    .snapshot-switcher:hover {
        border-color: #bfa989;
    }
    .snapshot-switcher:focus-within {
        border-color: var(--accent);
        box-shadow: 0 0 0 3px var(--accent-ring);
    }
    .snapshot-nav-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px;
        height: 36px;
        color: var(--heading);
        text-decoration: none;
        background: transparent;
        border: none;
        cursor: pointer;
        flex-shrink: 0;
        transition: background-color 0.15s ease, color 0.15s ease;
    }
    .snapshot-nav-btn:first-child {
        border-right: 1px solid var(--border);
    }
    .snapshot-nav-btn:last-child {
        border-left: 1px solid var(--border);
    }
    .snapshot-nav-btn:hover:not(.disabled) {
        background: var(--surface-alt);
        color: var(--accent);
    }
    .snapshot-nav-btn.disabled {
        color: #c9c1ae;
        cursor: not-allowed;
        pointer-events: none;
    }
    .snapshot-switcher form {
        margin: 0;
        display: flex;
    }
    .control-field {
        position: relative;
        display: inline-flex;
        align-items: center;
    }
    .control-icon {
        position: absolute;
        left: 11px;
        width: 15px;
        height: 15px;
        color: var(--muted);
        pointer-events: none;
    }
    .controls select,
    .controls input {
        height: 38px;
        border: 1px solid var(--border-strong);
        border-radius: 9px;
        background-color: var(--surface);
        color: var(--text);
        font-family: var(--font-sans);
        font-size: 13px;
        box-shadow: 0 1px 2px rgba(46, 52, 56, 0.04);
        transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
    }
    .controls select {
        appearance: none;
        -webkit-appearance: none;
        padding: 0 34px 0 12px;
        cursor: pointer;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 20 20' fill='none'%3E%3Cpath d='M6 8l4 4 4-4' stroke='%236f6a5c' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 11px center;
    }
    .controls .snapshot-switcher select {
        height: 36px;
        border: none;
        border-radius: 0;
        box-shadow: none;
        background-color: transparent;
        min-width: 320px;
    }
    .controls .snapshot-switcher select:hover,
    .controls .snapshot-switcher select:focus {
        outline: none;
        border: none;
        box-shadow: none;
    }
    .controls input[type="search"] {
        width: 380px;
        padding: 0 32px 0 34px;
    }
    .controls input[type="search"]::-webkit-search-cancel-button {
        -webkit-appearance: none;
        appearance: none;
    }
    .controls input::placeholder {
        color: #9a9382;
    }
    .controls input:hover {
        border-color: #bfa989;
    }
    .controls input:focus {
        outline: none;
        border-color: var(--accent);
        box-shadow: 0 0 0 3px var(--accent-ring);
    }
    .search-clear {
        position: absolute;
        right: 8px;
        width: 20px;
        height: 20px;
        border: none;
        border-radius: 999px;
        background: transparent;
        color: var(--muted);
        font-size: 15px;
        line-height: 1;
        display: none;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        padding: 0;
    }
    .search-clear:hover {
        background: var(--surface-alt);
        color: var(--heading);
    }
    .search-clear.visible {
        display: inline-flex;
    }
    @media (max-width: 760px) {
        .controls,
        .control-group,
        .snapshot-switcher,
        .snapshot-switcher form,
        .control-field,
        .controls select,
        .controls input[type="search"] {
            width: 100%;
            min-width: 0;
        }
        .control-group {
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
        }
        .snapshot-switcher form {
            flex: 1;
        }
    }
    .summary-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 20px;
    }
    .stat-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 11px 16px;
        min-width: 156px;
    }
    .stat-label {
        font-family: var(--font-sans);
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--muted);
    }
    .stat-value {
        margin-top: 3px;
        font-family: var(--font-serif);
        font-size: 20px;
        font-weight: 700;
        color: var(--heading);
        font-variant-numeric: lining-nums tabular-nums;
    }
    .alert {
        background: var(--neg-bg);
        color: var(--neg-text);
        border: 1px solid #e4bdb6;
        border-radius: 10px;
        padding: 12px 16px;
        margin-bottom: 18px;
    }
    .empty {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 32px;
        text-align: center;
        color: var(--muted);
    }
    .table-wrap {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 10px;
        overflow-x: clip;
        box-shadow: 0 1px 4px rgba(46, 52, 56, 0.03);
    }
    table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        min-width: 1290px;
        font-size: 14px;
    }
    thead th {
        position: sticky;
        top: 54px;
        z-index: 10;
        background: var(--surface-alt);
        box-shadow: inset 0 -1px 0 var(--border-strong);
        text-align: left;
        padding: 11px 12px;
        font-family: var(--font-sans);
        font-size: 12px;
        font-weight: 600;
        color: var(--muted);
        white-space: nowrap;
        cursor: pointer;
        user-select: none;
    }
    thead th:first-child {
        border-top-left-radius: 9px;
    }
    thead th:last-child {
        border-top-right-radius: 9px;
    }
    .card-label { min-width: 168px; font-weight: 600; color: var(--heading); }
    .snapshot-key { max-width: 94ch; color: var(--muted); font-size: 14px; margin: 20px 0 14px; }
    thead th, tbody td { padding-inline: 8px; }
    @media (max-width: 1439px) {
        .table-wrap {
            overflow-x: auto;
        }
        thead th {
            position: static;
            top: auto;
        }
    }
    thead th:hover { color: var(--heading); }
    thead th[data-sort-dir="asc"]::after { content: " ▲"; font-size: 10px; color: var(--accent); }
    thead th[data-sort-dir="desc"]::after { content: " ▼"; font-size: 10px; color: var(--accent); }
    tbody td {
        border-bottom: 1px solid var(--border);
        padding: 10px 12px;
        vertical-align: top;
    }
    tbody tr:last-child td { border-bottom: none; }
    tbody tr:hover { background: var(--surface-hover); }
    .num {
        text-align: right;
        font-family: var(--font-sans);
        font-variant-numeric: lining-nums tabular-nums;
        white-space: nowrap;
    }
    .name-main {
        font-family: var(--font-sans);
        font-weight: 700;
        font-size: 15px;
        color: var(--heading);
    }
    .meta-line {
        font-family: var(--font-sans);
        font-size: 12px;
        color: var(--muted);
        margin-top: 2px;
    }
    .mono {
        font-family: var(--font-mono);
        font-size: 12px;
    }
    .slug-accent {
        color: var(--accent);
    }
    .badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 999px;
        font-family: var(--font-sans);
        font-size: 12px;
        font-weight: 550;
        white-space: nowrap;
    }
    .badge.mono {
        font-family: var(--font-mono);
    }
    .badge-pos { background: var(--pos-bg); color: var(--pos-text); }
    .badge-neu { background: var(--neu-bg); color: var(--neu-text); }
    .badge-neg { background: var(--neg-bg); color: var(--neg-text); }
    .badge-warn { background: var(--warn-bg); color: var(--warn-text); }
    .score-pill {
        display: inline-block;
        min-width: 40px;
        text-align: center;
        padding: 3px 9px;
        border-radius: 8px;
        font-family: var(--font-sans);
        font-weight: 700;
        font-variant-numeric: lining-nums tabular-nums;
    }
    .score-high { background: var(--pos-bg); color: var(--pos-text); }
    .score-mid { background: var(--warn-bg); color: var(--warn-text); }
    .score-low { background: var(--neg-bg); color: var(--neg-text); }
</style>
@endpush

@section('content')
    <div class="header">
        <div>
            <h1>Обменники — локальные снимки</h1>
            <div class="subtitle">
                @if($isStaticExport ?? false)
                    Статический архив снимков Nadoswap
                @else
                    Данные читаются локально без сети через <code>App\Nadoswap\SnapshotReader</code>
                @endif
                @if($manifest)
                    · снимок <span class="mono slug-accent">{{ $manifest['snapshot_id'] }}</span>
                    · {{ $manifest['finished_at'] ?? '—' }}
                @endif
            </div>
        </div>

        <div class="controls">
            @if($snapshots->isNotEmpty())
                <div class="control-group">
                    <label class="control-label" for="snapshot-select">Снимок</label>
                    <div class="snapshot-switcher">
                        @if($olderSnapshotId)
                            <a class="snapshot-nav-btn"
                               href="{{ $snapshotUrls[$olderSnapshotId] ?? route('snapshots.index', ['snapshot' => $olderSnapshotId]) }}"
                               title="Предыдущий снимок: {{ $olderSnapshotId }}"
                               aria-label="Предыдущий снимок">
                                <svg width="15" height="15" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="M12.5 5L7.5 10L12.5 15" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </a>
                        @else
                            <span class="snapshot-nav-btn disabled" title="Более ранних снимков нет" aria-disabled="true">
                                <svg width="15" height="15" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="M12.5 5L7.5 10L12.5 15" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                        @endif

                        @if($isStaticExport ?? false)
                            <form onsubmit="return false;">
                                <select id="snapshot-select" name="snapshot" onchange="if (this.value) { window.location.href = this.value; }" aria-label="Выбор снимка">
                                    @foreach($snapshots as $snap)
                                        <option value="{{ $snapshotUrls[$snap['id']] ?? '#' }}" data-started-at="{{ $snap['started_at'] }}" data-details="Обменники: {{ $snap['exchangers_total'] }}, TrustScore: {{ $snap['average_score'] !== null ? number_format($snap['average_score'], 1, ',', '') : '—' }}" @selected($snap['id'] === $selectedSnapshotId)>
                                            {{ $snap['id'] }} (Обменники: {{ $snap['exchangers_total'] }}, TrustScore: {{ $snap['average_score'] !== null ? number_format($snap['average_score'], 1, ',', '') : '—' }})
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        @else
                            <form method="GET" action="{{ route('snapshots.index') }}">
                                <select id="snapshot-select" name="snapshot" onchange="this.form.submit()" aria-label="Выбор снимка">
                                    @foreach($snapshots as $snap)
                                        <option value="{{ $snap['id'] }}" data-started-at="{{ $snap['started_at'] }}" data-details="Обменники: {{ $snap['exchangers_total'] }}, TrustScore: {{ $snap['average_score'] !== null ? number_format($snap['average_score'], 1, ',', '') : '—' }}" @selected($snap['id'] === $selectedSnapshotId)>
                                            {{ $snap['id'] }} (Обменники: {{ $snap['exchangers_total'] }}, TrustScore: {{ $snap['average_score'] !== null ? number_format($snap['average_score'], 1, ',', '') : '—' }})
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        @endif

                        @if($newerSnapshotId)
                            <a class="snapshot-nav-btn"
                               href="{{ $snapshotUrls[$newerSnapshotId] ?? route('snapshots.index', ['snapshot' => $newerSnapshotId]) }}"
                               title="Следующий снимок: {{ $newerSnapshotId }}"
                               aria-label="Следующий снимок">
                                <svg width="15" height="15" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="M7.5 5L12.5 10L7.5 15" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </a>
                        @else
                            <span class="snapshot-nav-btn disabled" title="Это самый свежий снимок" aria-disabled="true">
                                <svg width="15" height="15" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="M7.5 5L12.5 10L7.5 15" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </span>
                        @endif
                    </div>
                </div>
            @endif
            <div class="control-group">
                <label class="control-label" for="table-filter">Поиск</label>
                <div class="control-field">
                    <svg class="control-icon" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <circle cx="9" cy="9" r="5.5" stroke="currentColor" stroke-width="1.8"/>
                        <path d="M13.5 13.5L17 17" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                    </svg>
                    <input type="search" id="table-filter" placeholder="Поиск по названию, slug, домену, AML..." autocomplete="off">
                    <button type="button" id="table-filter-clear" class="search-clear" aria-label="Очистить поиск">×</button>
                </div>
            </div>
        </div>
    </div>

    @if($readError)
        <div class="alert">
            <strong>Ошибка чтения снимка:</strong> {{ $readError }}
        </div>
    @endif

    @if($manifest)
        @php
            $avgScore = $rows->pluck('trust_score')->filter(fn ($v) => is_numeric($v))->avg();
            $noKycRefundCount = $rows->where('canonical_kyc_refund_aml_no_kyc', true)->count();
            $amlNoDocsRefundCount = $rows->where('aml_no_docs', 'refund')->count();
            $promises = $rows->filter(fn ($row) => str_starts_with(mb_strtolower($row['card_label'] ?? ''), 'вернут без документов'));
            $withBonus = $promises->whereStrict('canonical_kyc_refund_aml_no_kyc', true)->count();
            $openDisputesTotal = $rows->sum(fn ($r) => (int) ($r['open_disputes'] ?? 0));
        @endphp
        <div class="summary-bar">
            <div class="stat-card">
                <div class="stat-label">Обменников</div>
                <div class="stat-value" id="visible-count">{{ $rows->count() }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Средний TrustScore</div>
                <div class="stat-value">{{ $avgScore !== null ? number_format($avgScore, 1) : '—' }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">aml_no_docs = refund</div>
                <div class="stat-value">{{ $amlNoDocsRefundCount }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">kyc_refund_aml_no_kyc = true</div>
                <div class="stat-value">{{ $noKycRefundCount }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Открытых споров</div>
                <div class="stat-value">{{ $openDisputesTotal }}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Статус снимка</div>
                <div class="stat-value">
                    <span class="badge {{ ($manifest['complete'] ?? false) ? 'badge-pos' : 'badge-neg' }}">
                        {{ $manifest['status'] ?? 'unknown' }}
                    </span>
                </div>
            </div>
        </div>
    @endif

    @if($rows->isEmpty() && ! $readError)
        <div class="empty">
            Снимки не найдены. Выполните внутри <code>workspace</code>:
            <code>php artisan nadoswap:collect</code>
        </div>
    @elseif($rows->isNotEmpty())
        @php
            $formatRaw = static function (mixed $value): string {
                if ($value === '__missing__') {
                    return '—';
                }
                if ($value === null) {
                    return 'null';
                }
                if (is_bool($value)) {
                    return $value ? 'true' : 'false';
                }

                return (string) $value;
            };
        @endphp
        <div class="snapshot-key">
            @if($rows->every(fn ($row) => $row['card_label'] !== null))
                <strong>Во всём снимке «вернут без документов» — {{ $promises->count() }}.</strong>
                С бонусом +4 — {{ $withBonus }}, без бонуса — {{ $promises->count() - $withBonus }}.
            @endif
            <p>В колонке «Подпись на карточке» приведён текст после «Проверка KYC и AML» из сохранённой страницы.
                Служебные поля <code>aml_no_docs</code> и <code>aml.label</code> могут отличаться от этой подписи.</p>
        </div>
        <div class="table-wrap">
            <table id="exchangers-table">
                <thead>
                    <tr>
                        <th data-type="num">#</th>
                        <th data-type="num">ID</th>
                        <th data-type="str">Обменник</th>
                        <th data-type="num" data-sort-dir="desc">TrustScore</th>
                        <th data-type="str">Подпись на карточке</th>
                        <th data-type="str">kyc_refund_aml_no_kyc</th>
                        <th data-type="str">KYC</th>
                        <th data-type="str">Возврат</th>
                        <th data-type="str">Данные AML</th>
                        <th data-type="num">Отзывы</th>
                        <th data-type="num">Споры</th>
                        <th data-type="num">Изм. балла</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $idx => $row)
                        @php
                            $score = $row['trust_score'];
                            $scoreClass = is_numeric($score)
                                ? ($score >= 70 ? 'score-high' : ($score >= 45 ? 'score-mid' : 'score-low'))
                                : 'badge-neu';

                            $amlNoDocsClass = match ($row['aml_no_docs']) {
                                'refund' => 'badge-pos',
                                'hold' => 'badge-neg',
                                'service_decides' => 'badge-warn',
                                default => 'badge-neu',
                            };

                            $canonVal = $row['canonical_kyc_refund_aml_no_kyc'];
                            $canonClass = match ($canonVal) {
                                true => 'badge-pos',
                                false => 'badge-neg',
                                default => 'badge-neu',
                            };
                        @endphp
                        <tr>
                            <td class="num" data-sort="{{ $idx + 1 }}">{{ $idx + 1 }}</td>
                            <td class="num mono" data-sort="{{ $row['id'] ?? -1 }}">{{ $row['id'] ?? '—' }}</td>
                            <td data-sort="{{ strtolower((string) $row['name']) }}">
                                <div class="name-main">{{ $row['name'] }}</div>
                                <div class="meta-line">
                                    <span class="mono slug-accent">/{{ $row['slug'] }}</span>
                                    @if($row['domain_name'])
                                        · {{ $row['domain_name'] }}
                                    @endif
                                    @if($row['city'])
                                        · {{ $row['city'] }}
                                    @endif
                                </div>
                            </td>
                            <td class="num" data-sort="{{ $score ?? -1 }}">
                                <span class="score-pill {{ $scoreClass }}">{{ $score ?? '—' }}</span>
                                @if($row['trust_tier'])
                                    <div class="meta-line">{{ $row['trust_tier'] }}</div>
                                @endif
                            </td>
                            <td class="card-label">{{ $row['card_label'] ?? 'Подпись недоступна' }}</td>
                            <td data-sort="{{ $formatRaw($canonVal) }}">
                                <span class="badge {{ $canonClass }} mono">{{ $formatRaw($canonVal) }}</span>
                                <div class="meta-line mono">
                                    kyc_info: {{ $formatRaw($row['kyc_info_refund_aml_no_kyc']) }}
                                </div>
                            </td>
                            <td data-sort="{{ (string) ($row['kyc_mode'] ?? '') }}">
                                <div>{{ $row['kyc_label'] ?? '—' }}</div>
                                <div class="meta-line mono">{{ $row['kyc_mode'] ?? '—' }}</div>
                            </td>
                            <td data-sort="{{ (string) ($row['refund_coverage_score'] ?? '') }}">
                                <div>{{ $row['refund_label'] ?? '—' }}</div>
                                <div class="meta-line">
                                    покрытие: {{ $row['refund_coverage_score'] ?? '—' }}
                                    @if($row['refund_fee_max_pct'] !== null)
                                        · комиссия до {{ $row['refund_fee_max_pct'] }}%
                                    @endif
                                </div>
                            </td>
                            <td data-sort="{{ (string) ($row['aml_no_docs'] ?? '') }}">
                                <span class="meta-line mono">aml_no_docs</span> <span class="badge {{ $amlNoDocsClass }} mono">{{ $row['aml_no_docs'] ?? '—' }}</span>
                                <div class="meta-line">
                                    <span class="mono">{{ $row['aml_code'] ?? '—' }}</span>
                                    @if($row['aml_label'])
                                        <div><span class="mono">aml.label</span> · {{ $row['aml_label'] }}</div>
                                    @endif
                                </div>
                            </td>
                            <td class="num" data-sort="{{ $row['total_reviews'] ?? -1 }}">
                                <div>{{ $row['total_reviews'] ?? '—' }}</div>
                                <div class="meta-line">
                                    нег. 30д: {{ $row['negative_30d'] ?? '—' }}
                                </div>
                            </td>
                            <td class="num" data-sort="{{ $row['open_disputes'] ?? -1 }}">
                                <span class="badge {{ ($row['open_disputes'] ?? 0) > 0 ? 'badge-neg' : 'badge-neu' }}">
                                    {{ $row['open_disputes'] ?? '—' }}
                                </span>
                            </td>
                            <td class="num" data-sort="{{ $row['score_changes_count'] }}">
                                <div>{{ $row['score_changes_count'] }}</div>
                                @if($row['last_score_change_date'])
                                    <div class="meta-line mono">{{ $row['last_score_change_date'] }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    document.querySelectorAll('#snapshot-select option[data-started-at]').forEach((option) => {
        const value = option.dataset.startedAt;
        if (!value) return;
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return;
        const formatted = new Intl.DateTimeFormat('ru-RU', {
            year: 'numeric', month: '2-digit', day: '2-digit',
            hour: '2-digit', minute: '2-digit', second: '2-digit',
        }).format(date);
        option.textContent = `${formatted} (${option.dataset.details})`;
    });

    const table = document.getElementById('exchangers-table');
    const filterInput = document.getElementById('table-filter');
    const clearBtn = document.getElementById('table-filter-clear');
    const visibleCountEl = document.getElementById('visible-count');
    if (!table) return;

    const tbody = table.tBodies[0];
    const allRows = Array.from(tbody.rows);

    const applyFilter = () => {
        const q = filterInput ? filterInput.value.trim().toLowerCase() : '';
        if (clearBtn) {
            clearBtn.classList.toggle('visible', q.length > 0);
        }
        let visible = 0;
        for (const row of allRows) {
            const match = !q || row.textContent.toLowerCase().includes(q);
            row.style.display = match ? '' : 'none';
            if (match) visible++;
        }
        if (visibleCountEl) visibleCountEl.textContent = String(visible);
    };

    if (filterInput) {
        filterInput.addEventListener('input', applyFilter);
    }
    if (clearBtn && filterInput) {
        clearBtn.addEventListener('click', () => {
            filterInput.value = '';
            applyFilter();
            filterInput.focus();
        });
    }

    const headers = Array.from(table.tHead.rows[0].cells);
    headers.forEach((th, colIndex) => {
        th.addEventListener('click', () => {
            const type = th.dataset.type || 'str';
            const nextDir = th.dataset.sortDir === 'desc' ? 'asc' : 'desc';
            headers.forEach((h) => delete h.dataset.sortDir);
            th.dataset.sortDir = nextDir;

            const sorted = Array.from(tbody.rows).sort((a, b) => {
                const av = a.cells[colIndex].dataset.sort ?? a.cells[colIndex].textContent.trim();
                const bv = b.cells[colIndex].dataset.sort ?? b.cells[colIndex].textContent.trim();
                if (type === 'num') {
                    return nextDir === 'asc' ? Number(av) - Number(bv) : Number(bv) - Number(av);
                }
                return nextDir === 'asc' ? av.localeCompare(bv, 'ru') : bv.localeCompare(av, 'ru');
            });
            sorted.forEach((row) => tbody.appendChild(row));
        });
    });
})();
</script>
@endpush
