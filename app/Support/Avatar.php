<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class Avatar
{
    public static function hasPicture(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $pic = $user->profile_picture ?? $user->profile_photo ?? null;

        return $pic !== null && trim($pic) !== '';
    }

    /**
     * Public URL for uploaded profile image: /storage/profiles/filename.jpg
     */
    public static function storageUrl(?User $user): ?string
    {
        if (! self::hasPicture($user)) {
            return null;
        }

        $pic = $user->profile_picture ?? $user->profile_photo;

        return self::pathToAssetUrl($pic);
    }

    public static function pathToAssetUrl(string $stored): string
    {
        $stored = str_replace('\\', '/', trim($stored));

        if (str_starts_with($stored, 'http://') || str_starts_with($stored, 'https://')) {
            return $stored;
        }

        if (str_starts_with($stored, '/storage/')) {
            return asset(ltrim($stored, '/'));
        }

        if (str_starts_with($stored, 'storage/')) {
            return asset($stored);
        }

        if (str_starts_with($stored, 'profiles/')) {
            return asset('storage/'.$stored);
        }

        return asset('storage/profiles/'.$stored);
    }

    public static function url(?User $user, int $size = 128): string
    {
        $stored = self::storageUrl($user);

        if ($stored !== null) {
            return $stored;
        }

        return self::defaultUrl($user?->name ?? 'Guest', $size);
    }

    public static function initials(?string $name): string
    {
        $name = trim($name ?? '');

        if ($name === '') {
            return '?';
        }

        $parts = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($parts) >= 2) {
            return mb_strtoupper(
                mb_substr($parts[0], 0, 1).mb_substr($parts[count($parts) - 1], 0, 1)
            );
        }

        return mb_strtoupper(mb_substr($name, 0, 2));
    }

    public static function normalizeStoredPath(string $stored): string
    {
        $stored = str_replace('\\', '/', trim($stored));

        if (str_contains($stored, '/')) {
            return basename($stored);
        }

        return $stored;
    }

    public static function diskPath(string $stored): string
    {
        $filename = self::normalizeStoredPath($stored);

        return 'profiles/'.$filename;
    }

    public static function fileExistsOnPublicDisk(string $stored): bool
    {
        $relative = self::diskPath($stored);

        if (Storage::disk('public')->exists($relative)) {
            return true;
        }

        return File::exists(storage_path('app/public/'.$relative));
    }

    public static function defaultUrl(string $name, int $size = 128): string
    {
        return 'https://ui-avatars.com/api/?name='.urlencode($name).'&background=1e1b4b&color=a78bfa&size='.$size.'&bold=true';
    }

    public static function deleteForUser(User $user): void
    {
        foreach (array_filter([$user->profile_picture, $user->profile_photo ?? null]) as $stored) {
            if (! is_string($stored) || trim($stored) === '') {
                continue;
            }

            $relative = self::diskPath($stored);

            if (Storage::disk('public')->exists($relative)) {
                Storage::disk('public')->delete($relative);
            }
        }
    }
}
