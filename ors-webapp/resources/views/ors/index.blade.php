<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ORS Records Portal</title>
    <style>
        :root { color-scheme: light; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #172033; background: #f3f6fa; }
        * { box-sizing: border-box; }
        body { margin: 0; }
        header { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 1rem max(1rem, calc((100% - 1440px) / 2)); background: #0f4c5c; color: #fff; }
        header h1 { margin: 0; font-size: 1.2rem; }
        header form { margin: 0; }
        button, .button { border: 0; border-radius: 7px; padding: .65rem 1rem; background: #0f766e; color: white; font: inherit; font-weight: 650; cursor: pointer; text-decoration: none; }
        header button { background: #fff; color: #0f4c5c; }
        main { width: min(1440px, 100%); margin: 1.5rem auto; padding: 0 1rem; }
        .card { margin-bottom: 1.25rem; padding: 1.25rem; border: 1px solid #dbe3ec; border-radius: 12px; background: #fff; box-shadow: 0 5px 18px #17203308; }
        h2 { margin: 0 0 .75rem; font-size: 1.1rem; }
        .notice { margin-bottom: 1rem; padding: .8rem 1rem; border-radius: 8px; }
        .public-notice { border: 1px solid #facc15; background: #fefce8; color: #854d0e; }
        .success { background: #dcfce7; color: #166534; }
        .validation { background: #fee2e2; color: #991b1b; }
        .validation ul { margin: .25rem 0 0; padding-left: 1.2rem; }
        .table-head { display: flex; justify-content: space-between; align-items: end; gap: 1rem; margin-bottom: 1rem; }
        .table-head h2 { margin: 0; }
        .search { display: flex; gap: .5rem; }
        .search input { width: min(320px, 55vw); }
        .table-wrap { overflow: auto; border: 1px solid #dbe3ec; border-radius: 8px; }
        .records-table { width: 100%; min-width: 2200px; border-collapse: collapse; font-size: .85rem; }
        .records-table th, .records-table td { padding: .65rem .7rem; border-bottom: 1px solid #e8edf3; text-align: left; vertical-align: top; }
        .records-table th { position: sticky; top: 0; background: #edf4f5; color: #164e63; white-space: nowrap; }
        .records-table tbody tr:hover { background: #f8fafc; }
        .records-table td.amount { text-align: right; white-space: nowrap; }
        .muted { color: #64748b; }
        .pagination { margin-top: 1rem; }
        .pagination svg { width: 1.25rem; height: 1.25rem; vertical-align: middle; }
        .error { margin-top: .25rem; color: #b91c1c; font-size: .82rem; }
        .saved-actions { display: flex; flex-wrap: wrap; gap: .6rem; margin-bottom: 1rem; }
        .saved-actions a { display: inline-block; padding: .65rem 1rem; border-radius: 7px; background: #15803d; color: #fff; font-weight: 650; text-decoration: none; }
        .record-actions { display: flex; flex-wrap: wrap; gap: .5rem; white-space: nowrap; }
        .record-actions a { padding: .35rem .5rem; border-radius: 5px; background: #0f766e; color: #fff; font-size: .78rem; text-decoration: none; }
        .entry-workspace { display: flex; align-items: flex-start; justify-content: center; gap: 20px; margin: 1.25rem auto 2rem; }
        .left-control-box { position: sticky; top: 24px; flex: 0 0 260px; display: flex; flex-direction: column; gap: 12px; padding: 18px; border: 1px solid #d0d7de; border-top: 4px solid #00695c; border-radius: 10px; background: #fff; box-shadow: 0 4px 16px #0002; font-family: Arial, sans-serif; }
        .left-control-box h2 { margin: 0; padding-bottom: 8px; border-bottom: 1px solid #e5e7eb; color: #00695c; font-size: 14px; }
        .control-group { display: flex; flex-direction: column; gap: 5px; }
        .control-group label { color: #374151; font-size: 12px; font-weight: bold; }
        .control-group input, .control-group select { width: 100%; min-height: 38px; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 6px; background: #f8fafc; color: #111827; font: 13px Arial, sans-serif; }
        .control-divider { width: 100%; border: 0; border-top: 1px solid #e5e7eb; }
        .control-button { width: 100%; padding: 10px 12px; border: 0; border-radius: 6px; background: #00695c; color: white; font: bold 13px Arial, sans-serif; text-align: center; text-decoration: none; cursor: pointer; }
        .control-button:disabled { opacity: .5; cursor: not-allowed; }
        .control-button.print { background: #198754; }
        .control-button.gass { background: #7c3aed; }
        .control-hint { color: #6b7280; font: 11px/1.4 Arial, sans-serif; text-align: center; }
        .lookup-preview { max-height: 150px; overflow-y: auto; padding: 8px; border: 1px solid #e5e7eb; border-radius: 6px; color: #4b5563; font: 11px/1.4 Arial, sans-serif; }
        .lookup-preview-item { display: flex; gap: 6px; margin-bottom: 5px; }
        .lookup-preview-item:last-child { margin-bottom: 0; }
        .lookup-preview-box { flex: 0 0 11px; height: 11px; margin-top: 2px; border: 1px solid #64748b; }
        .a4-sheet { display: flex; flex: 0 0 210mm; width: 210mm; height: 297mm; flex-direction: column; margin: 0; padding: 7mm 9mm; background: #fff; box-shadow: 0 0 10px #0003; color: #000; font: 9.5pt "Times New Roman", Times, serif; }
        .appendix-label { margin-bottom: 4px; text-align: right; font-size: 11pt; font-style: italic; }
        .ors-form-box { display: flex; width: 100%; min-height: 0; flex: 1; flex-direction: column; border: 2px solid #000; }
        .ors-fields { display: contents; }
        .a4-sheet table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .a4-sheet td, .a4-sheet th { padding: 3px 5px; border: 1px solid #000; vertical-align: top; }
        .header-table { flex: 0 0 auto; }
        .header-table td { border-top: 0; border-bottom: 1.5px solid #000; vertical-align: middle; }
        .logo-cell { width: 14%; padding: 6px; border-right: 0 !important; border-left: 0 !important; text-align: center; }
        .logo-cell img { width: 58px; height: 58px; object-fit: contain; }
        .title-cell { width: 52%; border-left: 0 !important; text-align: center; }
        .title-main { font-size: 12pt; font-weight: bold; letter-spacing: .5px; }
        .title-sub { margin-top: 4px; font-size: 10pt; }
        .title-entity { margin-top: 6px; font-size: 10pt; font-weight: bold; }
        .serial-cell { width: 34%; padding: 6px 10px; border-right: 0 !important; vertical-align: middle !important; }
        .serial-row { display: flex; flex-wrap: nowrap; align-items: flex-end; gap: 4px; margin-bottom: 6px; font-size: 9pt; }
        .serial-row:last-child { margin-bottom: 0; }
        .serial-label { flex: 0 0 78px; }
        .serial-line { flex: 1; min-width: 0; min-height: 16px; overflow: hidden; border-bottom: 1px solid #000; white-space: nowrap; }
        .serial-line input { width: 100%; min-height: 14px; padding: 0 2px; border: 0; outline: 0; background: transparent; color: #000; font: 9pt "Times New Roman", Times, serif; white-space: nowrap; }
        .info-table { flex: 0 0 auto; }
        .info-label { width: 16%; text-align: center; vertical-align: middle !important; }
        .payee-office-cell { padding: 3px 6px !important; }
        .inline-input { width: 100%; min-height: 20px; padding: 2px 0; border: 0; outline: 0; background: transparent; color: #000; font: 9.5pt "Times New Roman", Times, serif; }
        .main-grid { display: flex; min-height: 0; flex: 1; flex-direction: column; }
        .main-grid thead { flex: 0 0 auto; }
        .main-grid tbody { display: flex; min-height: 0; flex: 1; }
        .main-grid tr { display: flex; width: 100%; }
        .main-grid th, .main-grid td { display: block; }
        .main-grid th { padding: 5px 3px; border-bottom: 1.5px solid #000; font-size: 9.5pt; font-weight: normal; text-align: center; vertical-align: middle; }
        .col-rc { width: 16%; }.col-part { width: 39%; }.col-mfo { width: 14%; }.col-uacs { width: 13%; }.col-amt { width: 18%; }
        .body-row { flex: 1; }
        .body-row td { position: relative; height: 100%; padding: 8px 5px 4px; }
        .paper-input, .paper-select, .paper-textarea { width: 100%; min-height: 18px; padding: 0; border: 0; outline: 0; background: transparent; color: #000; font: 9.5pt "Times New Roman", Times, serif; }
        .paper-input, .paper-select { text-align: center; }
        .paper-select { appearance: none; }
        .paper-textarea { height: 100%; min-height: 110px; resize: none; line-height: 1.25; text-align: left; }
        .particulars-wrap { display: flex; height: 100%; flex-direction: column; justify-content: space-between; }
        .activity-code-box { margin-bottom: 18px; font-size: 9pt; }
        .activity-code-box input { width: 66%; border: 0; border-bottom: 1px solid #000; outline: 0; background: transparent; font: 9pt "Times New Roman", Times, serif; }
        .total-label-bottom { text-align: right; font-size: 9.5pt; font-weight: bold; }
        .amount-wrap { display: flex; height: 100%; flex-direction: column; justify-content: space-between; }
        .amount-input { width: 100%; padding: 0; border: 0; outline: 0; background: transparent; color: #000; font: 9.5pt "Times New Roman", Times, serif; text-align: right; }
        .total-value-bottom { text-align: right; font-size: 9.5pt; font-weight: bold; }
        .cert-table { flex: 0 0 auto; }
        .cert-table td { width: 50%; padding: 0; border-top: 1.5px solid #000; vertical-align: top; }
        .cert-table tr:first-child td { border-bottom: 0; }
        .cert-table tr:nth-child(2) td { border-top: 0; }
        .cert-header { display: flex; min-height: 58px; align-items: flex-start; }
        .box-letter { flex: 0 0 34px; padding: 2px 5px; border-right: 1px solid #000; border-bottom: 1px solid #000; font-weight: bold; }
        .cert-text { padding: 4px 8px; font-size: 8.8pt; line-height: 1.3; text-align: justify; }
        .sig-block { padding: 18px 12px 10px 6px; font-size: 9pt; }
        .sig-row { display: flex; align-items: flex-end; margin-bottom: 9px; }
        .sig-label { flex: 0 0 78px; }
        .sig-colon { flex: 0 0 12px; }
        .sig-line { flex: 1; min-width: 0; min-height: 15px; border-bottom: 1px solid #000; }
        .sig-line input { width: 100%; min-height: 14px; border: 0; outline: 0; background: transparent; color: #000; font: 9pt "Times New Roman", Times, serif; text-align: center; }
        .sig-subtext { margin: -7px 0 10px 90px; font-size: 8pt; text-align: center; }
        .status-section { flex: 0 0 auto; }
        .status-banner td { padding: 0; border-top: 1.5px solid #000; border-bottom: 1.5px solid #000; }
        .status-banner-inner { display: flex; align-items: center; }
        .status-letter { flex: 0 0 34px; padding: 2px 5px; border-right: 1px solid #000; font-weight: bold; }
        .status-title { flex: 1; font-size: 9.5pt; font-weight: bold; text-align: center; }
        .status-table th { padding: 3px 2px; font-size: 8.5pt; font-weight: normal; text-align: center; }
        .status-table th.bold-group { font-size: 9pt; font-weight: bold; }
        .status-table th.no-bottom-border { border-bottom: 0; }
        .formula-row td { padding: 2px; border-bottom: 1.5px solid #000; font-size: 8.5pt; text-align: center; }
        .formula-row td.no-top-line { border-top: 0; }
        .status-entry-row td { height: 68px; padding: 4px 6px; text-align: right; vertical-align: middle; }
        .page-footer { margin-top: 8px; text-align: center; font-size: 10pt; }
        .records-card h2 { margin: 0; }
        @media (max-width: 1120px) {
            .entry-workspace { flex-direction: column; align-items: center; }
            .left-control-box { position: static; width: min(210mm, 100%); flex-basis: auto; }
            .left-control-box .control-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        }
        @media (max-width: 850px) {
            header { align-items: flex-start; flex-direction: column; }
            .a4-sheet { flex-basis: auto; width: 100%; height: auto; min-height: 297mm; padding: 5mm; overflow-x: auto; }
            .ors-form-box { min-width: 680px; }
            .left-control-box .control-row { grid-template-columns: 1fr; }
            .table-head { align-items: stretch; flex-direction: column; }
            .search { width: 100%; }
            .search input { width: 100%; }
        }
        @media print {
            @page { size: A4 portrait; margin: 8mm 10mm; }
            body { margin: 0; background: #fff; }
            header, .no-print, .records-card { display: none !important; }
            main { width: 100%; margin: 0; padding: 0; }
            .entry-workspace { display: block; margin: 0; }
            .a4-sheet { flex: 0 0 190mm; width: 190mm; height: 281mm; min-height: 0; margin: 0; padding: 0; overflow: hidden; box-shadow: none; }
            .ors-form-box { width: 100%; min-width: 0; min-height: 0; height: 100%; flex: 1 1 auto; overflow: hidden; }
            .paper-select { appearance: none; }
            .error { display: none !important; }
            input[type=number]::-webkit-inner-spin-button, input[type=number]::-webkit-outer-spin-button { margin: 0; -webkit-appearance: none; }
        }
    </style>
</head>
<body>
<header>
    <h1><a href="{{ route('home') }}" style="color:inherit;text-decoration:none">ORS Records</a></h1>
    <div style="display:flex;align-items:center;gap:.75rem">
        <a class="button" href="{{ route('home') }}" style="background:#fff;color:#0f4c5c">Home</a>
        @if (auth()->user()->is_admin)
            <a class="button" href="{{ route('admin.users.index') }}" style="background:#fff;color:#0f4c5c">Admin</a>
            <a class="button" href="{{ route('admin.settings.index') }}" style="background:#fff;color:#0f4c5c">Settings</a>
            <a class="button" href="{{ route('dashboard') }}" style="background:#fff;color:#0f4c5c">Summary report</a>
        @endif
        <span>{{ auth()->user()->name }}</span>
        <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Log out</button></form>
    </div>
</header>

<main>
    @if (session('success'))
        <div class="notice success no-print" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice validation no-print" role="alert">
            Please correct the following:
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="entry-workspace" id="orsForm" method="post" action="{{ route('ors.store') }}">
        @csrf
        <input type="hidden" name="submission_id" value="{{ old('submission_id', $submissionId) }}">
        <aside class="left-control-box no-print" aria-label="ORS form controls">
            <h2 id="entry-heading">Create ORS record</h2>
            <div class="control-group">
                <label for="transaction_type">Type of Transaction</label>
                <select id="transaction_type" name="transaction_type">
                    <option value="">Select transaction type</option>
                    @if (old('transaction_type') && !in_array(old('transaction_type'), array_column($lookups['checklist'], 'name'), true))
                        <option value="{{ old('transaction_type') }}" selected>{{ old('transaction_type') }}</option>
                    @endif
                    @foreach ($lookups['checklist'] as $transaction)
                        <option value="{{ $transaction['name'] }}" @selected(old('transaction_type') === $transaction['name'])>{{ $transaction['name'] }}</option>
                    @endforeach
                </select>
                @error('transaction_type')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="control-group">
                <label>Checklist requirements</label>
                <div id="checklistPreview" class="lookup-preview" aria-live="polite">Select a transaction type to view requirements.</div>
            </div>
            <div class="control-row">
                <div class="control-group">
                    <label for="allotment_class">Allotment Type</label>
                    <select id="allotment_class" name="allotment_class">
                        <option value="">Select</option>
                        <option value="CURRENT" @selected(old('allotment_class') === 'CURRENT')>Current</option>
                        <option value="CONTINUING" @selected(old('allotment_class') === 'CONTINUING')>Continuing</option>
                    </select>
                </div>
                <div class="control-group">
                    <label for="expense_class">Expense Class</label>
                    <select id="expense_class" name="expense_class">
                        <option value="">Select</option>
                        @foreach (['PS', 'MOOE', 'CO'] as $expenseClass)
                            <option value="{{ $expenseClass }}" @selected(old('expense_class') === $expenseClass)>{{ $expenseClass }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <hr class="control-divider">
            <button class="control-button" id="submitOrs" type="submit" disabled>1. Submit Data</button>
            @if ($savedRecord)
                <a class="control-button print" href="{{ route('ors.print', ['record' => $savedRecord, 'type' => 'single-ors']) }}">Print A4 / Save as PDF</a>
            @else
                <button class="control-button print" type="button" onclick="window.print()">Print A4 / Save as PDF</button>
            @endif
            @if ($savedRecord)
                <a class="control-button print" href="{{ route('ors.print', ['record' => $savedRecord, 'type' => 'ors']) }}">Print ORS + Checklist (3 ORS)</a>
                <a class="control-button print" href="{{ route('ors.print', ['record' => $savedRecord, 'type' => 'checklist']) }}">Print Checklist A4</a>
                <a class="control-button" href="{{ route('ors.print', ['record' => $savedRecord, 'type' => 'dv']) }}">Print DV (3 copies)</a>
            @endif
            <a class="control-button" href="{{ route('ors.index') }}">Create New ORS</a>
            <div class="control-hint" id="orsEntryHint">Select a transaction type, allotment type, and expense class to fill out the ORS form.</div>
            <hr class="control-divider">
        </aside>

        <section class="a4-sheet" aria-label="Appendix 11 ORS document">
            <div class="appendix-label">Appendix 11</div>
            <div class="ors-form-box">
                <fieldset class="ors-fields" id="orsFields" aria-describedby="orsEntryHint" disabled>
                <table class="header-table">
                    <tr>
                        <td class="logo-cell">
                            <img src="https://drive.google.com/thumbnail?id=1RCBLILwMihAmziUVcBQMFMrb6EwysC_s&amp;sz=w1000" alt="DepEd Logo">
                        </td>
                        <td class="title-cell">
                            <div class="title-main">OBLIGATION REQUEST AND STATUS</div>
                            <div class="title-sub">DEPARTMENT OF EDUCATION</div>
                            <div class="title-entity">Entity Name</div>
                        </td>
                        <td class="serial-cell">
                            <div class="serial-row">
                                <span class="serial-label">Serial No. :</span>
                                <div class="serial-line"><input id="serial_no" name="serial_no" type="text" value="{{ old('serial_no') }}" maxlength="100">@error('serial_no')<div class="error">{{ $message }}</div>@enderror</div>
                            </div>
                            <div class="serial-row"><span class="serial-label">Date :</span><div class="serial-line"></div></div>
                            <div class="serial-row">
                                <span class="serial-label">Fund Cluster :</span>
                                <div class="serial-line"><input id="fund_cluster" name="fund_cluster" type="text" value="{{ old('fund_cluster') }}" maxlength="100">@error('fund_cluster')<div class="error">{{ $message }}</div>@enderror</div>
                            </div>
                        </td>
                    </tr>
                </table>

                <table class="info-table">
                    <tr>
                        <td class="info-label">Payee</td>
                        <td class="payee-office-cell"><input id="payee" name="payee" class="inline-input" type="text" value="{{ old('payee') }}" maxlength="255" required>@error('payee')<div class="error">{{ $message }}</div>@enderror</td>
                    </tr>
                    <tr>
                        <td class="info-label">Office</td>
                        <td class="payee-office-cell">
                            <input id="office" name="office" class="inline-input" list="officeOptions" type="text" value="{{ old('office') }}" maxlength="255" required>
                            <datalist id="officeOptions">
                                @foreach ($lookups['offices'] as $office)
                                    <option value="{{ $office }}"></option>
                                @endforeach
                            </datalist>
                            @error('office')<div class="error">{{ $message }}</div>@enderror
                        </td>
                    </tr>
                    <tr>
                        <td class="info-label">Address</td>
                        <td style="padding:4px 6px;font-size:9.5pt">DepEd Central Office, DepEd Complex, Meralco Ave., Pasig City</td>
                    </tr>
                </table>

                <table class="main-grid">
                    <thead>
                        <tr>
                            <th class="col-rc">Responsibility Center</th>
                            <th class="col-part">Particulars</th>
                            <th class="col-mfo">MFO/PAP</th>
                            <th class="col-uacs">UACS Object<br>Code</th>
                            <th class="col-amt">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="body-row">
                            <td class="col-rc">
                                <select class="paper-select" id="rc_code" name="rc_code" aria-label="Responsibility Center" required>
                                    <option value="">Select RC</option>
                                    @if (old('rc_code') && !isset($lookups['rc'][old('rc_code')]))
                                        <option value="{{ old('rc_code') }}" selected>{{ old('rc_code') }}</option>
                                    @endif
                                    @foreach ($lookups['rc'] as $code => $entry)
                                        <option value="{{ $code }}" @selected(old('rc_code') === $code)>{{ $code }}</option>
                                    @endforeach
                                </select>
                                <div id="rcSubCode" style="margin-top: 14px; font-size: 9.5pt; text-align: center;"></div>
                                @error('rc_code')<div class="error">{{ $message }}</div>@enderror
                            </td>
                            <td class="col-part">
                                <div class="particulars-wrap">
                                    <textarea class="paper-textarea" id="particulars" name="particulars" maxlength="10000" aria-label="Particulars" required>{{ old('particulars') }}</textarea>
                                    @error('particulars')<div class="error">{{ $message }}</div>@enderror
                                    <div>
                                        <div class="activity-code-box" id="activityCodeBox" @if(old('expense_class') === 'PS') style="display:none" @endif>Activity Code: <input id="activity_code" name="activity_code" type="text" value="{{ old('activity_code') }}" maxlength="100" aria-label="Activity Code" @if(old('expense_class') !== 'PS') required @endif>@error('activity_code')<div class="error">{{ $message }}</div>@enderror</div>
                                        <div class="total-label-bottom">Total</div>
                                    </div>
                                </div>
                            </td>
                            <td class="col-mfo">
                                <select class="paper-select" id="pap" name="pap" aria-label="MFO/PAP" required>
                                    <option value="">Select MFO/PAP</option>
                                    @foreach ($lookups['pap'] as $pap)
                                        <option value="{{ $pap['code'] }}" @selected(old('pap') === $pap['code'])>{{ $pap['code'] }}{{ $pap['label'] !== '' ? ' - '.$pap['label'] : '' }}</option>
                                    @endforeach
                                    @if (old('pap') && !collect($lookups['pap'])->contains('code', old('pap')))
                                        <option value="{{ old('pap') }}" selected>{{ old('pap') }}</option>
                                    @endif
                                </select>
                                @error('pap')<div class="error">{{ $message }}</div>@enderror
                            </td>
                            <td class="col-uacs">
                                <select class="paper-select" id="object_code" name="object_code" aria-label="UACS Object Code">
                                    <option value="">Select UACS</option>
                                    @foreach ($lookups['uacs'] as $uacs)
                                        <option value="{{ $uacs['code'] }}" data-code="{{ $uacs['code'] }}" data-label="{{ $uacs['label'] }}" @selected(old('object_code') === $uacs['code'])>{{ $uacs['code'] }}{{ $uacs['label'] !== '' ? ' - '.$uacs['label'] : '' }}</option>
                                    @endforeach
                                    @if (old('object_code') && !collect($lookups['uacs'])->contains('code', old('object_code')))
                                        <option value="{{ old('object_code') }}" selected>{{ old('object_code') }}</option>
                                    @endif
                                </select>
                                @error('object_code')<div class="error">{{ $message }}</div>@enderror
                            </td>
                            <td class="col-amt">
                                <div class="amount-wrap">
                                    <input class="amount-input" id="amount" name="amount" type="number" min="0.01" step="0.01" value="{{ old('amount') }}" aria-label="Amount" required>
                                    @error('amount')<div class="error">{{ $message }}</div>@enderror
                                    <div class="total-value-bottom" id="totalAmount">-</div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <table class="cert-table">
                    <tr>
                        <td><div class="cert-header"><div class="box-letter">A.</div><div class="cert-text"><b>Certified:</b> Charges to appropriation/allotment are necessary, lawful and under my direct supervision; and supporting documents valid, proper and legal</div></div></td>
                        <td><div class="cert-header"><div class="box-letter">B.</div><div class="cert-text"><b>Certified:</b> Allotment available and obligated for the purpose/adjustment necessary as indicated above</div></div></td>
                    </tr>
                    <tr>
                        <td>
                            <div class="sig-block">
                                <div class="sig-row"><span class="sig-label">Signature</span><span class="sig-colon">:</span><div class="sig-line"></div></div>
                                <div class="sig-row"><span class="sig-label">Printed Name</span><span class="sig-colon">:</span><div class="sig-line"><input id="head_incharge" name="head_incharge" type="text" value="{{ old('head_incharge') }}" maxlength="255" required></div></div>
                                <div class="sig-row"><span class="sig-label">Position</span><span class="sig-colon">:</span><div class="sig-line"><input id="head_position" name="head_position" type="text" value="{{ old('head_position') }}" maxlength="255" required></div></div>
                                <div class="sig-subtext">Head, Requesting Office/Authorized Representative</div>
                            </div>
                        </td>
                        <td>
                            <div class="sig-block">
                                <div class="sig-row"><span class="sig-label">Signature</span><span class="sig-colon">:</span><div class="sig-line"></div></div>
                                <div class="sig-row"><span class="sig-label">Printed Name</span><span class="sig-colon">:</span><div class="sig-line"><input id="budget_chief" name="budget_chief" type="text" value="{{ old('budget_chief') }}" maxlength="255" required></div></div>
                                <div class="sig-row"><span class="sig-label">Position</span><span class="sig-colon">:</span><div class="sig-line"><input id="designation" name="designation" type="text" value="{{ old('designation') }}" maxlength="255" required></div></div>
                                <div class="sig-subtext">Head, Budget Division/Unit/Authorized Representative</div>
                            </div>
                        </td>
                    </tr>
                </table>

                <div class="status-section">
                    <table><tr class="status-banner"><td><div class="status-banner-inner"><div class="status-letter">C.</div><div class="status-title">STATUS OF OBLIGATION</div></div></td></tr></table>
                    <table class="status-table">
                        <tr><th colspan="3" class="bold-group" style="width:42%">Reference</th><th colspan="5" class="bold-group" style="width:58%">Amount</th></tr>
                        <tr>
                            <th rowspan="2" class="no-bottom-border" style="width:9%">Date</th>
                            <th rowspan="2" class="no-bottom-border" style="width:19%">Particulars</th>
                            <th rowspan="2" class="no-bottom-border" style="width:14%">ORS/JEV/Check/<br>ADA/TRA No.</th>
                            <th rowspan="2" style="width:12%">Obligation</th><th rowspan="2" style="width:11%">Payable</th>
                            <th rowspan="2" style="width:11%">Payment</th><th colspan="2" style="width:24%">Balance</th>
                        </tr>
                        <tr><th style="width:12%">Not Yet Due</th><th style="width:12%">Due and<br>Demandable</th></tr>
                        <tr class="formula-row"><td class="no-top-line"></td><td class="no-top-line"></td><td class="no-top-line"></td><td>(a)</td><td>(b)</td><td>(c)</td><td>(a-b)</td><td>(b-c)</td></tr>
                        <tr class="status-entry-row"><td></td><td></td><td></td><td id="statusObligation">-</td><td></td><td></td><td></td><td></td></tr>
                    </table>
                </div>
                </fieldset>
            </div>
            <div class="page-footer">42</div>
        </section>
    </form>

    <section class="card records-card no-print" aria-labelledby="records-heading">
        <div class="table-head">
            <h2 id="records-heading">{{ auth()->user()->is_admin ? 'All ORS records' : 'Saved records' }}</h2>
            <form class="search" method="get" action="{{ route('ors.index') }}">
                <input type="search" name="search" value="{{ $search }}" placeholder="Search ID, payee, office, RC">
                <button type="submit">Search</button>
            </form>
        </div>
        <div class="table-wrap">
            <table class="records-table">
                <thead><tr>
                    <th>ID no.</th><th>Payee</th><th>Office</th><th>RC Code</th><th>Particulars</th><th>PAP</th><th>Object Code</th><th>Amount</th><th>Activity Code</th><th>Head In-Charge</th><th>Date Created</th><th>Head Position</th><th>Budget Chief</th><th>Designation</th><th>Serial No.</th><th>Fund Cluster</th><th>Type of Transaction</th><th>Allotment Class</th><th>Expense Class</th><th>Email</th><th>Print</th>
                </tr></thead>
                <tbody>
                @forelse ($records as $record)
                    <tr>
                        <td>{{ $record->id_no }}</td><td>{{ $record->payee }}</td><td>{{ $record->office }}</td><td>{{ $record->rc_code }}</td><td>{{ $record->particulars }}</td><td>{{ $record->pap }}</td><td>{{ $record->object_code }}</td><td class="amount">{{ number_format((float) $record->amount, 2) }}</td><td>{{ $record->activity_code }}</td><td>{{ $record->head_incharge }}</td><td>{{ $record->date_created->format('Y-m-d H:i') }}</td><td>{{ $record->head_position }}</td><td>{{ $record->budget_chief }}</td><td>{{ $record->designation }}</td><td>{{ $record->serial_no }}</td><td>{{ $record->fund_cluster }}</td><td>{{ $record->transaction_type }}</td><td>{{ $record->allotment_class }}</td><td>{{ $record->expense_class }}</td><td>{{ $record->email }}</td>
                        <td><div class="record-actions"><a href="{{ route('ors.print', ['record' => $record, 'type' => 'ors']) }}">ORS + Checklist</a><a href="{{ route('ors.print', ['record' => $record, 'type' => 'checklist']) }}">Checklist A4</a><a href="{{ route('ors.print', ['record' => $record, 'type' => 'dv']) }}">DV</a></div></td>
                    </tr>
                @empty
                    <tr><td colspan="21" class="muted">No ORS records found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $records->links() }}</div>
    </section>
</main>
<script>
    const rcLookup = @js($lookups['rc']);
    const transactionChecklist = @js($lookups['checklist']);
    const rcInput = document.getElementById('rc_code');
    const rcSubCode = document.getElementById('rcSubCode');
    const officeInput = document.getElementById('office');
    const transactionInput = document.getElementById('transaction_type');
    const objectCodeInput = document.getElementById('object_code');
    const checklistPreview = document.getElementById('checklistPreview');
    const amountInput = document.getElementById('amount');
    const totalAmount = document.getElementById('totalAmount');
    const statusObligation = document.getElementById('statusObligation');
    const allotmentInput = document.getElementById('allotment_class');
    const expenseInput = document.getElementById('expense_class');
    const serialInput = document.getElementById('serial_no');
    const fundClusterInput = document.getElementById('fund_cluster');
    const orsFields = document.getElementById('orsFields');
    const activityCodeBox = document.getElementById('activityCodeBox');
    const activityCodeInput = document.getElementById('activity_code');
    const submitOrs = document.getElementById('submitOrs');
    const orsEntryHint = document.getElementById('orsEntryHint');

    function updateOrsEntryAvailability() {
        const ready = Boolean(transactionInput.value && allotmentInput.value && expenseInput.value);
        const isPs = expenseInput.value === 'PS';
        activityCodeBox.style.display = isPs ? 'none' : '';
        activityCodeInput.required = !isPs;
        if (isPs) activityCodeInput.value = '';
        orsFields.disabled = !ready;
        submitOrs.disabled = !ready;
        orsEntryHint.textContent = ready
            ? 'Enter the required information on the A4 form, then submit to save the ORS record.'
            : 'Select a transaction type, allotment type, and expense class to fill out the ORS form.';
    }

    [transactionInput, allotmentInput, expenseInput].forEach(input => {
        input.addEventListener('change', updateOrsEntryAvailability);
    });
    updateOrsEntryAvailability();

    function showUacsLabels() {
        objectCodeInput.querySelectorAll('option[data-code]').forEach(option => {
            option.textContent = option.dataset.label
                ? `${option.dataset.code} - ${option.dataset.label}`
                : option.dataset.code;
        });
    }

    function showSelectedUacsCode() {
        const selectedOption = objectCodeInput.selectedOptions[0];
        if (selectedOption?.dataset.code) {
            selectedOption.textContent = selectedOption.dataset.code;
        }
    }

    objectCodeInput.addEventListener('pointerdown', showUacsLabels);
    objectCodeInput.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            showSelectedUacsCode();
            return;
        }
        if ([' ', 'ArrowDown', 'ArrowUp', 'Enter'].includes(event.key)) {
            showUacsLabels();
        }
    });
    objectCodeInput.addEventListener('change', showSelectedUacsCode);
    objectCodeInput.addEventListener('blur', showSelectedUacsCode);
    showSelectedUacsCode();

    function updateOfficeFromRc() {
        const selected = rcLookup[rcInput.value];
        if (selected) {
            officeInput.value = selected.office ?? '';
            rcSubCode.textContent = selected.subValue ?? '';
        } else if (rcInput.value === '') {
            officeInput.value = '';
            rcSubCode.textContent = '';
        }
    }

    function updateChecklistPreview() {
        checklistPreview.replaceChildren();
        const selected = transactionChecklist.find(item => item.name === transactionInput.value);
        const requirements = selected?.docs ?? [];

        if (requirements.length === 0) {
            checklistPreview.textContent = 'No checklist requirements listed for this transaction type.';
            return;
        }

        requirements.forEach(requirement => {
            const row = document.createElement('div');
            row.className = 'lookup-preview-item';
            const box = document.createElement('span');
            box.className = 'lookup-preview-box';
            const text = document.createElement('span');
            text.textContent = requirement;
            row.append(box, text);
            checklistPreview.append(row);
        });
    }

    rcInput.addEventListener('change', updateOfficeFromRc);
    transactionInput.addEventListener('change', updateChecklistPreview);
    updateOfficeFromRc();
    updateChecklistPreview();

    function updateOrsTotal() {
        const amount = Number(amountInput.value);
        const formatted = Number.isFinite(amount) && amount > 0
            ? amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
            : '-';
        totalAmount.textContent = formatted;
        statusObligation.textContent = formatted;
    }

    amountInput.addEventListener('input', updateOrsTotal);
    updateOrsTotal();

    function updateSerialFields() {
        const allotment = allotmentInput.value;
        const expense = expenseInput.value;
        let serialPrefix = '';
        let fundCluster = '';

        if (expense === 'CO') {
            serialPrefix = '06-106101-202__-___-______';
        } else if (expense === 'MOOE' || expense === 'PS') {
            const fundCode = allotment === 'CURRENT' ? '101101' : allotment === 'CONTINUING' ? '102101' : '';
            if (fundCode) {
                serialPrefix = `${expense === 'MOOE' ? '02' : '01'}-${fundCode}-202__-___-______`;
                fundCluster = allotment === 'CURRENT' ? '01101101' : '01102101';
            }
        }

        serialInput.value = serialPrefix;
        fundClusterInput.value = fundCluster;
    }

    allotmentInput.addEventListener('change', updateSerialFields);
    expenseInput.addEventListener('change', updateSerialFields);
</script>
</body>
</html>
