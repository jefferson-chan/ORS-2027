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
        input, select, textarea { width: 100%; min-height: 40px; padding: 9px 10px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; }
        button { margin-top: 12px; padding: 9px 14px; border: 0; border-radius: 7px; background: #0f766e; color: #fff; font: inherit; font-weight: 650; cursor: pointer; }
        .danger { background: #b91c1c; }
        .bulk-controls { display: flex; align-items: end; gap: 12px; flex-wrap: wrap; margin-bottom: 14px; padding: 14px; border-radius: 8px; background: #f8fafc; }
        .bulk-controls form { display: flex; align-items: end; gap: 8px; flex-wrap: wrap; margin: 0; }
        .bulk-controls label { margin: 0; }
        .bulk-controls input[type="file"] { width: auto; min-height: auto; padding: 7px; }
        .bulk-controls button, .template-link { display: inline-block; margin: 0; padding: 9px 14px; border: 0; border-radius: 7px; background: #0f766e; color: #fff; font: inherit; font-weight: 650; text-decoration: none; cursor: pointer; }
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
        <h1>ORS settings</h1>
        <nav><a href="{{ route('home') }}">Home</a><a href="{{ route('admin.checklists.index') }}">Checklists</a><a href="{{ route('admin.users.index') }}">User approvals</a><a href="{{ route('ors.index') }}">ORS index</a></nav>
    </header>
    @if (session('success'))<div class="notice" role="status">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="notice" style="background:#fee2e2;color:#991b1b">{{ implode(' ', $errors->all()) }}</div>@endif

    <section class="card">
        <h2>Home announcement: Box B signatory</h2>
        <form method="post" action="{{ route('admin.announcement.update') }}">
            @csrf @method('PUT')
            <label for="announcement">Announcement</label>
            <textarea id="announcement" name="announcement" rows="3" maxlength="5000" required>{{ old('announcement', $announcement->announcement) }}</textarea>
            <div class="grid">
                <div><label for="budget_chief">Budget Chief name</label><input id="budget_chief" name="budget_chief" value="{{ old('budget_chief', $announcement->budget_chief) }}" maxlength="255" required></div>
                <div><label for="designation">Designation</label><input id="designation" name="designation" value="{{ old('designation', $announcement->designation) }}" maxlength="255" required></div>
                <div><label for="effectivity_date">Effectivity date</label><input id="effectivity_date" name="effectivity_date" type="date" value="{{ old('effectivity_date', $announcement->effectivity_date?->format('Y-m-d')) }}"></div>
            </div>
            <button type="submit">Save announcement</button>
        </form>
    </section>

    <section class="card">
        <h2>Add lookup value</h2>
        <form method="post" action="{{ route('admin.settings.store') }}">
            @csrf
            <div class="grid">
                <div><label for="category">Category</label><select id="category" name="category" required><option value="office">Office directory</option><option value="rc">Legacy RC mapping</option><option value="pap">MFO/PAP</option><option value="uacs">UACS Object Code</option></select></div>
                <div><label id="code-label" for="code">Office abbreviation (RCAcr)</label><input id="code" name="code" maxlength="150" required></div>
                <div><label id="value-label" for="label">Office name (RCDescription)</label><input id="label" name="label" maxlength="255" required></div>
                <div id="sub-value-field"><label id="sub-value-label" for="sub_value">RC code (RCCode2)</label><input id="sub_value" name="sub_value" maxlength="255"></div>
                <div id="incharge-field"><label for="incharge">Incharge</label><input id="incharge" name="incharge" maxlength="255"></div>
                <div><label for="sort_order">Sort order</label><input id="sort_order" name="sort_order" type="number" min="0" max="9999" value="0"></div>
            </div>
            <button type="submit">Add setting</button>
        </form>
    </section>
    <p class="muted">Office entries use Office abbreviation (RCAcr), Office name (RCDescription), RC code (RCCode2), and Incharge. UACS and MFO/PAP entries use Code || Name. Enter codes as text in the Excel templates. When editing CSV files, import the code column as text to prevent rounding or scientific notation.</p>

    @foreach (['office' => 'Office directory', 'rc' => 'Legacy RC mappings', 'pap' => 'MFO/PAP values', 'uacs' => 'UACS object codes'] as $category => $title)
        <section class="card">
            <h2>{{ $title }}</h2>
            <div class="bulk-controls">
                <a class="template-link" href="{{ route('admin.settings.template', $category) }}">Export {{ in_array($category, ['pap', 'uacs'], true) ? 'Excel' : 'CSV' }} template</a>
                <form method="post" action="{{ route('admin.settings.import', $category) }}" enctype="multipart/form-data">
                    @csrf
                    <div>
                        <label for="upload-{{ $category }}">Upload Excel or CSV</label>
                        <input id="upload-{{ $category }}" type="file" name="file" accept=".xlsx,.csv,.txt" required>
                    </div>
                    <button type="submit">Upload</button>
                </form>
                <span class="muted">Matching codes are updated; other entries are kept.</span>
            </div>
            @forelse ($settings->get($category, collect()) as $setting)
                <form method="post" action="{{ route('admin.settings.update', $setting) }}">
                    @csrf @method('PUT')
                    <div class="grid">
                        <div><label for="code-{{ $setting->id }}">{{ in_array($category, ['office', 'rc'], true) ? 'Office abbreviation (RCAcr)' : ($category === 'pap' ? 'PAP Code' : 'Object code') }}</label><input id="code-{{ $setting->id }}" name="code" value="{{ $setting->code }}" maxlength="150"></div>
                        <div><label for="label-{{ $setting->id }}">{{ in_array($category, ['office', 'rc'], true) ? 'Office name (RCDescription)' : ($category === 'pap' ? 'PAP Name' : 'Object Name') }}</label><input id="label-{{ $setting->id }}" name="label" value="{{ $setting->label }}" maxlength="255" required></div>
                        @if (in_array($category, ['office', 'rc'], true))
                            <div><label for="sub-{{ $setting->id }}">RC code (RCCode2)</label><input id="sub-{{ $setting->id }}" name="sub_value" value="{{ $setting->sub_value }}" maxlength="255"></div>
                            <div><label for="incharge-{{ $setting->id }}">Incharge</label><input id="incharge-{{ $setting->id }}" name="incharge" value="{{ $setting->incharge }}" maxlength="255"></div>
                        @else
                            <input type="hidden" name="sub_value" value="">
                            <input type="hidden" name="incharge" value="">
                        @endif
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
<script>
    const category = document.getElementById('category');
    const codeLabel = document.getElementById('code-label');
    const valueLabel = document.getElementById('value-label');
    const subValueLabel = document.getElementById('sub-value-label');
    const subValueField = document.getElementById('sub-value-field');
    const inchargeField = document.getElementById('incharge-field');

    function updateSettingFields() {
        const officeMapping = category.value === 'office' || category.value === 'rc';
        codeLabel.textContent = officeMapping ? 'Office abbreviation (RCAcr)' : category.value === 'pap' ? 'PAP Code' : 'Object code';
        valueLabel.textContent = officeMapping ? 'Office name (RCDescription)' : category.value === 'pap' ? 'PAP Name' : 'Object Name';
        subValueLabel.textContent = 'RC code (RCCode2)';
        subValueField.hidden = !officeMapping;
        inchargeField.hidden = !officeMapping;
    }

    category.addEventListener('change', updateSettingFields);
    updateSettingFields();
</script>
</body>
</html>
