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
        h2 { margin: 0 0 1rem; font-size: 1.1rem; }
        .form-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .85rem 1rem; }
        .field { min-width: 0; }
        .field.wide { grid-column: span 2; }
        label { display: block; margin-bottom: .3rem; color: #334155; font-size: .88rem; font-weight: 650; }
        input, textarea, select { width: 100%; min-height: 42px; padding: .6rem .7rem; border: 1px solid #cbd5e1; border-radius: 7px; background: #fff; color: inherit; font: inherit; }
        textarea { min-height: 82px; resize: vertical; }
        input:focus, textarea:focus, select:focus { outline: 3px solid #0f766e22; border-color: #0f766e; }
        .readonly { min-height: 42px; display: flex; align-items: center; padding: .6rem .7rem; border: 1px dashed #cbd5e1; border-radius: 7px; background: #f8fafc; color: #64748b; font-size: .9rem; }
        .actions { display: flex; justify-content: flex-end; margin-top: 1rem; }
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
        table { width: 100%; min-width: 2200px; border-collapse: collapse; font-size: .85rem; }
        th, td { padding: .65rem .7rem; border-bottom: 1px solid #e8edf3; text-align: left; vertical-align: top; }
        th { position: sticky; top: 0; background: #edf4f5; color: #164e63; white-space: nowrap; }
        tbody tr:hover { background: #f8fafc; }
        td.amount { text-align: right; white-space: nowrap; }
        .muted { color: #64748b; }
        .pagination { margin-top: 1rem; }
        .error { margin-top: .25rem; color: #b91c1c; font-size: .82rem; }
        .portal-links { display: flex; flex-wrap: wrap; gap: .6rem; }
        .portal-links a { display: inline-block; padding: .55rem .85rem; border-radius: 7px; background: #0f766e; color: #fff; font-weight: 650; text-decoration: none; }
        .saved-actions { display: flex; flex-wrap: wrap; gap: .6rem; margin-bottom: 1rem; }
        .saved-actions a { display: inline-block; padding: .65rem 1rem; border-radius: 7px; background: #15803d; color: #fff; font-weight: 650; text-decoration: none; }
        .record-actions { display: flex; gap: .5rem; white-space: nowrap; }
        @media (max-width: 900px) { .form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 560px) { header { align-items: flex-start; } .form-grid { grid-template-columns: 1fr; } .field.wide { grid-column: auto; } .table-head { align-items: stretch; flex-direction: column; } .search { width: 100%; } .search input { width: 100%; } }
    </style>
</head>
<body>
<header>
    <h1><a href="{{ route('home') }}" style="color:inherit;text-decoration:none">ORS Records</a></h1>
    <div style="display:flex;align-items:center;gap:.75rem">
        <a class="button" href="{{ route('home') }}" style="background:#fff;color:#0f4c5c">Home</a>
        <a class="button" href="{{ route('ors.gass') }}" style="background:#fff;color:#0f4c5c">GASS Upload</a>
        <span>Public access</span>
    </div>
</header>

<main>
    <div class="notice public-notice" role="note">
        Public access: ORS records and exports are visible to anyone. Encoder email is entered by the submitter and is not verified.
    </div>
    @if (session('success'))
        <div class="notice success" role="status">{{ session('success') }}</div>
    @endif
    @if ($savedRecord)
        <div class="saved-actions" aria-label="Print saved record">
            <a href="{{ route('ors.print', ['record' => $savedRecord, 'type' => 'ors']) }}">Open ORS &amp; Checklist Print Template</a>
            <a href="{{ route('ors.print', ['record' => $savedRecord, 'type' => 'dv']) }}" style="background:#0f766e">Open DV Print Template</a>
        </div>
    @endif
    @if ($errors->any())
        <div class="notice validation" role="alert">
            Please correct the following:
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="card" aria-labelledby="entry-heading">
        <h2 id="entry-heading">Create ORS record</h2>
        <form method="post" action="{{ route('ors.store') }}">
            @csrf
            <input type="hidden" name="submission_id" value="{{ old('submission_id', $submissionId) }}">
            <div class="form-grid">
                <div class="field"><label>ID no.</label><div class="readonly">Generated after saving</div></div>
                <div class="field"><label>Date created</label><div class="readonly">Set automatically on save</div></div>
                <div class="field"><label for="email">Encoder Email *</label><input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255" required>@error('email')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="payee">Payee *</label><input id="payee" name="payee" value="{{ old('payee') }}" maxlength="255" required>@error('payee')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="office">Office *</label><input id="office" name="office" value="{{ old('office') }}" maxlength="255" required>@error('office')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="rc_code">RC Code *</label><input id="rc_code" name="rc_code" value="{{ old('rc_code') }}" maxlength="100" required>@error('rc_code')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field wide"><label for="particulars">Particulars *</label><textarea id="particulars" name="particulars" maxlength="10000" required>{{ old('particulars') }}</textarea>@error('particulars')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="pap">PAP / MFO-PAP *</label><input id="pap" name="pap" value="{{ old('pap') }}" maxlength="255" required>@error('pap')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="object_code">Object Code</label><input id="object_code" name="object_code" value="{{ old('object_code') }}" maxlength="100">@error('object_code')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="amount">Amount *</label><input id="amount" name="amount" type="number" min="0.01" step="0.01" value="{{ old('amount') }}" required>@error('amount')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="activity_code">Activity Code *</label><input id="activity_code" name="activity_code" value="{{ old('activity_code') }}" maxlength="100" required>@error('activity_code')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="head_incharge">Head In-Charge *</label><input id="head_incharge" name="head_incharge" value="{{ old('head_incharge') }}" maxlength="255" required>@error('head_incharge')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="head_position">Head Position *</label><input id="head_position" name="head_position" value="{{ old('head_position') }}" maxlength="255" required>@error('head_position')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="budget_chief">Budget Chief *</label><input id="budget_chief" name="budget_chief" value="{{ old('budget_chief') }}" maxlength="255" required>@error('budget_chief')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="designation">Designation *</label><input id="designation" name="designation" value="{{ old('designation') }}" maxlength="255" required>@error('designation')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="serial_no">Serial No.</label><input id="serial_no" name="serial_no" value="{{ old('serial_no') }}" maxlength="100">@error('serial_no')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="fund_cluster">Fund Cluster</label><input id="fund_cluster" name="fund_cluster" value="{{ old('fund_cluster') }}" maxlength="100">@error('fund_cluster')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="transaction_type">Type of Transaction</label><input id="transaction_type" name="transaction_type" value="{{ old('transaction_type') }}" maxlength="150">@error('transaction_type')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="allotment_class">Allotment Class</label><input id="allotment_class" name="allotment_class" value="{{ old('allotment_class') }}" maxlength="100">@error('allotment_class')<div class="error">{{ $message }}</div>@enderror</div>
                <div class="field"><label for="expense_class">Expense Class</label><input id="expense_class" name="expense_class" value="{{ old('expense_class') }}" maxlength="100">@error('expense_class')<div class="error">{{ $message }}</div>@enderror</div>
            </div>
            <div class="actions"><button type="submit">Save ORS record</button></div>
        </form>
    </section>

    <section class="card" aria-labelledby="records-heading">
        <div class="table-head">
            <h2 id="records-heading">Saved records</h2>
            <form class="search" method="get" action="{{ route('ors.index') }}">
                <input type="search" name="search" value="{{ $search }}" placeholder="Search ID, payee, office, RC">
                <button type="submit">Search</button>
            </form>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr>
                    <th>ID no.</th><th>Payee</th><th>Office</th><th>RC Code</th><th>Particulars</th><th>PAP</th><th>Object Code</th><th>Amount</th><th>Activity Code</th><th>Head In-Charge</th><th>Date Created</th><th>Head Position</th><th>Budget Chief</th><th>Designation</th><th>Serial No.</th><th>Fund Cluster</th><th>Type of Transaction</th><th>Allotment Class</th><th>Expense Class</th><th>Email</th><th>Print</th>
                </tr></thead>
                <tbody>
                @forelse ($records as $record)
                    <tr>
                        <td>{{ $record->id_no }}</td><td>{{ $record->payee }}</td><td>{{ $record->office }}</td><td>{{ $record->rc_code }}</td><td>{{ $record->particulars }}</td><td>{{ $record->pap }}</td><td>{{ $record->object_code }}</td><td class="amount">{{ number_format((float) $record->amount, 2) }}</td><td>{{ $record->activity_code }}</td><td>{{ $record->head_incharge }}</td><td>{{ $record->date_created->format('Y-m-d H:i') }}</td><td>{{ $record->head_position }}</td><td>{{ $record->budget_chief }}</td><td>{{ $record->designation }}</td><td>{{ $record->serial_no }}</td><td>{{ $record->fund_cluster }}</td><td>{{ $record->transaction_type }}</td><td>{{ $record->allotment_class }}</td><td>{{ $record->expense_class }}</td><td>{{ $record->email }}</td>
                        <td><div class="record-actions"><a href="{{ route('ors.print', ['record' => $record, 'type' => 'ors']) }}">ORS</a><a href="{{ route('ors.print', ['record' => $record, 'type' => 'dv']) }}">DV</a></div></td>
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
</body>
</html>
