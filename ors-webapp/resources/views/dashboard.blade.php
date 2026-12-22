<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Transactional Documents Dashboard</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f6fa; color: #172033; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
        header { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 1rem max(1rem, calc((100% - 1500px) / 2)); background: #0f4c5c; color: #fff; }
        header h1 { margin: 0; font-size: 1.15rem; }
        header nav { display: flex; align-items: center; flex-wrap: wrap; gap: .75rem; }
        header a { color: #fff; text-decoration: none; }
        header form { margin: 0; }
        header button { padding: .5rem .75rem; border: 0; border-radius: 6px; background: #fff; color: #0f4c5c; font: inherit; cursor: pointer; }
        main { width: min(1500px, 100%); margin: 1.5rem auto; padding: 0 1rem; }
        .page-heading { margin-bottom: 1rem; }
        .page-heading h2 { margin: 0 0 .35rem; font-size: 1.4rem; }
        .page-heading p { margin: 0; color: #64748b; }
        .card { margin-bottom: 1rem; padding: 1rem; border: 1px solid #dbe3ec; border-radius: 10px; background: #fff; box-shadow: 0 4px 14px #1720330a; }
        .filters { display: grid; grid-template-columns: repeat(3, minmax(160px, 1fr)) auto auto; align-items: end; gap: .75rem; }
        .field { display: flex; flex-direction: column; gap: .35rem; }
        .field label { color: #334155; font-size: .82rem; font-weight: 650; }
        .field select, .field input { width: 100%; min-height: 40px; padding: .5rem .65rem; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; color: inherit; font: inherit; }
        .search-field { margin-bottom: 1rem; }
        .button { display: inline-flex; min-height: 40px; align-items: center; justify-content: center; padding: .55rem .85rem; border: 0; border-radius: 6px; background: #0f766e; color: #fff; font: inherit; font-weight: 650; text-decoration: none; white-space: nowrap; cursor: pointer; }
        .button.secondary { background: #475569; }
        .button.export { background: #15803d; }
        .summary { display: grid; grid-template-columns: repeat(2, minmax(160px, 1fr)); gap: .75rem; }
        .summary-item { padding: .8rem 1rem; border: 1px solid #dbe3ec; border-radius: 8px; background: #f8fafc; }
        .summary-label { display: block; margin-bottom: .2rem; color: #64748b; font-size: .8rem; }
        .summary-value { color: #0f4c5c; font-size: 1.25rem; font-weight: 750; }
        .completeness h3 { margin: 0 0 .35rem; }
        .completeness p { margin: 0 0 1rem; color: #64748b; font-size: .85rem; }
        .progress-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .75rem; }
        .progress-item { padding: .8rem 1rem; border: 1px solid #dbe3ec; border-radius: 8px; background: #f8fafc; }
        .progress-item label { display: block; font-weight: 650; }
        .progress-item progress { display: block; width: 100%; height: 1rem; margin: .6rem 0; accent-color: #0f766e; }
        .progress-item span { color: #475569; font-size: .85rem; }
        .search-status { min-height: 1.25rem; margin: .5rem 0 0; color: #9a3412; font-size: .85rem; }
        .table-wrap { overflow: auto; border: 1px solid #dbe3ec; border-radius: 8px; background: #fff; }
        table { width: 100%; min-width: 1250px; border-collapse: collapse; font-size: .85rem; }
        th, td { padding: .65rem .7rem; border-bottom: 1px solid #e8edf3; text-align: left; vertical-align: top; }
        th { position: sticky; top: 0; background: #edf4f5; color: #164e63; white-space: nowrap; }
        td.amount { text-align: right; white-space: nowrap; }
        .empty { padding: 2rem; color: #64748b; text-align: center; }
        .pagination { margin-top: 1rem; }
        .pagination svg { width: 1.25rem; height: 1.25rem; vertical-align: middle; }
        @media (max-width: 900px) { .filters { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 560px) { header { align-items: flex-start; flex-direction: column; } .filters, .summary, .progress-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<header>
    <h1>ORS Transaction Dashboard</h1>
    <nav aria-label="Dashboard navigation">
        <a href="{{ route('home') }}">Home</a>
        <a href="{{ route('ors.index') }}">ORS Records</a>
        <a href="{{ route('ors.gass') }}">GASS-OFFICE</a>
        <span>{{ auth()->user()->name }}</span>
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Log out</button></form>
    </nav>
</header>

<main>
    <div class="page-heading">
        <h2>Transactional Documents</h2>
        <p>{{ auth()->user()->is_admin ? 'Review transactions across all offices.' : 'Review transactions you encoded.' }} Filter the list or export a summary with matching records.</p>
    </div>

    <section class="card" aria-label="Transaction filters">
        <form id="dashboard-filters" method="get" action="{{ route('dashboard') }}">
            <div class="field search-field">
                <label for="search">Search transactions</label>
                <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" maxlength="255" placeholder="Search ORS number, payee, office, or RC code">
            </div>
            @if (auth()->user()->is_admin)
            <div class="filters">
                <div class="field">
                    <label for="office">Office</label>
                    <select id="office" name="office">
                        <option value="">All offices</option>
                        @foreach ($offices as $office)
                            <option value="{{ $office }}" @selected(($filters['office'] ?? '') === $office)>{{ $office }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="pap">PAP</label>
                    <select id="pap" name="pap">
                        <option value="">All PAPs</option>
                        @foreach ($paps as $pap)
                            <option value="{{ $pap }}" @selected(($filters['pap'] ?? '') === $pap)>{{ $pap }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="document_type">Document Type</label>
                    <select id="document_type" name="document_type">
                        <option value="">All document types</option>
                        @foreach ($documentTypes as $documentType)
                            <option value="{{ $documentType }}" @selected(($filters['document_type'] ?? '') === $documentType)>{{ $documentType }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="button">Apply filters</button>
                <a href="{{ route('dashboard') }}" class="button secondary">Clear</a>
            </div>
            @endif
            <p id="search-status" class="search-status" role="status" aria-live="polite"></p>
        </form>
    </section>

    <div id="dashboard-results">
    @if (auth()->user()->is_admin)
    <section class="card summary" aria-label="Filtered transaction summary">
        <div class="summary-item">
            <span class="summary-label">Transactions</span>
            <span class="summary-value">{{ number_format((int) $summary->transaction_count) }}</span>
        </div>
        <div class="summary-item">
            <span class="summary-label">Total Amount</span>
            <span class="summary-value">{{ number_format((float) $summary->total_amount, 2) }}</span>
        </div>
    </section>

    <section class="card completeness" aria-labelledby="completeness-heading">
        <h3 id="completeness-heading">Budget processing completeness</h3>
        <p>Based on all filtered transactions. Records without a production match are included in the total.</p>
        <div class="progress-grid">
            @foreach (['received_count' => 'Received by Budget', 'released_count' => 'Released from Budget', 'complete_count' => 'Received and Released'] as $key => $label)
                @php
                    $count = (int) $completeness->{$key};
                    $total = (int) $summary->transaction_count;
                    $percent = $total > 0 ? round($count * 100 / $total, 1) : 0;
                @endphp
                <div class="progress-item">
                    <label for="{{ $key }}">{{ $label }}</label>
                    <progress id="{{ $key }}" value="{{ $count }}" max="{{ max($total, 1) }}">{{ $percent }}%</progress>
                    <span>{{ number_format($count) }} / {{ number_format($total) }} ({{ $percent }}%)</span>
                </div>
            @endforeach
        </div>
    </section>
    @endif

    <section class="card" aria-label="Transactional document records">
        <form method="get" action="{{ route('dashboard.export') }}">
            <input type="hidden" name="search" value="{{ $filters['search'] ?? '' }}">
            <input type="hidden" name="office" value="{{ $filters['office'] ?? '' }}">
            <input type="hidden" name="pap" value="{{ $filters['pap'] ?? '' }}">
            <input type="hidden" name="document_type" value="{{ $filters['document_type'] ?? '' }}">
            <button type="submit" class="button export">Export summary and filtered Excel</button>
        </form>

        <div class="table-wrap" style="margin-top: 1rem;">
            <table>
                <thead>
                    <tr>
                        <th>ORS No.</th><th>Date Created</th><th>Payee</th><th>Office</th><th>RC Code</th>
                        <th>Document Type</th><th>PAP</th><th>Object Code</th><th>Particulars</th><th>Amount</th>
                        <th>ORS Status</th><th>Time Encoded</th><th>Released from Budget</th><th>NORSA Received</th><th>NORSA Released</th><th>Received By</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($records as $record)
                    @php($tracking = $trackingRecords->get($record->id_no))
                    <tr>
                        <td>{{ $record->id_no }}</td>
                        <td>{{ $record->date_created?->format('Y-m-d') }}</td>
                        <td>{{ $record->payee }}</td>
                        <td>{{ $record->office }}</td>
                        <td>{{ $record->rc_code }}</td>
                        <td>{{ $record->transaction_type }}</td>
                        <td>{{ $record->pap }}</td>
                        <td>{{ $record->object_code }}</td>
                        <td>{{ $record->particulars }}</td>
                        <td class="amount">{{ number_format((float) $record->amount, 2) }}</td>
                        <td>{{ $tracking->status ?? '-' }}</td>
                        <td>{{ $tracking->encoded_at ?? '-' }}</td>
                        <td>{{ $tracking->released_at ?? '-' }}</td>
                        <td>{{ $tracking->norsa_received_at ?? '-' }}</td>
                        <td>{{ $tracking->norsa_released_at ?? '-' }}</td>
                        <td>{{ $tracking->received_by ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td class="empty" colspan="16">No transactions match these filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $records->links() }}</div>
    </section>
    </div>
</main>
<script>
    const filterForm = document.getElementById('dashboard-filters');
    const searchInput = document.getElementById('search');
    const searchStatus = document.getElementById('search-status');
    let searchTimer;
    let searchRequest;

    searchInput.addEventListener('input', () => {
        clearTimeout(searchTimer);
        if (searchRequest) searchRequest.abort();
        searchStatus.textContent = 'Updating results...';
        searchTimer = setTimeout(async () => {
            const request = new AbortController();
            searchRequest = request;
            const url = new URL(filterForm.action);
            url.search = new URLSearchParams(new FormData(filterForm)).toString();
            try {
                const response = await fetch(url, { signal: request.signal });
                if (!response.ok) throw new Error('Dashboard request failed');
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const results = page.getElementById('dashboard-results');
                if (!results) throw new Error('Dashboard results missing');
                document.getElementById('dashboard-results').replaceWith(results);
                history.replaceState(null, '', url);
                searchStatus.textContent = 'Results updated.';
            } catch (error) {
                if (error.name !== 'AbortError') {
                    searchStatus.textContent = 'Could not update results. Use Apply filters to try again.';
                }
            }
        }, 350);
    });
</script>
</body>
</html>
