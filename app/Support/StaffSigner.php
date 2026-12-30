<?php

namespace App\Support;

/**
 * The saved signature of the admin or staff member completing a document.
 */
class StaffSigner
{
    public static function name(): string
    {
        return (string) (auth('admin')->user() ?? auth('staff')->user())?->name;
    }

    /**
     * @return array{signature: string, name: string, date: string}|null
     */
    public static function current(): ?array
    {
        $user = auth('admin')->user() ?? auth('staff')->user();
        $signature = $user?->profile?->signature;

        if (! is_string($signature) || $signature === '') {
            return null;
        }

        return [
            'signature' => $signature,
            'name' => (string) $user->name,
            'date' => now()->format('d M Y'),
        ];
    }
}
