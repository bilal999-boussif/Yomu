<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaProxyController extends Controller
{
    public function mangaPage(Request $request): Response|StreamedResponse
    {
        $encoded = (string) $request->query('u', '');
        if ($encoded === '') {
            abort(400);
        }

        $url = $this->decodeUrl($encoded);
        if (! $this->isAllowedMangaUrl($url)) {
            abort(403, 'URL not allowed');
        }

        $response = Http::timeout(30)
            ->withOptions(['verify' => app()->environment('local') ? false : true])
            ->withHeaders([
                'User-Agent' => 'Yomu/1.0',
                'Referer' => 'https://mangadex.org/',
            ])
            ->get($url);

        if (! $response->successful()) {
            abort(502, 'Upstream image unavailable');
        }

        $contentType = $response->header('Content-Type') ?: 'image/jpeg';

        return response($response->body(), 200, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    protected function decodeUrl(string $encoded): string
    {
        $padded = strtr($encoded, '-_', '+/');
        $pad = strlen($padded) % 4;
        if ($pad > 0) {
            $padded .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode($padded, true);

        return is_string($decoded) ? $decoded : '';
    }

    protected function isAllowedMangaUrl(string $url): bool
    {
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return str_contains($host, 'mangadex.')
            || str_ends_with($host, 'mangadex.network')
            || str_contains($host, 'consumet')
            || str_contains($host, 'wp.com')
            || str_contains($host, 'mangareader')
            || str_contains($host, 'mangapill');
    }
}
