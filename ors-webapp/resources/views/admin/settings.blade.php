<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ORS settings</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; background: #f3f6fa; color: #172033; font: 15px system-ui, sans-serif; }
        main { max-width: 1100px; margin: 0 auto; }
        header, .card { padding: 20px 24px; border: 1px solid #dbe3ec; border-radius: 12px; background: #fff; }
        header { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
        h1, h2 { margin: 0; color: #0f4c5c; } h2 { margin-bottom: 12px; font-size: 1.1rem; }
        nav { display: flex; flex-wrap: wrap; gap: 12px; } nav a { color: #0f766e; font-weight: 650; }
        .card { margin-bottom: 16px; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        label { display: block; margin: 10px 0 5px; font-weight: 650; }
        input, select { width: 100%; min-height: 40px; padding: 9px 10px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; }
        button { margin-top: 12px; padding: 9px 14px; border: 0; border-radius: 7px; background: #0f766e; color: #fff; font: inherit; font-weight: 650; cursor: pointer; }
        .danger { background: #b91c1c; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 8px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: middle; }
        .actions { display: flex; gap: 6px; }.actions form { margin: 0; }.actions button { margin: 0; }
        .notice { margin-bottom: 15px; padding: 10px 12px; border-radius: 7px; background: #dcfce7; color: #166534; }
        .muted { color: #64748b; } @media (max-width: 800px) { .grid { grid-template-columns: 1fr; } table { font-size: 13px; } }
    </style>
</head>
<body>
<main>
    <header>
        <h1>ORS lookup settings</h1>
        <nav><a href="{{ route('admin.checklists.index') }}">Checklists</a><a href="{{ route('admin.users.index') }}">User approvals</a><a href="{{ route('ors.index') }}">ORS index</a></nav>
    </header>
    @if (session('success'))<div class="notice" role="status">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="notice" style="background:#fee2e2;color:#991b1b">{{ implode(' ', $errors->all()) }}</div>@endif

    <section class="card">
        <h2>Add lookup value</h2>
        <form method="post" action="{{ route('admin.settings.store') }}">
            @csrf
            <div class="grid">
                <div><label for="category">Category</label><select id="category" name="category" required><option value="office">Office</option><option value="rc">RC / Office mapping</option><option value="pap">MFO/PAP</option><option value="uacs">UACS Object Code</option></select></div>
                <div><label for="code">Code (RC, PAP, or UACS)</label><input id="code" name="code" maxlength="150"></div>
                <div><label for="label">Office name / display label</label><input id="label" name="label" maxlength="255" required></div>
                <div><label for="sub_value">RC sub-value (optional)</label><input id="sub_value" name="sub_value" maxlength="255"></div>
                <div><label for="sort_order">Sort order</label><input id="sort_order" name="sort_order" type="number" min="0" max="9999" value="0"></div>
            </div>
            <button type="submit">Add setting</button>
        </form>
    </section>

    @foreach (['office' => 'Offices', 'rc' => 'RC / office mappings', 'pap' => 'MFO/PAP values', 'uacs' => 'UACS object codes'] as $category => $title)
        <section class="card">
            <h2>{{ $title }}</h2>
            @forelse ($settings->get($category, collect()) as $setting)
                <form method="post" action="{{ route('admin.settings.update', $setting) }}">
                    @csrf @method('PUT')
                    <div class="grid">
                        <div><label for="code-{{ $setting->id }}">Code</label><input id="code-{{ $setting->id }}" name="code" value="{{ $setting->code }}" maxlength="150"></div>
                        <div><label for="label-{{ $setting->id }}">Label / office name</label><input id="label-{{ $setting->id }}" name="label" value="{{ $setting->label }}" maxlength="255" required></div>
                        <div><label for="sub-{{ $setting->id }}">Sub-value</label><input id="sub-{{ $setting->id }}" name="sub_value" value="{{ $setting->sub_value }}" maxlength="255"></div>
                        <div><label for="sort-{{ $setting->id }}">Sort order</label><input id="sort-{{ $setting->id }}" name="sort_order" type="number" min="0" max="9999" value="{{ $setting->sort_order }}"></div>
                    </div>
                    <input type="hidden" name="is_active" value="0">
                    <label><input type="checkbox" name="is_active" value="1" @checked($setting->is_active) style="width:auto;min-height:auto"> Active</label>
                    <div class="actions"><button type="submit">Save</button></div>
                </form>
                <form method="post" action="{{ route('admin.settings.destroy', $setting) }}" style="display:inline">@csrf @method('DELETE')<button class="danger" type="submit" onclick="return confirm('Delete this setting?')">Delete</button></form>
            @empty
                <p class="muted">No settings in this category.</p>
            @endforelse
        </section>
    @endforeach
</main>
</body>
</html>
