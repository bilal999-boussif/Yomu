<?php

namespace App\Support;

/**
 * Drops tracks that are very likely Indian / spiritual-mantra catalogue, not Maghreb pop.
 */
final class MaghrebMusicFilter
{
    /**
     * @param  array<string, mixed>  $song
     */
    public function passes(array $song): bool
    {
        $title = (string) ($song['title'] ?? '');
        $artist = (string) ($song['artist'] ?? '');
        $album = (string) ($song['album'] ?? '');
        $blob = mb_strtolower(trim($title.' '.$artist.' '.$album), 'UTF-8');

        if ($this->containsDevanagari($title.' '.$artist)) {
            return false;
        }

        foreach (config('morocco_home.blocked_uploader_substrings', []) as $kw) {
            $k = mb_strtolower(trim((string) $kw), 'UTF-8');
            if ($k !== '' && str_contains($blob, $k)) {
                return false;
            }
        }

        foreach (config('morocco_home.blocked_keywords', []) as $kw) {
            $k = mb_strtolower(trim((string) $kw), 'UTF-8');
            if ($k !== '' && str_contains($blob, $k)) {
                return false;
            }
        }

        foreach (config('morocco_home.blocked_regex', []) as $pattern) {
            $p = trim((string) $pattern);
            if ($p !== '' && @preg_match($p, $blob) === 1) {
                return false;
            }
        }

        return true;
    }

    private function containsDevanagari(string $text): bool
    {
        return (bool) preg_match('/[\x{0900}-\x{097F}]/u', $text);
    }
}
