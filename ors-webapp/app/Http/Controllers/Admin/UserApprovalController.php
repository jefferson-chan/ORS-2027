<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserApprovalController extends Controller
{
    public function index(): View
    {
        return view('admin.users', [
            'users' => User::query()
                ->whereIn('approval_status', ['pending', 'rejected'])
                ->where('is_admin', false)
                ->orderByRaw("CASE WHEN approval_status = 'pending' THEN 0 ELSE 1 END")
                ->orderBy('created_at')
                ->paginate(25),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is_admin, 403);

        $validated = $request->validate([
            'approval_status' => ['required', Rule::in(['approved', 'rejected'])],
        ]);

        $user->update($validated);

        return redirect()
            ->route('admin.users.index')
            ->with('success', $user->name.' has been '.$validated['approval_status'].'.');
    }
}
