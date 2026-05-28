@extends('layouts.guest')

@section('title', 'Forgot Password')

@section('content')
<h2 class="mb-2 text-center text-2xl font-bold text-white">Forgot password?</h2>
<p class="mb-6 text-center text-sm bm-auth-muted">Enter your email and we'll send you a reset link.</p>

@if (session('status'))
    <div class="mb-4 rounded-lg border border-raspberry/30 bg-raspberry/15 px-4 py-3 text-sm text-raspberry">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('password.email') }}" class="space-y-5">
    @csrf
    <div>
        <label for="email" class="bmusic-label">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required class="bmusic-input" placeholder="you@example.com" />
        @error('email')<p class="mt-1 text-sm text-raspberry">{{ $message }}</p>@enderror
    </div>
    <button type="submit" class="bmusic-btn-primary w-full">Email reset link</button>
</form>

<p class="mt-6 text-center text-sm bm-auth-muted">
    <a href="{{ route('login') }}" class="bm-auth-link">← Back to login</a>
</p>
@endsection
