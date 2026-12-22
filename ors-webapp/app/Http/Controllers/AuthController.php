<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\AccountRequested;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($validated['login']);
        $user = User::query()
            ->where('email', $identifier)
            ->orWhere('username', $identifier)
            ->first();

        if (! $user || ! Auth::attempt([
            'email' => $user->email,
            'password' => $validated['password'],
        ], $request->boolean('remember'))) {
            return back()
                ->withErrors(['login' => 'The provided login details are incorrect.'])
                ->onlyInput('login');
        }

        $request->session()->regenerate();

        if ($user->approval_status !== 'approved') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = $user->approval_status === 'rejected'
                ? 'Your account request was rejected. Contact an administrator.'
                : 'Your account request is awaiting administrator approval.';

            return back()
                ->withErrors(['login' => $message])
                ->onlyInput('login');
        }

        return redirect()->intended(route('ors.index'));
    }

    public function showRegistration(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $user = User::create([
            ...$validated,
            'full_name' => $validated['name'],
            'approval_status' => 'pending',
            'is_admin' => false,
        ]);

        $status = 'Your account request was submitted and is awaiting administrator approval.';

        try {
            Notification::route('mail', 'jefferson.delmo.31@gmail.com')->notify(new AccountRequested($user));
        } catch (\Throwable $exception) {
            report($exception);
            $status = 'Your account request was submitted, but the administrator could not be notified. Please contact an administrator.';
        }

        return redirect()->route('login')->with('status', $status);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
