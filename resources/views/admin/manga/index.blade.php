@extends('admin.layouts.app')

@section('title', 'Manga')

@section('content')
    <header class="mb-8">
        <h1 class="yomu-section-title">Manga management</h1>
        <p class="yomu-page-subtitle">Most viewed manga — block or feature titles</p>
    </header>

    <form method="GET" class="yomu-toolbar">
        <div class="yomu-search-inline">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" name="q" value="{{ $search ?? request('q') }}" placeholder="Search title or ID…" class="yomu-input" />
        </div>
        <select name="filter" class="yomu-select">
            <option value="">All</option>
            <option value="featured" @selected(request('filter') === 'featured')>Featured</option>
            <option value="blocked" @selected(request('filter') === 'blocked')>Blocked</option>
        </select>
        <button type="submit" class="yomu-btn">Filter</button>
    </form>

    <div class="yomu-table-wrap">
        <div class="yomu-table-scroll">
            <table class="yomu-table">
                <thead>
                    <tr>
                        <th>Cover</th>
                        <th>Title</th>
                        <th>MangaDex ID</th>
                        <th>Views</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($manga as $item)
                        <tr>
                            <td>
                                @if ($item->cover_url)
                                    <img src="{{ $item->cover_url }}" alt="" class="h-12 w-9 rounded-lg border border-white/10 object-cover" />
                                @endif
                            </td>
                            <td class="font-medium text-white">{{ $item->title }}</td>
                            <td class="font-mono text-xs text-slate-500">{{ Str::limit($item->manga_id, 24) }}</td>
                            <td>{{ number_format($item->view_count) }}</td>
                            <td>
                                @if ($item->is_blocked)
                                    <span class="yomu-badge yomu-badge--blocked">Blocked</span>
                                @elseif ($item->is_featured)
                                    <span class="yomu-badge yomu-badge--admin">Featured</span>
                                @else
                                    <span class="yomu-badge yomu-badge--active">Visible</span>
                                @endif
                            </td>
                            <td>
                                <div class="yomu-actions">
                                    <form method="POST" action="{{ route('admin.manga.toggle-featured', $item->manga_id) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="yomu-btn-icon" title="Toggle featured"><i class="fa-solid fa-star"></i></button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.manga.toggle-block', $item->manga_id) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="yomu-btn-icon yomu-btn-icon--danger" title="Toggle block"><i class="fa-solid fa-ban"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-500">No manga views recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $manga->links('admin.partials.pagination') }}
@endsection
