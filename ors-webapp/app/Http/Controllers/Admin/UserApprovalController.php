<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AccountApproved;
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

        $wasApproved = $user->approval_status === 'approved';
        $user->update($validated);

        $message = $user->name.' has been '.$validated['approval_status'].'.';
        if (! $wasApproved && $user->approval_status === 'approved') {
            try {
                $user->notify(new AccountApproved);
            } catch (\Throwable $exception) {
                report($exception);
                $message .= ' The approval email could not be sent; please contact the user directly.';
            }
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', $message);
    }
}
