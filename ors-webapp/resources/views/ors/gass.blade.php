<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GASS-OFFICE Bulk Upload</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 20px; background: #f3f4f6; color: #111827; font: 14px Arial, sans-serif; }
        .container { max-width: 1150px; margin: 0 auto; padding: 24px; border-top: 5px solid #00695c; border-radius: 10px; background: #fff; box-shadow: 0 4px 16px #0001; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #e5e7eb; }
        h1 { margin: 0; color: #00695c; font-size: 20px; }
        .top-bar p { margin: 5px 0 0; color: #4b5563; font-size: 13px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
        .btn { display: inline-flex; align-items: center; padding: 10px 16px; border: 0; border-radius: 6px; background: #0369a1; color: #fff; font-weight: bold; text-decoration: none; cursor: pointer; }
        .btn-upload { background: #7c3aed; }.btn-print { background: #15803d; }.btn-back { background: #4b5563; }
        .upload-panel { display: flex; flex-wrap: wrap; gap: 12px; align-items: end; margin-bottom: 18px; padding: 16px; border: 1px solid #d1d5db; border-radius: 8px; background: #f8fafc; }
        label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 12px; }
        input { min-height: 38px; padding: 8px; border: 1px solid #cbd5e1; border-radius: 5px; font: inherit; }
        .notice { margin-bottom: 15px; padding: 10px 12px; border-radius: 6px; }
        .success { background: #dcfce7; color: #166534; }.error { background: #fee2e2; color: #991b1b; }
        .summary { display: flex; justify-content: space-between; gap: 10px; margin-bottom: 16px; padding: 12px 16px; border: 1px solid #a7f3d0; border-radius: 8px; background: #ecfdf5; color: #065f46; }
        .table-wrap { overflow-x: auto; border: 1px solid #d1d5db; border-radius: 8px; }
        table.data-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .data-table th { padding: 10px 12px; background: #00695c; color: #fff; text-align: left; white-space: nowrap; }
        .data-table td { padding: 9px 12px; border-bottom: 1px solid #e5e7eb; vertical-align: middle; }
        .badge { padding: 3px 8px; border-radius: 4px; background: #ede9fe; color: #5b21b6; font: bold 12px monospace; }
        .empty { padding: 40px 20px !important; color: #6b7280; text-align: center; }
        .cl-sheet { display: none; width: 210mm; height: 297mm; margin: 20px auto 0 auto; background: #fff; padding: 18mm 18mm; box-shadow: 0 0 10px rgba(0, 0, 0, 0.15); flex-direction: column; justify-content: space-between; font-family: Arial, Calibri, sans-serif; font-size: 9.5pt; color: #000; }
        .cl-header-table { width: 100%; border-collapse: collapse; margin-left: 36px; margin-bottom: 10px; }
        .cl-header-table td { border: none !important; padding: 2px 0; font-size: 9.5pt; vertical-align: top; }
        .cl-header-label { width: 185px; font-weight: bold; }
        .cl-header-value { font-weight: normal; }
        .cl-columns { display: flex; gap: 24px; align-items: flex-start; margin-top: 4px; }
        .cl-left-col { width: 58%; padding-left: 36px; }
        .cl-right-col { width: 42%; padding-top: 68px; }
        .cl-item-row { display: flex; align-items: flex-start; gap: 8px; margin-bottom: 7px; line-height: 1.3; }
        .cl-box { display: inline-flex; align-items: center; justify-content: center; width: 12px; height: 12px; border: 1px solid #333; font-size: 10px; font-weight: bold; flex-shrink: 0; margin-top: 2px; }
        .cl-req-title { margin-bottom: 8px; font-weight: bold; text-transform: uppercase; font-size: 9pt; }
        .cl-footnote { margin-top: 10px; padding-left: 36px; font-size: 8.5pt; font-weight: bold; line-height: 1.35; }
        .cl-qr-section { padding-left: 36px; margin-top: 18px; margin-bottom: 10px; }
        .cl-qr-img { width: 155px; height: 155px; object-fit: contain; display: block; margin-bottom: 12px; }
        .cl-control-row { font-weight: bold; font-size: 9.5pt; }
        @page { size: A4 portrait; margin: 0; }
        @media print {
            body { padding: 0; background: #fff; }
            .no-print { display: none !important; }
            .cl-sheet { display: flex !important; width: 210mm; height: 297mm; margin: 0; padding: 12mm 15mm; background: #fff; box-shadow: none; page-break-before: always; break-before: page; page-break-inside: avoid; break-inside: avoid; }
            .cl-sheet:first-of-type { page-break-before: auto; break-before: auto; }
        }
        @media (max-width: 600px) { body { padding: 8px; }.container { padding: 16px; }.summary { flex-direction: column; } }
    </style>
</head>
<body>
<main class="container no-print">
    <div class="top-bar">
        <div><h1>GASS-OFFICE Bulk Upload</h1><p>Upload GASS transaction records in bulk using an Excel or CSV file.</p></div>
        <div class="actions">
            <a class="btn btn-back" href="{{ route('ors.index') }}">Back to ORS</a>
            <a class="btn" href="{{ route('ors.gass.template') }}">Download Template (.xlsx)</a>
            @if ($uploadBatchRecords->isNotEmpty())
                <a class="btn btn-print" href="{{ route('ors.gass', ['printChecklists' => 1]) }}">Print Uploaded Batch ({{ $uploadBatchRecords->count() }})</a>
            @endif
        </div>
    </div>

    @if (session('success'))<div class="notice success" role="status">{{ session('success') }}</div>@endif
    @if ($errors->any())
        <div class="notice error" role="alert">
            <strong>Upload could not be completed:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="upload-panel" method="post" action="{{ route('ors.gass.import') }}" enctype="multipart/form-data">
        @csrf
        <div><label for="gass-file">GASS spreadsheet</label><input id="gass-file" name="file" type="file" accept=".xlsx,.csv,.txt" required></div>
        <button class="btn btn-upload" type="submit">Upload spreadsheet</button>
    </form>
    <p>Enter PAP and UACS codes as text in the Excel template. For CSV files, import those columns as text in your spreadsheet application before editing.</p>

    <div class="summary"><span><b>Showing:</b> GASS transactions</span><span><b>Total checklists:</b> {{ number_format($records->total()) }}</span></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>#</th><th>GASS ID</th><th>Payee</th><th>Office / RC</th><th>Transaction Type</th><th>Particulars</th><th>Amount</th><th>Date Created</th><th>Print</th></tr></thead>
            <tbody>
            @forelse ($records as $record)
                <tr>
                    <td>{{ $loop->iteration }}</td><td><span class="badge">{{ $record->id_no }}</span></td>
                    <td>{{ $record->payee }}</td><td>{{ $record->office }}{{ $record->rc_code ? ' / '.$record->rc_code : '' }}</td>
                    <td>{{ $record->transaction_type }}</td><td>{{ $record->particulars }}</td>
                    <td style="text-align:right">{{ number_format((float) $record->amount, 2) }}</td><td>{{ $record->date_created?->format('Y-m-d') }}</td>
                    <td><a href="{{ route('ors.print', ['record' => $record, 'type' => 'checklist']) }}">Checklist</a></td>
                </tr>
            @empty
                <tr><td class="empty" colspan="9">No GASS records have been uploaded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $records->links() }}</div>
</main>

@if ($printChecklists)
    @foreach ($printRecords as $record)
        @include('ors._checklist-sheet', ['record' => $record, 'requirements' => $checklistRequirements->get($record->getKey(), [])])
    @endforeach
    @if ($printRecords->isNotEmpty())
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
@endif
</body>
</html>
