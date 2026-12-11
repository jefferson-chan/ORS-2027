<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in - ORS Records</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; background: #f3f6fa; color: #172033; font: 16px system-ui, sans-serif; }
        main { width: min(460px, 100%); margin: 8vh auto; padding: 28px; border: 1px solid #dbe3ec; border-radius: 12px; background: #fff; box-shadow: 0 5px 18px #17203308; }
        h1 { margin: 0 0 8px; color: #0f4c5c; font-size: 1.45rem; }
        p { color: #475569; line-height: 1.5; }
        label { display: block; margin: 16px 0 6px; font-size: .9rem; font-weight: 650; }
        input { width: 100%; padding: 11px 12px; border: 1px solid #cbd5e1; border-radius: 7px; font: inherit; }
        button, .link { display: inline-block; margin-top: 18px; padding: 10px 15px; border: 0; border-radius: 7px; background: #0f766e; color: #fff; font: inherit; font-weight: 650; text-decoration: none; cursor: pointer; }
        .notice { margin: 14px 0; padding: 10px 12px; border-radius: 7px; background: #eff6ff; color: #1e40af; }
        .error { margin: 12px 0; color: #991b1b; }
        .remember { display: flex; align-items: center; gap: 8px; margin-top: 14px; font-size: .9rem; }
        .remember input { width: auto; }
    </style>
</head>
<body>
<main>
    <h1>ORS Records sign in</h1>
    <p>Use your username or email. New accounts need administrator approval before access is enabled.</p>
    @if (session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())
        <div class="error" role="alert"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form method="post" action="{{ route('login.store') }}">
        @csrf
        <label for="login">Username or email</label>
        <input id="login" name="login" value="{{ old('login') }}" autocomplete="username" required autofocus>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <label class="remember"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
        <button type="submit">Sign in</button>
    </form>
    <p><a href="{{ route('register') }}">Request a new account</a> · <a href="{{ route('home') }}">Home</a></p>
</main>
</body>
</html>
