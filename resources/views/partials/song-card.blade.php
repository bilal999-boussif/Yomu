@props(['song', 'class' => ''])

@php
    $id = (string) ($song['id'] ?? '');
    $img = (string) ($song['image_url'] ?? '');
    if ($img === '' && preg_match('/^(?:yt|pi)\|([a-zA-Z0-9_-]{11})$/', $id, $m)) {
        $img = 'https://i.ytimg.com/vi/'.$m[1].'/hqdefault.jpg';
    }
    $fallback = 'https://ui-avatars.com/api/?name='.urlencode($song['title'] ?? 'BMusic').'&background=0A0A0A&color=B50938&size=256&bold=true';
    if ($img === '') {
        $img = $fallback;
    }
@endphp

<button
    type="button"
    data-bmusic-play='@json($song)'
    class="home-song-card group w-full text-left {{ $class }}"
>
    <div class="home-card-art">
        <img
            src="{{ $img }}"
            alt="{{ $song['title'] ?? '' }}"
            class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
            loading="lazy"
            decoding="async"
            referrerpolicy="no-referrer"
            onerror="this.onerror=null;this.src='{{ $fallback }}';"
        />
        <span class="home-card-play">
            <i class="fa-solid fa-play ml-0.5 text-sm"></i>
        </span>
    </div>
    <p class="mt-3 truncate text-sm font-semibold text-white">{{ $song['title'] ?? 'Unknown' }}</p>
    <p class="truncate text-xs" style="color:#b3b3b3;">{{ $song['artist'] ?? '' }}</p>
</button>
