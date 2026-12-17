<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Rosewell Logistics Inc. provides FTL tri-axle, LTL and straight truck tailgate freight services from Georgetown, Ontario.">
    <title>@yield('title', 'Rosewell Logistics Inc.') | Rosewell Logistics Inc.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@1,700;1,800&family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body>
<header class="site-header">
    <div class="wrap header-inner">
        <a class="logo" href="{{ route('home') }}" aria-label="Rosewell Logistics home"><img src="{{ asset('images/rosewell-logo.webp') }}" alt="Rosewell Logistics Inc."><span>ROSE<b>WELL</b><small>LOGISTICS INC.</small></span></a>
        <nav aria-label="Main navigation">
            <a class="{{ request()->routeIs('home') ? 'on' : '' }}" href="{{ route('home') }}">Home</a>
            <a class="{{ request()->routeIs('services') ? 'on' : '' }}" href="{{ route('services') }}">Services</a>
            <a class="{{ request()->routeIs('about') ? 'on' : '' }}" href="{{ route('about') }}">About</a>
            <a class="{{ request()->routeIs('quote.*') ? 'on' : '' }}" href="{{ route('quote.create') }}">Get a quote</a>
            @if (auth()->check() && auth()->user()->isDispatchStaff())
                <a class="{{ request()->routeIs('dispatch.*') ? 'on' : '' }}" href="{{ route('dispatch.index') }}">Dispatch portal</a>
            @elseif (!auth()->check())
                <a class="{{ request()->routeIs('dispatch.login') ? 'on' : '' }}" href="{{ route('dispatch.login') }}">Staff login</a>
            @endif
            <a class="{{ request()->routeIs('contact') ? 'on' : '' }}" href="{{ route('contact') }}">Contact</a>
        </nav>
    </div>
</header>

@if (session('status') || session('error'))
    <div class="wrap flash-wrap">
        @if (session('status')) <div class="flash success" role="status">{{ session('status') }}</div> @endif
        @if (session('error')) <div class="flash error" role="alert">{{ session('error') }}</div> @endif
    </div>
@endif

<main>@yield('content')</main>

<dialog class="load-modal confirm-modal" id="site-confirm-dialog" aria-labelledby="confirm-title">
    <div class="modal-shell confirm-shell">
        <div class="modal-top"><div><p class="eyebrow">ROSEWELL SECURITY CHECK</p><h2 id="confirm-title">Confirm action</h2><p class="note" id="confirm-message">Please confirm this action.</p></div><button class="modal-close" type="button" data-confirm-cancel aria-label="Close dialog">×</button></div>
        <div class="modal-footer confirm-footer"><button class="btn alt" type="button" data-confirm-cancel>Go back</button><button class="btn danger" type="button" id="confirm-continue">Yes, continue</button></div>
    </div>
</dialog>

<footer class="site-footer">
    <div class="wrap footer-inner">
        <div>Rosewell Logistics Inc. · 32 Rosewell Cres., Georgetown, ON L7G 0N3 · CVOR 214-937-338 · WSIB 9636622</div>
        <a href="mailto:dispatch@rosewelllogistics.com">dispatch@rosewelllogistics.com</a>
    </div>
</footer>
<script src="{{ asset('js/site.js') }}" defer></script>
@stack('scripts')
</body>
</html>
