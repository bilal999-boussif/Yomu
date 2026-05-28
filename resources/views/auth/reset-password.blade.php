@extends('layouts.guest')

@section('title', 'Reset Password')

@section('content')
<h2 class="mb-6 text-center text-2xl font-bold text-white">Reset password</h2>

<form method="POST" action="{{ route('password.store') }}" class="space-y-5">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">

    <div>
        <label for="email" class="mb-1 block text-sm font-medium text-white/80">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required class="bmusic-input" />
        @error('email')<p class="mt-1 text-sm text-raspberry">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="password" class="mb-1 block text-sm font-medium text-white/80">New Password</label>
        <input id="password" type="password" name="password" required class="bmusic-input" />
        @error('password')<p class="mt-1 text-sm text-raspberry">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="password_confirmation" class="mb-1 block text-sm font-medium text-white/80">Confirm Password</label>
        <input id="password_confirmation" type="password" name="password_confirmation" required class="bmusic-input" />
    </div>

    <button type="submit" class="bmusic-btn-primary w-full">Reset password</button>
</form>
@endsection
