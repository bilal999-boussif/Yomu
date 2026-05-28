@extends('admin.layouts.app')

@section('title', 'Edit user')

@section('content')
    <a href="{{ route('admin.users.index') }}" class="yomu-back-link">
        <i class="fa-solid fa-arrow-left"></i> Back to users
    </a>

    <header class="mb-8">
        <h1 class="yomu-section-title">Edit user</h1>
        <p class="yomu-page-subtitle">{{ $user->email }}</p>
    </header>

    <form method="POST" action="{{ route('admin.users.update', $user) }}" enctype="multipart/form-data" class="yomu-card-panel max-w-lg space-y-4">
        @csrf
        @method('PUT')

        <div class="yomu-admin-avatar-edit">
            <x-user-avatar :user="$user" size="h-20 w-20" text="text-xl" ring="border-4 border-violet-500/30" />
            <div class="min-w-0 flex-1 space-y-2">
                <label class="yomu-label">Profile picture</label>
                <input type="file" name="profile_picture" accept="image/jpeg,image/png,image/jpg" class="yomu-input w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-violet-600 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-white hover:file:bg-violet-500" />
                <p class="text-xs text-slate-500">JPG or PNG, max 4 MB. Uploading replaces the current photo.</p>
                @if (\App\Support\Avatar::hasPicture($user))
                    <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-400">
                        <input type="checkbox" name="remove_picture" value="1" class="rounded accent-violet-500" />
                        Remove profile picture
                    </label>
                @endif
                @error('profile_picture')<p class="text-xs text-red-400">{{ $message }}</p>@enderror
            </div>
        </div>

        <div>
            <label class="yomu-label">Name</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="yomu-input w-full" />
            @error('name')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="yomu-label">Email</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="yomu-input w-full" />
            @error('email')<p class="mt-1 text-xs text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="yomu-label">Role</label>
            <select name="role" class="yomu-select w-full">
                <option value="user" @selected(old('role', $user->role) === 'user')>User</option>
                <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin</option>
            </select>
        </div>
        <div>
            <label class="yomu-label">Status</label>
            <select name="status" class="yomu-select w-full">
                <option value="active" @selected(old('status', $user->status ?? 'active') === 'active')>Active</option>
                <option value="blocked" @selected(old('status', $user->status ?? ($user->is_blocked ? 'blocked' : 'active')) === 'blocked')>Blocked</option>
            </select>
        </div>
        <div>
            <label class="yomu-label">New password (optional)</label>
            <input type="password" name="password" class="yomu-input w-full" autocomplete="new-password" />
            <input type="password" name="password_confirmation" placeholder="Confirm password" class="yomu-input mt-2 w-full" autocomplete="new-password" />
        </div>
        <button type="submit" class="yomu-btn gap-2">
            <i class="fa-solid fa-save"></i> Save changes
        </button>
    </form>

    @if ($user->id !== auth()->id() && ! $user->isAdmin())
        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="mt-6" onsubmit="return confirm('Delete this user permanently?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="yomu-btn-danger gap-2">
                <i class="fa-solid fa-trash"></i> Delete user
            </button>
        </form>
    @endif
@endsection
