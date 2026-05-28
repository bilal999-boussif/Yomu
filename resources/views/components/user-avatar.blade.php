@props([
    'user',
    'size' => 'h-28 w-28',
    'text' => 'text-3xl',
    'ring' => 'border-4 border-violet-500/40 ring-2 ring-cyan-500/20',
])

@php
    $initials = \App\Support\Avatar::initials($user->name ?? '');
    $imageUrl = \App\Support\Avatar::storageUrl($user);
    $cacheBust = $user->updated_at?->timestamp ?? time();
    $imageSrc = $imageUrl ? $imageUrl.(str_contains($imageUrl, '?') ? '&' : '?').'v='.$cacheBust : null;
@endphp

<div {{ $attributes->merge(['class' => 'relative inline-flex shrink-0 '.$size]) }}>
    @if ($imageSrc)
        <img
            src="{{ $imageSrc }}"
            alt="{{ $user->name }}"
            class="h-full w-full rounded-full object-cover shadow-lg {{ $ring }}"
            referrerpolicy="no-referrer"
            data-user-avatar-img
            onerror="this.classList.add('hidden'); this.nextElementSibling?.classList.remove('hidden');"
        />
    @endif
    <div
        class="yomu-default-avatar h-full w-full {{ $text }} {{ $ring }} {{ $imageSrc ? 'hidden' : '' }}"
        data-user-avatar-fallback
        aria-hidden="{{ $imageSrc ? 'true' : 'false' }}"
    >{{ $initials }}</div>
</div>
