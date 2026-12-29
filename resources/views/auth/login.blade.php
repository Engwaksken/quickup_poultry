<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('assets/img/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ @filemtime(public_path('assets/css/style.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app-extra.css') }}?v={{ @filemtime(public_path('assets/css/app-extra.css')) }}">
</head>
<body class="login-page">

    <div class="login-left">
        <div class="login-brand">
            <img src="{{ asset('assets/img/logo.png') }}" alt="Quickup" class="login-logo">
            <div class="login-brand-text">
                <h1>Quickup</h1>
                <small>Investment System</small>
            </div>
        </div>

        <p class="login-tagline">Sign in to manage members, birds, sales, and finances across your branches.</p>

        @if(session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}" class="login-form">
            @csrf
            <h2>Login to your account</h2>

            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="form-group form-check">
                <label><input type="checkbox" name="remember" value="1"> Remember me</label>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>
    </div>

    <div class="login-right">
        <div class="right-stat-card">
            <h3>Grow With Confidence</h3>
            <p>Track every bird, member, sale, and shilling from one dashboard.</p>
        </div>
        <div class="right-stat-card">
            <h3>Full Financial Ledger</h3>
            <p>Every expense and sale posts straight to your chart of accounts.</p>
        </div>
    </div>

</body>
</html>
