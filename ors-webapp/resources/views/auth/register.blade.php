<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account · ORS Portal</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.25rem; background: #f1f5f9; color: #172033; font: 16px/1.5 system-ui, sans-serif; }
        main { width: min(100%, 440px); padding: 2rem; background: #fff; border: 1px solid #dbe3ec; border-radius: 14px; box-shadow: 0 16px 40px #0f172a12; }
        h1 { margin: 0 0 .35rem; font-size: 1.5rem; }
        p { margin: 0 0 1.5rem; color: #64748b; }
        label { display: block; margin: 1rem 0 .35rem; font-weight: 650; }
        input { width: 100%; padding: .75rem; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; }
        input:focus { outline: 3px solid #0f766e33; border-color: #0f766e; }
        button { width: 100%; margin-top: 1.25rem; padding: .8rem; border: 0; border-radius: 8px; background: #0f766e; color: white; font: inherit; font-weight: 700; cursor: pointer; }
        .login-link { display: block; margin-top: 1rem; color: #0f766e; text-align: center; font-weight: 650; }
        .error { margin-top: .35rem; color: #b91c1c; font-size: .9rem; }
        .hint { margin-top: .35rem; font-size: .85rem; }
    </style>
</head>
<body>
<main>
    <h1>Create an ORS account</h1>
    <p>Register with your email to access the ORS portal.</p>
    <form method="post" action="{{ route('register.store') }}">
        @csrf
        <label for="name">Name</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="255" required autofocus>
        @error('name') <div class="error">{{ $message }}</div> @enderror

        <label for="username">Username</label>
        <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" maxlength="255" pattern="[A-Za-z0-9_-]+" required>
        @error('username') <div class="error">{{ $message }}</div> @enderror

        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>
        @error('email') <div class="error">{{ $message }}</div> @enderror

        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required>
        <div class="hint">Use at least 12 characters.</div>
        @error('password') <div class="error">{{ $message }}</div> @enderror

        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required>

        <button type="submit">Create account</button>
    </form>
    <a class="login-link" href="{{ route('login') }}">Already registered? Sign in</a>
</main>
</body>
</html>
