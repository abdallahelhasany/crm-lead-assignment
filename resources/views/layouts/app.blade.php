<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Lead routing') · Lead Routing</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=1">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%235A7247'/%3E%3Cpath d='M9 22V10h3.2v9.3H23V22H9Z' fill='%23F2EFE7'/%3E%3C/svg%3E">
</head>
<body>
<header class="topbar">
    <div class="shell topbar-inner">
        <a class="brand-group" href="{{ route('dashboard') }}">
            <span class="brand">Abdallah Elhasany</span>
            <span class="brand-sep" aria-hidden="true">·</span>
            <span class="brand-product">Lead Routing</span>
        </a>

        @auth
        <nav class="nav" aria-label="Main">
            <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>Dashboard</a>
            <a href="{{ route('leads.index') }}" @class(['active' => request()->routeIs('leads.*')])>Leads</a>
            <a href="{{ route('queue.index') }}" @class(['active' => request()->routeIs('queue.*')])>Waiting</a>
            <a href="{{ route('team.index') }}" @class(['active' => request()->routeIs('team.*', 'reps.*')])>Team</a>
            <a href="{{ route('rules.index') }}" @class(['active' => request()->routeIs('rules.*')])>Rules</a>
            @if (auth()->user()->canRouteLeads())
                <a href="{{ route('imports.create') }}" @class(['active' => request()->routeIs('imports.*')])>Import</a>
            @endif
            @if (auth()->user()->isAdmin())
                <a href="{{ route('settings.edit') }}" @class(['active' => request()->routeIs('settings.*')])>Settings</a>
            @endif
        </nav>

        <div class="user">
            <x-avatar :user="auth()->user()" />
            <div class="user-meta">
                <span class="user-name">{{ auth()->user()->name }}</span>
                <span class="user-role">{{ auth()->user()->role->label() }}</span>
            </div>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-quiet btn-sm">Log out</button>
            </form>
        </div>
        @else
        <div class="user">
            <a class="btn btn-secondary btn-sm" href="{{ route('login') }}">Sign in</a>
        </div>
        @endauth
    </div>
</header>

<main class="shell page">
    @hasSection('heading')
        <div class="page-head">
            <div>
                <h1>@yield('heading')</h1>
                @hasSection('lede')
                    <p class="lede">@yield('lede')</p>
                @endif
            </div>
            @hasSection('actions')
                <div class="page-actions">@yield('actions')</div>
            @endif
        </div>
    @endif

    @include('partials.flash')

    @yield('content')
</main>

<footer class="footer">
    <div class="shell footer-inner">
        <span>Abdallah Elhasany | عبدالله الحسني</span>
        <span class="footer-note">Rule-based lead routing, SLA escalation and rep load</span>
    </div>
</footer>
</body>
</html>
