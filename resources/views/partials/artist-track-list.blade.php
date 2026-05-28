@props(['tracks' => [], 'showPlayCount' => false])

<div class="rounded-[12px] p-2" style="background:#181818;">
    <ul>
        @foreach ($tracks as $index => $track)
            @php $song = is_array($track) ? $track : $track->toPlayerArray(); @endphp
            <li class="bm-track-row group" data-bmusic-play='@json($song)'>
                <span class="w-6 text-center text-sm group-hover:hidden" style="color:#b3b3b3;">{{ $index + 1 }}</span>
                <span class="hidden w-6 group-hover:block" style="color:#B50938;"><i class="fa-solid fa-play text-xs"></i></span>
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
                    @endif
                </div>
                @if ($showPlayCount)
                    <span class="hidden text-sm sm:block" style="color:#b3b3b3;">{{ $song['play_count'] ?? '' }}</span>
                @endif
                <span class="text-sm tabular-nums" style="color:#b3b3b3;">{{ $song['duration_formatted'] ?? '—' }}</span>
            </li>
        @endforeach
    </ul>
</div>
