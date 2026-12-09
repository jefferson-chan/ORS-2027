<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · ORS Portal</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.25rem; background: #f1f5f9; color: #172033; font: 16px/1.5 system-ui, sans-serif; }
        main { width: min(100%, 420px); padding: 2rem; background: #fff; border: 1px solid #dbe3ec; border-radius: 14px; box-shadow: 0 16px 40px #0f172a12; }
        h1 { margin: 0 0 .35rem; font-size: 1.5rem; }
        p { margin: 0 0 1.5rem; color: #64748b; }
        label { display: block; margin: 1rem 0 .35rem; font-weight: 650; }
        input { width: 100%; padding: .75rem; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; }
        input:focus { outline: 3px solid #0f766e33; border-color: #0f766e; }
        button { width: 100%; margin-top: 1.25rem; padding: .8rem; border: 0; border-radius: 8px; background: #0f766e; color: white; font: inherit; font-weight: 700; cursor: pointer; }
        .register-link { display: block; margin-top: 1rem; color: #0f766e; text-align: center; font-weight: 650; }
        .error { margin-top: .35rem; color: #b91c1c; font-size: .9rem; }
    </style>
</head>
<body>
<main>
    <h1>ORS Records Portal</h1>
    <p>Sign in with an authorized account to continue.</p>
    <form method="post" action="{{ route('login.store') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        @error('email') <div class="error">{{ $message }}</div> @enderror
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        @error('password') <div class="error">{{ $message }}</div> @enderror
        <button type="submit">Sign in</button>
    </form>
    <a class="register-link" href="{{ route('register') }}">Create a new account</a>
</main>
</body>
</html>
