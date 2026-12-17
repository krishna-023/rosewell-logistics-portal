@extends('layouts.site')
@section('title', 'Dispatch login')
@section('content')
<section class="section"><div class="wrap login-wrap">
    <p class="eyebrow">STAFF ACCESS</p><h1 class="page-title">Dispatch portal login</h1>
    <p class="lead">Sign in with your Rosewell dispatch account. Load, customer and payment details are not publicly accessible.</p>
    @if ($errors->any()) <div class="flash error" role="alert">{{ $errors->first() }}</div> @endif
    <form method="POST" action="{{ route('dispatch.login.submit') }}" class="card form-card login-card">
        @csrf
        <div class="form-grid one-col">
            <div><label for="email">Email address</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" autofocus></div>
            <div><label for="password">Password</label><input id="password" name="password" type="password" required autocomplete="current-password"></div>
            <div><label class="checkbox-label"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label></div>
            <div><button class="btn" type="submit">Sign in to dispatch</button></div>
        </div>
    </form>
    <p class="note">Staff accounts are created by the system administrator. There is no public registration.</p>
</div></section>
@endsection
