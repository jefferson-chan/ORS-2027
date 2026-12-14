<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LookupSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LookupSettingController extends Controller
{
    public function index(): View
    {
        return view('admin.settings', [
            'settings' => LookupSetting::query()
                ->orderBy('category')
                ->orderBy('sort_order')
                ->orderBy('code')
                ->get()
                ->groupBy('category'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(['office', 'rc', 'pap', 'uacs'])],
            'code' => [Rule::requiredIf(in_array($request->input('category'), ['office', 'rc', 'pap', 'uacs'], true)), 'nullable', 'string', 'max:150'],
            'label' => ['required', 'string', 'max:255'],
            'sub_value' => ['nullable', 'string', 'max:255'],
            'incharge' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        LookupSetting::create([
            ...$validated,
            'code' => trim((string) ($validated['code'] ?? '')),
            'sub_value' => trim((string) ($validated['sub_value'] ?? '')),
            'incharge' => trim((string) ($validated['incharge'] ?? '')),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => true,
        ]);

        return redirect()->route('admin.settings.index')->with('success', 'Lookup setting added.');
    }

    public function update(Request $request, LookupSetting $setting): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:150'],
            'label' => ['required', 'string', 'max:255'],
            'sub_value' => ['nullable', 'string', 'max:255'],
            'incharge' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ]);

        $setting->update([
            ...$validated,
            'code' => trim((string) ($validated['code'] ?? '')),
            'sub_value' => trim((string) ($validated['sub_value'] ?? '')),
            'incharge' => trim((string) ($validated['incharge'] ?? '')),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()->route('admin.settings.index')->with('success', 'Lookup setting updated.');
    }

    public function destroy(LookupSetting $setting): RedirectResponse
    {
        $setting->delete();

        return redirect()->route('admin.settings.index')->with('success', 'Lookup setting deleted.');
    }
}
