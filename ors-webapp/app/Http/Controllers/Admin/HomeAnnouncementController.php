<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomeAnnouncement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeAnnouncementController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'announcement' => ['required', 'string', 'max:5000'],
            'budget_chief' => ['required', 'string', 'max:255'],
            'designation' => ['required', 'string', 'max:255'],
            'effectivity_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        HomeAnnouncement::current()->update($validated);

        return redirect()->route('admin.settings.index')->with('success', 'Home announcement updated.');
    }
}
