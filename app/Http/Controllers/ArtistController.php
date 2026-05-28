<?php

namespace App\Http\Controllers;

use App\Services\MusicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ArtistController extends Controller
{
    public function __construct(protected MusicService $music) {}

    /** Instant shell — tracks load via API */
    public function show(string $slug): View
    {
        $name = urldecode($slug);
        $known = $this->music->matchKnownArtist($name);
        $canonical = (string) ($known['canonical'] ?? $name);

        return view('artists.show', [
            'name' => $name,
            'canonical' => $canonical,
            'country' => $known['country'] ?? null,
            'image' => $known['image_url'] ?? null,
            'monthlyListeners' => (string) ($known['monthly_listeners'] ?? ''),
            'slug' => $slug,
        ]);
    }

    /** Fast artist card for expanded player (cached, no track search). */
    public function info(Request $request): JsonResponse
    {
        $name = trim((string) $request->query('name', ''));
        if ($name === '') {
            return response()->json(['artist' => null]);
        }

        $cacheKey = 'bm_artist_info_v2_'.md5(mb_strtolower($name));
        $artist = Cache::remember($cacheKey, now()->addDays(14), function () use ($name) {
            $known = $this->music->matchKnownArtist($name);
            $canonical = (string) ($known['canonical'] ?? $name);
            $country = (string) ($known['country'] ?? '');

            return [
                'name' => $canonical,
                'country' => $country,
                'monthly_listeners' => (string) ($known['monthly_listeners'] ?? $this->fakeMonthlyListeners($canonical)),
                'bio' => $this->buildBio($canonical, 0, $known),
                'image' => $known['image_url'] ?? $this->artistImageUrl($canonical),
            ];
        });

        return response()->json(['artist' => $artist]);
    }

    public function tracks(string $slug): JsonResponse
    {
        $name = urldecode($slug);
        $ttl = (int) config('music.cache_search', 86400);
        $cacheKey = 'bmusic_artist_tracks_api_v1_'.md5(strtolower($name));

        $data = Cache::remember($cacheKey, $ttl, fn () => $this->buildArtistPayload($name));

        return response()->json($data);
    }

    /** @return array<string, mixed> */
    protected function buildArtistPayload(string $name): array
    {
        $known = $this->music->matchKnownArtist($name);
        $canonical = (string) ($known['canonical'] ?? $name);

        $tracks = $this->music->searchArtistTracks($canonical, 20);
        $tracks = $this->uniqueTracks($tracks);

        $popular = array_slice($tracks, 0, 5);
        $discography = $this->buildDiscography($tracks);
        $monthlyListeners = (string) ($known['monthly_listeners'] ?? $this->fakeMonthlyListeners($canonical));
        $bio = $this->buildBio($canonical, count($tracks), $known);

        $allTracks = array_map(function ($track, $index) {
            $track['play_count'] = $this->fakePlayCount($track['id'] ?? (string) $index, $index);

            return $track;
        }, $tracks, array_keys($tracks));

        return [
            'popular' => $popular,
            'discography' => $discography,
            'allTracks' => $allTracks,
            'monthlyListeners' => $monthlyListeners,
            'bio' => $bio,
            'image' => $known['image_url'] ?? ($tracks[0]['image_url'] ?? null),
        ];
    }

    protected function uniqueTracks(array $tracks): array
    {
        $seen = [];
        $out = [];
        foreach ($tracks as $track) {
            $key = ($track['id'] ?? '').'|'.($track['title'] ?? '');
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $out[] = $track;
            }
        }

        return $out;
    }

    protected function buildDiscography(array $tracks): array
    {
        $map = [];
        foreach ($tracks as $track) {
            $album = $track['album'] ?? 'Singles';
            if ($album === 'BMusic') {
                $album = 'Singles & Features';
            }
            $key = strtolower($album);
            if (! isset($map[$key])) {
                $map[$key] = [
                    'name' => $album,
                    'image_url' => $track['image_url'] ?? null,
                    'year' => date('Y'),
                    'track_count' => 0,
                ];
            }
            $map[$key]['track_count']++;
        }

        return array_values($map);
    }

    protected function fakeMonthlyListeners(string $name): string
    {
        $n = abs(crc32(strtolower($name))) % 8900000 + 120000;

        if ($n >= 1000000) {
            return number_format($n / 1000000, 1).'M';
        }

        return number_format($n / 1000).'K';
    }

    protected function fakePlayCount(string $id, int $index): string
    {
        $n = abs(crc32($id)) % 50000000 + (5000000 - $index * 400000);

        if ($n >= 1000000) {
            return number_format($n / 1000000, 1).'M';
        }

        return number_format($n / 1000).'K';
    }

    /** @param  array<string, mixed>|null  $known */
    protected function buildBio(string $name, int $trackCount, ?array $known): string
    {
        $catalog = $trackCount > 0
            ? " Explore {$trackCount}+ tracks including hits, collaborations, and fan favorites on BMusic."
            : ' Stream their catalog, hits, and collaborations on BMusic.';

        if ($known) {
            $country = $known['country'] ?? 'Morocco';

            return "{$name} is a leading artist from {$country}, known across the Maghreb and global streaming charts."
                .$catalog;
        }

        return "{$name} is an artist discovered through BMusic's global catalog. "
            ."With tracks spanning multiple styles and regions, {$name} has built a growing audience "
            .'across streaming platforms.'.$catalog;
    }

    protected function artistImageUrl(string $name): string
    {
        $label = urlencode($name);

        return "https://ui-avatars.com/api/?name={$label}&background=1a0a10&color=B50938&size=512&bold=true";
    }
}
