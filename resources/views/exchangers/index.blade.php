@extends('layouts.app')

@section('title', 'Nadoswap — Снимки и показатели обменников')

@push('styles')
<style>
    .header {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 16px;
    }
    .header h1 {
        margin: 0 0 4px;
        font-size: 22px;
        font-weight: 650;
        letter-spacing: -0.01em;
    }
    .subtitle {
        color: var(--muted);
        font-size: 13px;
    }
    .controls {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }
    .controls select,
    .controls input {
        height: 36px;
        padding: 0 10px;
        border: 1px solid var(--border);
        border-radius: 8px;
        background: var(--surface);
        color: var(--text);
        font-size: 13px;
    }
    .controls input {
        width: 240px;
    }
    .summary-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 16px;
    }
    .stat-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 10px 14px;
        min-width: 150px;
    }
    .stat-label {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--muted);
    }
    .stat-value {
        margin-top: 2px;
        font-size: 18px;
        font-weight: 650;
        font-variant-numeric: tabular-nums;
    }
    .alert {
        background: var(--neg-bg);
        color: var(--neg-text);
        border: 1px solid #f5c2c2;
        border-radius: 10px;
        padding: 12px 16px;
        margin-bottom: 16px;
    }
    .empty {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 28px;
        text-align: center;
        color: var(--muted);
    }
    .table-wrap {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 10px;
        overflow-x: auto;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        min-width: 1080px;
    }
    thead th {
        position: sticky;
        top: 52px;
        background: #f9fafb;
        border-bottom: 1px solid var(--border);
        text-align: left;
        padding: 10px 12px;
        font-size: 12px;
        font-weight: 600;
        color: var(--muted);
        white-space: nowrap;
        cursor: pointer;
        user-select: none;
    }
    thead th:hover { color: var(--text); }
    thead th[data-sort-dir="asc"]::after { content: " ▲"; font-size: 10px; }
    thead th[data-sort-dir="desc"]::after { content: " ▼"; font-size: 10px; }
    tbody td {
        border-bottom: 1px solid var(--border);
        padding: 9px 12px;
        vertical-align: top;
    }
    tbody tr:last-child td { border-bottom: none; }
    tbody tr:hover { background: #f8fafc; }
    .num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .name-main {
        font-weight: 600;
        color: var(--text);
    }
    .meta-line {
        font-size: 12px;
        color: var(--muted);
        margin-top: 2px;
    }
    .mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12px;
    }
    .badge {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 550;
        white-space: nowrap;
    }
    .badge-pos { background: var(--pos-bg); color: var(--pos-text); }
    .badge-neu { background: var(--neu-bg); color: var(--neu-text); }
    .badge-neg { background: var(--neg-bg); color: var(--neg-text); }
    .badge-warn { background: var(--warn-bg); color: var(--warn-text); }
    .score-pill {
        display: inline-block;
        min-width: 38px;
        text-align: center;
        padding: 3px 8px;
        border-radius: 8px;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }
    .score-high { background: var(--pos-bg); color: var(--pos-text); }
    .score-mid { background: var(--warn-bg); color: var(--warn-text); }
    .score-low { background: var(--neg-bg); color: var(--neg-text); }
</style>
@endpush

@section('content')
    <div class="header">
        <div>
            <h1>Обменники Nadoswap — локальный снимок</h1>
            <div class="subtitle">
                Данные читаются локально без сети через <code>App\Nadoswap\SnapshotReader</code>
                @if($manifest)
                    · снимок <span class="mono">{{ $manifest['snapshot_id'] }}</span>
                    · {{ $manifest['finished_at'] ?? '—' }}
                @endif
            </div>
        </div>

        <div class="controls">
            @if($snapshots->isNotEmpty())
                <form method="GET" action="{{ route('snapshots.index') }}">
                    <select name="snapshot" onchange="this.form.submit()" aria-label="Выбор снимка">
                        @foreach($snapshots as $snap)
                            <option value="{{ $snap['id'] }}" @selected($snap['id'] === $selectedSnapshotId)>
                                {{ $snap['id'] }} ({{ $snap['mode'] }}, {{ $snap['exchangers_total'] }}, {{ $snap['status'] }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
            <input type="search" id="table-filter" placeholder="Поиск по названию, slug, домену, AML..." autocomplete="off">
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
        <div class="table-wrap">
            <table id="exchangers-table">
                <thead>
                    <tr>
                        <th data-type="num">#</th>
                        <th data-type="num">ID</th>
                        <th data-type="str">Обменник</th>
                        <th data-type="num" data-sort-dir="desc">TrustScore</th>
                        <th data-type="str">KYC</th>
                        <th data-type="str">Возврат</th>
                        <th data-type="str">AML / aml_no_docs</th>
                        <th data-type="str">kyc_refund_aml_no_kyc</th>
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
                                    <span class="mono">{{ $row['slug'] }}</span>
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
                                <span class="badge {{ $amlNoDocsClass }} mono">{{ $row['aml_no_docs'] ?? '—' }}</span>
                                <div class="meta-line">
                                    <span class="mono">{{ $row['aml_code'] ?? '—' }}</span>
                                    @if($row['aml_label'])
                                        · {{ $row['aml_label'] }}
                                    @endif
                                </div>
                            </td>
                            <td data-sort="{{ $formatRaw($canonVal) }}">
                                <span class="badge {{ $canonClass }} mono">{{ $formatRaw($canonVal) }}</span>
                                <div class="meta-line mono">
                                    kyc_info: {{ $formatRaw($row['kyc_info_refund_aml_no_kyc']) }}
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
    const table = document.getElementById('exchangers-table');
    const filterInput = document.getElementById('table-filter');
    const visibleCountEl = document.getElementById('visible-count');
    if (!table) return;

    const tbody = table.tBodies[0];
    const allRows = Array.from(tbody.rows);

    if (filterInput) {
        filterInput.addEventListener('input', () => {
            const q = filterInput.value.trim().toLowerCase();
            let visible = 0;
            for (const row of allRows) {
                const match = !q || row.textContent.toLowerCase().includes(q);
                row.style.display = match ? '' : 'none';
                if (match) visible++;
            }
            if (visibleCountEl) visibleCountEl.textContent = String(visible);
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
