<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · Lead Routing</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
</head>
<body class="auth-body">
<main class="auth">
    <div class="card auth-card">
        <div class="auth-brand">
            <span class="brand">Abdallah Elhasany</span>
            <span class="brand-product">Lead Routing</span>
        </div>
        <h1 class="auth-title">Sign in</h1>
        <p class="lede">Lead routing, rep load and first-contact SLAs for the sales team.</p>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <strong>{{ $errors->first() }}</strong>
            </div>
        @endif

        <form method="post" action="{{ route('login.store') }}">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
            </div>
            <label class="check">
                <input type="checkbox" name="remember" value="1">
                <span>Keep me signed in</span>
            </label>
            <button type="submit" class="btn btn-primary btn-block">Sign in</button>
        </form>
    </div>
    <p class="meta" style="text-align:center;margin:16px 0 0">Demo accounts: admin@example.test (admin), mona@example.com (manager), sara@example.com (rep). Password: <span style="font-family:ui-monospace,monospace">password</span></p>
    <p class="auth-credit">Abdallah Elhasany | عبدالله الحسني</p>
</main>
</body>
</html>
