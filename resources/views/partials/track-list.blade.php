@props(['tracks' => [], 'showHeader' => true])

<div class="overflow-hidden rounded-[12px] p-2" style="background:#181818;">
    @if ($showHeader)
        <div class="hidden grid-cols-[40px_1fr_80px] gap-4 border-b border-[#333] px-4 py-3 text-xs font-semibold uppercase tracking-wider sm:grid" style="color:#b3b3b3;">
            <span>#</span>
            <span>Title</span>
            <span class="text-right">Duration</span>
        </div>
    @endif
    <ul>
        @foreach ($tracks as $index => $track)
            @php
                $song = is_array($track) ? $track : $track->toPlayerArray();
            @endphp
            <li
                class="bm-track-row group"
                data-bmusic-play='@json($song)'
            >
                <span class="w-8 text-center text-sm tabular-nums group-hover:hidden" style="color:#b3b3b3;">{{ $index + 1 }}</span>
                <span class="hidden w-8 text-center group-hover:block" style="color:#B50938;"><i class="fa-solid fa-play text-xs"></i></span>
                @include('partials.song-thumb', ['song' => $song])
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-medium">{{ $song['title'] }}</p>
                    @if (!empty($song['artist']))
                        <a
                            href="{{ route('artist.show', ['slug' => urlencode($song['artist'])]) }}"
                            class="truncate text-xs hover:underline"
                            style="color:#b3b3b3;"
                            @click.stop
                        >{{ $song['artist'] }}</a>
                    @else
                        <p class="truncate text-xs" style="color:#b3b3b3;">Unknown</p>
                    @endif
                </div>
                <span class="text-right text-sm tabular-nums" style="color:#b3b3b3;">{{ $song['duration_formatted'] ?? '—' }}</span>
            </li>
        @endforeach
    </ul>
</div>
