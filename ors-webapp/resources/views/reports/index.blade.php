<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Transaction Reports</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f6fa; color: #172033; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
        header { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 1rem max(1rem, calc((100% - 1100px) / 2)); background: #0f4c5c; color: #fff; }
        header h1 { margin: 0; font-size: 1.15rem; }
        header nav { display: flex; gap: 1rem; }
        header a { color: #fff; }
        main { width: min(1100px, 100%); margin: 1.5rem auto; padding: 0 1rem; }
        h2, h3 { margin: 0 0 .75rem; }
        p { color: #475569; }
        .card { margin-bottom: 1rem; padding: 1.25rem; border: 1px solid #dbe3ec; border-radius: 10px; background: #fff; }
        .filters { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; }
        label { display: block; margin-bottom: .35rem; font-weight: 650; }
        select, input { width: 100%; min-height: 40px; padding: .5rem; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; color: inherit; font: inherit; }
        .error { color: #b91c1c; }
        .actions { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 1rem; }
        .button { display: inline-flex; min-height: 40px; align-items: center; justify-content: center; padding: .55rem .85rem; border: 0; border-radius: 6px; background: #0f766e; color: #fff; font: inherit; font-weight: 650; text-decoration: none; cursor: pointer; }
        .button.secondary { background: #475569; }
        .summary { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; }
        .summary-item { padding: .85rem; border: 1px solid #dbe3ec; border-radius: 8px; background: #f8fafc; }
        .summary-label { display: block; color: #475569; font-size: .85rem; }
        .summary-value { color: #0f4c5c; font-size: 1.4rem; font-weight: 750; }
        .chart-row { display: grid; grid-template-columns: minmax(120px, 1fr) minmax(100px, 2fr) minmax(140px, 1fr); align-items: center; gap: .75rem; padding: .6rem 0; border-top: 1px solid #e8edf3; }
        .chart-row progress { width: 100%; height: 1.1rem; accent-color: #0f766e; }
        .chart-value { text-align: right; }
        .chart-value span { display: block; color: #475569; font-size: .85rem; }
        .filter-summary { display: flex; flex-wrap: wrap; gap: .5rem 1.5rem; color: #475569; }
        @media (max-width: 650px) {
            header { align-items: flex-start; flex-direction: column; }
            .filters, .summary { grid-template-columns: 1fr; }
            .chart-row { grid-template-columns: 1fr; gap: .35rem; }
            .chart-value { text-align: left; }
        }
        @media print {
            body { background: #fff; }
            header, .no-print { display: none; }
            main { width: 100%; margin: 0; padding: 0; }
            .card { box-shadow: none; break-inside: avoid; }
            .chart-row { break-inside: avoid; }
        }
    </style>
</head>
<body>
<header>
    <h1>ORS Transaction Reports</h1>
    <nav aria-label="Report navigation"><a href="{{ route('home') }}">Home</a><a href="{{ route('dashboard') }}">Dashboard</a></nav>
</header>
<main>
    <section class="card no-print" aria-label="Report filters">
        <h2>Transaction report</h2>
        <p>Reports include matching transactions from all encoders. Select at least one filter to view the summary.</p>
        @if ($errors->any())
            <div class="error" role="alert">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form method="get" action="{{ route('reports.index') }}">
            <div class="filters">
                <div>
                    <label for="office">Office</label>
                    <select id="office" name="office">
                        <option value="">All offices</option>
                        @foreach ($offices as $office)
                            <option value="{{ $office }}" @selected(old('office', $filters['office'] ?? '') === $office)>{{ $office }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="pap">PAP</label>
                    <select id="pap" name="pap">
                        <option value="">All PAPs</option>
                        @foreach ($paps as $pap)
                            <option value="{{ $pap }}" @selected(old('pap', $filters['pap'] ?? '') === $pap)>{{ $pap }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="document_type">Document Type</label>
                    <select id="document_type" name="document_type">
                        <option value="">All document types</option>
                        @foreach ($documentTypes as $documentType)
                            <option value="{{ $documentType }}" @selected(old('document_type', $filters['document_type'] ?? '') === $documentType)>{{ $documentType }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="start_date">Start date</label>
                    <input id="start_date" name="start_date" type="date" value="{{ old('start_date', $filters['start_date'] ?? '') }}">
                </div>
                <div>
                    <label for="end_date">End date</label>
                    <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $filters['end_date'] ?? '') }}">
                </div>
            </div>
            <div class="actions">
                <button class="button" type="submit">Apply filters</button>
                <a class="button secondary" href="{{ route('reports.index') }}">Clear</a>
            </div>
        </form>
        @if ($hasFilters)
            <div class="actions">
                <a class="button" href="{{ route('reports.export', ['format' => 'csv'] + $filters) }}">Export CSV</a>
                <a class="button" href="{{ route('reports.export', ['format' => 'xlsx'] + $filters) }}">Export Excel</a>
                <button class="button secondary" type="button" onclick="window.print()">Print summary</button>
            </div>
            <p>Exports and the printed summary use the applied filters. When opening CSV in a spreadsheet, import code columns as text to preserve their digits.</p>
        @endif
    </section>

    @if ($hasFilters)
    <section class="card" aria-labelledby="summary-heading">
        <h2 id="summary-heading">Transaction report summary</h2>
        <div class="filter-summary">
            <span><strong>Office:</strong> {{ $filters['office'] ?? 'All offices' }}</span>
            <span><strong>PAP:</strong> {{ $filters['pap'] ?? 'All PAPs' }}</span>
            <span><strong>Document type:</strong> {{ $filters['document_type'] ?? 'All document types' }}</span>
            <span><strong>Start date:</strong> {{ $filters['start_date'] ?? 'Any date' }}</span>
            <span><strong>End date:</strong> {{ $filters['end_date'] ?? 'Any date' }}</span>
        </div>
        <div class="summary" style="margin-top: 1rem;">
            <div class="summary-item"><span class="summary-label">Transactions</span><span class="summary-value">{{ number_format((int) $summary->transaction_count) }}</span></div>
            <div class="summary-item"><span class="summary-label">Total amount</span><span class="summary-value">{{ number_format((float) $summary->total_amount, 2) }}</span></div>
        </div>
    </section>

    <section class="card" aria-labelledby="breakdown-heading">
        <h3 id="breakdown-heading">Transactions by document type</h3>
        <p>Share of all matching transactions, with total amount for each type.</p>
        @forelse ($breakdown as $item)
            @php
                $count = (int) $item->transaction_count;
                $total = (int) $summary->transaction_count;
                $label = filled($item->transaction_type) ? $item->transaction_type : 'Not specified';
            @endphp
            <div class="chart-row">
                <strong>{{ $label }}</strong>
                <progress aria-label="{{ $label }}: {{ $count }} of {{ $total }} transactions" value="{{ $count }}" max="{{ max($total, 1) }}">{{ $count }} / {{ $total }}</progress>
                <div class="chart-value">{{ number_format($count) }} ({{ round($count * 100 / $total, 1) }}%)<span>Amount: {{ number_format((float) $item->total_amount, 2) }}</span></div>
            </div>
        @empty
            <p>No transactions match these filters.</p>
        @endforelse
    </section>
    @endif
</main>
</body>
</html>
