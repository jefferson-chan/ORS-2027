<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit ORS checklists</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; background: #f3f6fa; color: #172033; font: 15px system-ui, sans-serif; }
        main { max-width: 1100px; margin: 0 auto; }
        header, .card { padding: 20px 24px; border: 1px solid #dbe3ec; border-radius: 12px; background: #fff; }
        header { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
        h1 { margin: 0; color: #0f4c5c; font-size: 1.4rem; }
        h2 { margin: 0 0 15px; font-size: 1.1rem; }
        nav { display: flex; gap: 12px; }
        nav a { color: #0f766e; font-weight: 650; }
        .card { margin-bottom: 16px; }
        label { display: block; margin: 12px 0 5px; font-weight: 650; }
        input[type=text], textarea { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; }
        textarea { min-height: 115px; resize: vertical; }
        button { margin-top: 12px; padding: 9px 14px; border: 0; border-radius: 7px; background: #0f766e; color: #fff; font: inherit; font-weight: 650; cursor: pointer; }
        .notice { margin-bottom: 15px; padding: 10px 12px; border-radius: 7px; background: #dcfce7; color: #166534; }
        .error { margin: 5px 0; color: #991b1b; }
        .check { display: flex; align-items: center; gap: 8px; margin-top: 12px; font-weight: 500; }
        .check label { margin: 0; }
        .muted { color: #64748b; }
    </style>
</head>
<body>
<main>
    <header>
        <h1>Edit ORS checklist requirements</h1>
        <nav><a href="{{ route('admin.settings.index') }}">Lookup settings</a><a href="{{ route('admin.users.index') }}">User approvals</a><a href="{{ route('ors.index') }}">ORS index</a></nav>
    </header>
    @if (session('success'))<div class="notice" role="status">{{ session('success') }}</div>@endif
    @if ($errors->any())
        <div class="error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <section class="card">
        <h2>Add a transaction type</h2>
        <form method="post" action="{{ route('admin.checklists.store') }}">
            @csrf
            <label for="new-transaction-type">Type of document / transaction</label>
            <input id="new-transaction-type" name="transaction_type" type="text" maxlength="150" value="{{ old('transaction_type') }}" required>
            <label for="new-requirements">Requirements (one item per line)</label>
            <textarea id="new-requirements" name="requirements" maxlength="10000">{{ old('requirements') }}</textarea>
            <button type="submit">Add checklist</button>
        </form>
    </section>
    <p class="muted">Each saved checklist appears in the ORS transaction selector. Inactive types remain available on previously saved printouts but are hidden from new entries.</p>
    @forelse ($checklists as $checklist)
        <section class="card">
            <form method="post" action="{{ route('admin.checklists.update', $checklist) }}">
                @csrf @method('PUT')
                <label for="transaction-type-{{ $checklist->id }}">Type of document / transaction</label>
                <input id="transaction-type-{{ $checklist->id }}" name="transaction_type" type="text" maxlength="150" value="{{ $checklist->transaction_type }}" required>
                <label for="requirements-{{ $checklist->id }}">Requirements (one item per line)</label>
                <textarea id="requirements-{{ $checklist->id }}" name="requirements" maxlength="10000">{{ implode("\n", $checklist->requirements ?? []) }}</textarea>
                <input type="hidden" name="is_active" value="0">
                <div class="check">
                    <input id="active-{{ $checklist->id }}" type="checkbox" name="is_active" value="1" @checked($checklist->is_active)>
                    <label for="active-{{ $checklist->id }}">Available for new ORS records</label>
                </div>
                <button type="submit">Save checklist</button>
            </form>
        </section>
    @empty
        <section class="card muted">No transaction checklists have been added yet.</section>
    @endforelse
</main>
</body>
</html>
