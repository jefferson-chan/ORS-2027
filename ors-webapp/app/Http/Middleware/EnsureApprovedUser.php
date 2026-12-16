<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureApprovedUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->approval_status !== 'approved') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = $user->approval_status === 'rejected'
                ? 'Your account request was rejected. Contact an administrator.'
                : 'Your account request is awaiting administrator approval.';

            return redirect()
                ->route('login')
                ->withErrors(['login' => $message]);
        }

        return $next($request);
    }
}
