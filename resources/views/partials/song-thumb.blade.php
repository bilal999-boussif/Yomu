@props(['song', 'class' => 'h-10 w-10 shrink-0 rounded object-cover', 'rounded' => 'rounded'])

@php
    $id = (string) ($song['id'] ?? '');
    $src = (string) ($song['image_url'] ?? '');
    if ($src === '' && preg_match('/^(?:yt|pi)\|([a-zA-Z0-9_-]{11})$/', $id, $m)) {
        $src = 'https://i.ytimg.com/vi/'.$m[1].'/hqdefault.jpg';
    }
    $label = urlencode(($song['title'] ?? 'BMusic').' '.($song['artist'] ?? ''));
    $fallback = 'https://ui-avatars.com/api/?name='.$label.'&background=0A0A0A&color=B50938&size=256&bold=true';
    if ($src === '') {
        $src = $fallback;
    }
@endphp

<img
    src="{{ $src }}"
    alt="{{ $song['title'] ?? '' }}"
    class="{{ $class }} {{ $rounded }}"
    style="background:#282828;"
    loading="lazy"
    decoding="async"
    referrerpolicy="no-referrer"
    onerror="this.onerror=null;this.src='{{ $fallback }}';"
/>
