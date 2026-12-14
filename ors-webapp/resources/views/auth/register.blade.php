<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Request account - ORS Records</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; background: #f3f6fa; color: #172033; font: 16px system-ui, sans-serif; }
        main { width: min(480px, 100%); margin: 6vh auto; padding: 28px; border: 1px solid #dbe3ec; border-radius: 12px; background: #fff; box-shadow: 0 5px 18px #17203308; }
        h1 { margin: 0 0 8px; color: #0f4c5c; font-size: 1.45rem; }
        p { color: #475569; line-height: 1.5; }
        label { display: block; margin: 15px 0 6px; font-size: .9rem; font-weight: 650; }
        input { width: 100%; padding: 11px 12px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; }
        button { margin-top: 18px; padding: 10px 15px; border: 0; border-radius: 7px; background: #0f766e; color: #fff; font: inherit; font-weight: 650; cursor: pointer; }
        .error { margin: 12px 0; color: #991b1b; }
    </style>
</head>
<body>
<main>
    <h1>Request an ORS account</h1>
    <p>Create an account to access the ORS portal immediately. You will be signed in after registration.</p>
    @if ($errors->any())
        <div class="error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form method="post" action="{{ route('register.store') }}">
        @csrf
        <label for="name">Full name</label>
        <input id="name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required>
        <label for="username">Username</label>
        <input id="username" name="username" value="{{ old('username') }}" autocomplete="username" maxlength="100" required>
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
        <label for="password">Password (at least 12 characters)</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>
        <button type="submit">Submit account request</button>
    </form>
    <p><a href="{{ route('login') }}">Back to sign in</a> · <a href="{{ route('home') }}">Home</a></p>
</main>
</body>
</html>
