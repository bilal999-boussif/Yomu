@extends('layouts.app')

@section('title', 'Settings')

@section('content')
<div class="bmusic-fade-in mx-auto max-w-xl">
    <h1 class="text-3xl font-bold">Settings</h1>
    <p class="mt-1 mb-8 text-white/45">Customize your BMusic experience</p>

    @if (session('status'))
        <div class="mb-6 rounded-xl border border-raspberry/30 bg-raspberry/10 px-4 py-3 text-sm text-raspberry">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('settings.update') }}" class="bmusic-card space-y-6 p-6">
        @csrf
        @method('PATCH')

        <div>
            <label class="mb-2 block text-sm font-medium text-white/70">Theme</label>
            <select name="theme" class="bmusic-input">
                <option value="dark" @selected($settings->theme === 'dark')>Dark</option>
                <option value="light" @selected($settings->theme === 'light')>Light</option>
                <option value="system" @selected($settings->theme === 'system')>System</option>
            </select>
        </div>

        <label class="flex cursor-pointer items-center justify-between rounded-xl bg-white/5 px-4 py-3">
            <span class="text-sm font-medium">Push notifications</span>
            <input type="checkbox" name="notifications" value="1" class="h-5 w-5 rounded accent-raspberry" @checked($settings->notifications) />
        </label>

        <label class="flex cursor-pointer items-center justify-between rounded-xl bg-white/5 px-4 py-3">
            <span class="text-sm font-medium">Autoplay next track</span>
            <input type="checkbox" name="autoplay" value="1" class="h-5 w-5 rounded accent-raspberry" @checked($settings->autoplay) />
        </label>

        <button type="submit" class="bmusic-btn-primary w-full">Save settings</button>
    </form>

    <div class="mt-8 bmusic-card p-6">
        <h2 class="font-semibold">Account</h2>
        <p class="mt-1 text-sm text-white/45">Manage your profile and security</p>
        <a href="{{ route('profile.show') }}" class="bmusic-btn-ghost mt-4 inline-flex">Edit profile</a>
    </div>

    <div class="mt-8 bmusic-card p-6">
        <h2 class="font-semibold">Send feedback</h2>
        <p class="mt-1 text-sm text-white/45">Tell us what you think about BMusic</p>
        <form method="POST" action="{{ route('feedback.store') }}" class="mt-4 space-y-4">
            @csrf
            <textarea name="message" rows="4" required minlength="10" class="bmusic-input w-full resize-y" placeholder="Your message…">{{ old('message') }}</textarea>
            <button type="submit" class="bmusic-btn-primary">Send feedback</button>
        </form>
    </div>
</div>
@endsection
