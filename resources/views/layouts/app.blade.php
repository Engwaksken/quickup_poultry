@if(request()->hasHeader('X-Modal'))
@include('layouts.modal')
@else
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') - {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('assets/img/favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ @filemtime(public_path('assets/css/style.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app-extra.css') }}?v={{ @filemtime(public_path('assets/css/app-extra.css')) }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

@php $__brandHome = auth()->user() && auth()->user()->isMember() ? route('member.dashboard') : route('dashboard'); @endphp

<aside class="sidebar" id="sidebar">
    <a href="{{ $__brandHome }}" class="sidebar-brand">
        <div class="brand-logo"><img src="{{ asset('assets/img/quickup-favicon.png') }}" alt="Quickup"></div>
        <div class="brand-text">
            <span class="brand-name">Quickup</span>
            <span class="brand-tagline">Farm Management</span>
        </div>
    </a>

    <nav class="sidebar-nav">
        @php $user = auth()->user(); @endphp

        @include('partials.sidebar-nav')
    </nav>

    <div class="sidebar-footer">
        <div style="font-size:.8rem;color:#94a3b8;">
            {{ $user->name ?? 'Guest' }}<br>
            <strong>{{ ucfirst(str_replace('_', ' ', $user->role ?? 'user')) }}</strong>
        </div>
        <span class="version">&copy; {{ date('Y') }} Quickup</span>
    </div>
</aside>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<div class="main-wrapper">
    <header class="topbar">
        <div class="topbar-left">
            <button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="Open menu"><i class="fa-solid fa-bars"></i></button>
            <span class="page-title">@yield('title', 'Dashboard')</span>
        </div>
        <div class="topbar-right">
            <div class="user-pill">
                <span class="user-avatar">{{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}</span>
                <div class="user-info">
                    <span class="user-name">{{ $user->name ?? 'Guest' }}</span>
                    <span class="user-role">{{ ucfirst(str_replace('_', ' ', $user->role ?? '')) }}</span>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-secondary btn-sm"><i class="fa-solid fa-right-from-bracket"></i> Logout</button>
            </form>
        </div>
    </header>

    <main class="page-content" id="pageContent">
        @if(session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                <ul style="margin:0;padding-left:18px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script src="{{ asset('assets/js/app.js') }}?v={{ @filemtime(public_path('assets/js/app.js')) }}"></script>
<script src="{{ asset('assets/js/modal.js') }}?v={{ @filemtime(public_path('assets/js/modal.js')) }}"></script>
@stack('scripts')
</body>
</html>
@endif
