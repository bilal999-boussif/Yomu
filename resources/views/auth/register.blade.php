@extends('layouts.guest')

@section('title', 'Register')

@section('content')
<h1 class="bm-login-title">Create account</h1>

<form method="POST" action="{{ route('register') }}" class="flex flex-col gap-4">
    @csrf
    <div>
        <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="Name" class="bm-login-field" />
        @error('name')<p class="mt-1 text-sm text-pink-400">{{ $message }}</p>@enderror
    </div>
    <div>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required placeholder="Email" class="bm-login-field" />
        @error('email')<p class="mt-1 text-sm text-pink-400">{{ $message }}</p>@enderror
    </div>
    <div>
        <input id="password" type="password" name="password" required placeholder="Password" class="bm-login-field" />
        @error('password')<p class="mt-1 text-sm text-pink-400">{{ $message }}</p>@enderror
    </div>
    <div>
        <input id="password_confirmation" type="password" name="password_confirmation" required placeholder="Confirm password" class="bm-login-field" />
    </div>
    <button type="submit" class="bm-login-btn-primary">Sign up</button>
</form>

<p class="bm-login-link-muted">
    Already have an account? <a href="{{ route('login') }}">Sign in</a>
</p>
@endsection
