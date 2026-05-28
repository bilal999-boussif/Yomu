<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Avatar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()->with('activity')->orderByDesc('created_at');

        if ($search = trim((string) $request->get('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->get('status')) {
            if ($status === 'blocked') {
                $query->where(function ($q) {
                    $q->where('status', 'blocked')->orWhere('is_blocked', true);
                });
            } elseif ($status === 'active') {
                $query->where(function ($q) {
                    $q->where('status', '!=', 'blocked')->where('is_blocked', false);
                });
            }
        }

        if ($role = $request->get('role')) {
            if (in_array($role, ['user', 'admin'], true)) {
                $query->where('role', $role);
            }
        }

        $users = $query->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users', 'search'));
    }

    public function edit(User $user): View
    {
        $user->load('activity');

        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id && $request->input('role') !== 'admin') {
            return back()->withErrors(['role' => 'You cannot remove your own admin role.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(['user', 'admin'])],
            'status' => ['required', Rule::in(['active', 'blocked'])],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
            'remove_picture' => ['sometimes', 'boolean'],
        ]);

        if ($request->boolean('remove_picture')) {
            Avatar::deleteForUser($user);
            $user->profile_picture = null;
            $user->profile_photo = null;
        }

        if ($request->hasFile('profile_picture')) {
            Avatar::deleteForUser($user);
            Storage::disk('public')->makeDirectory('profiles');
            $stored = $request->file('profile_picture')->store('profiles', 'public');
            $filename = basename($stored);
            $user->profile_picture = $filename;
            $user->profile_photo = $filename;
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->role = $validated['role'];
        $user->status = $validated['status'];
        $user->is_blocked = $validated['status'] === 'blocked';

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return redirect()->route('admin.users.index')->with('status', 'User updated successfully.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('status', 'User deleted.');
    }

    public function toggleBlock(User $user): RedirectResponse
    {
        if ($user->isAdmin()) {
            return back()->withErrors(['user' => 'Cannot block an admin account.']);
        }

        $blocked = ! $user->isBlocked();
        $user->status = $blocked ? 'blocked' : 'active';
        $user->is_blocked = $blocked;
        $user->save();

        $label = $blocked ? 'blocked' : 'unblocked';

        return back()->with('status', "User {$label}.");
    }
}
