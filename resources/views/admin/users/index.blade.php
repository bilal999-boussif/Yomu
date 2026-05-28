@extends('admin.layouts.app')

@section('title', 'Users')

@section('content')
    <header class="mb-8">
        <h1 class="yomu-section-title">Users</h1>
        <p class="yomu-page-subtitle">Manage registered accounts</p>
    </header>

    <form method="GET" class="yomu-toolbar">
        <div class="yomu-search-inline">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" name="q" value="{{ $search ?? request('q') }}" placeholder="Search name or email…" class="yomu-input" />
        </div>
        <select name="status" class="yomu-select">
            <option value="">All statuses</option>
            <option value="active" @selected(request('status') === 'active')>Active</option>
            <option value="blocked" @selected(request('status') === 'blocked')>Blocked</option>
        </select>
        <select name="role" class="yomu-select">
            <option value="">All roles</option>
            <option value="user" @selected(request('role') === 'user')>User</option>
            <option value="admin" @selected(request('role') === 'admin')>Admin</option>
        </select>
        <button type="submit" class="yomu-btn">Filter</button>
    </form>

    <div class="yomu-table-wrap">
        <div class="yomu-table-scroll">
            <table class="yomu-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Email</th>
                        <th>Joined</th>
                        <th>Last login</th>
                        <th>Status</th>
                        <th>Role</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        @php
                            $lastLogin = $user->activity?->last_login_at ?? $user->last_login_at;
                        @endphp
                        <tr>
                            <td class="text-slate-500">#{{ $user->id }}</td>
                            <td>
                                <div class="yomu-user-cell">
                                    <x-user-avatar :user="$user" size="h-10 w-10" text="text-xs" ring="border-2 border-white/10" />
                                    <span class="font-medium text-white">{{ $user->name }}</span>
                                </div>
                            </td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->created_at?->format('M j, Y') }}</td>
                            <td>{{ $lastLogin?->diffForHumans() ?? '—' }}</td>
                            <td>
                                @if ($user->isBlocked())
                                    <span class="yomu-badge yomu-badge--blocked">Blocked</span>
                                @else
                                    <span class="yomu-badge yomu-badge--active">Active</span>
                                @endif
                            </td>
                            <td>
                                @if ($user->role === 'admin')
                                    <span class="yomu-badge yomu-badge--admin">Admin</span>
                                @else
                                    <span class="yomu-badge yomu-badge--user">User</span>
                                @endif
                            </td>
                            <td>
                                <div class="yomu-actions">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="yomu-btn-icon" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                    @if (! $user->isAdmin())
                                        <form method="POST" action="{{ route('admin.users.toggle-block', $user) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="yomu-btn-icon" title="{{ $user->isBlocked() ? 'Unblock' : 'Block' }}">
                                                <i class="fa-solid {{ $user->isBlocked() ? 'fa-unlock' : 'fa-ban' }}"></i>
                                            </button>
                                        </form>
                                        @if ($user->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="inline" onsubmit="return confirm('Delete this user?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="yomu-btn-icon yomu-btn-icon--danger" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-500">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $users->links('admin.partials.pagination') }}
@endsection
