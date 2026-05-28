<?php

namespace App\Http\Controllers;

use App\Services\SearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function __construct(
        protected SearchService $searchService,
    ) {}

    /** Search page — server-rendered results + JS refresh. */
    public function index(Request $request): View
    {
        $q = trim((string) $request->get('q', ''));
        $type = $this->normalizeType((string) $request->get('type', 'manga'));

        $searchResult = [
            'q' => $q,
            'type' => $type,
            'count' => 0,
            'items' => [],
            'error' => null,
            'source' => null,
        ];

        if (mb_strlen($q) >= 2) {
            try {
                $searchResult = $this->searchService->search($q, $type);
            } catch (\Throwable $e) {
                Log::error('Search page failed', ['query' => $q, 'error' => $e->getMessage()]);
                $searchResult['error'] = 'Search failed. Please try again.';
            }
        }

        return view('search.index', [
            'q' => $q,
            'type' => $type,
            'searchResult' => $searchResult,
        ]);
    }

    /** JSON search — MangaDex/Jikan with Consumet fallback. */
    public function api(Request $request): JsonResponse
    {
        $q = trim((string) $request->get('q', ''));
        $type = $this->normalizeType((string) $request->get('type', 'manga'));

        if ($q === '') {
            return response()->json([
                'q' => '',
                'type' => $type,
                'count' => 0,
                'items' => [],
                'error' => null,
            ]);
        }

        if (mb_strlen($q) < 2) {
            return response()->json([
                'q' => $q,
                'type' => $type,
                'count' => 0,
                'items' => [],
                'error' => 'Enter at least 2 characters.',
            ], 422);
        }

        try {
            $cacheKey = 'search_'.md5(mb_strtolower($q)).'_'.$type;
            $fromCache = Cache::has($cacheKey);

            $payload = $this->searchService->search($q, $type);
            $payload['from_cache'] = $fromCache;

            return response()
                ->json($payload)
                ->header('Cache-Control', 'private, max-age='.config('yomu.search_cache_ttl', 3600));
        } catch (\Throwable $e) {
            Log::error('Search API failed', ['query' => $q, 'type' => $type, 'error' => $e->getMessage()]);

            return response()->json([
                'q' => $q,
                'type' => $type,
                'count' => 0,
                'items' => [],
                'error' => 'Search failed. Please try again.',
            ], 200);
        }
    }

    protected function normalizeType(string $type): string
    {
        return $type === 'anime' ? 'anime' : 'manga';
    }
}
