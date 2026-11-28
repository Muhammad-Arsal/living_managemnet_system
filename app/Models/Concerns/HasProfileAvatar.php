<?php

namespace App\Models\Concerns;

trait HasProfileAvatar
{
    public function getAvatarUrlAttribute(): ?string
    {
        $path = $this->profile?->avatar;

        if (! is_string($path) || $path === '') {
            return null;
        }

        $path = ltrim($path, '/');
        $stored = storage_path('app/public/'.$path);
        $published = public_path('storage/'.$path);

        if (! is_file($stored) || ! is_file($published)) {
            return null;
        }

        // Root-relative so avatars work regardless of APP_URL host/port
        // (e.g. localhost vs 127.0.0.1:8000).
        return '/storage/'.$path;
    }
}
