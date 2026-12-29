<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A signature written on the screen pad, sent as a PNG data URL.
 */
class DrawnSignature implements ValidationRule
{
    private const PREFIX = 'data:image/png;base64,';

    private const MAX_BYTES = 512 * 1024;

    private const MAX_WIDTH = 2000;

    private const MAX_HEIGHT = 1200;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! $this->isPng($value)) {
            $fail('The signature could not be read. Please clear the box and sign again.');
        }
    }

    private function isPng(string $value): bool
    {
        if (! str_starts_with($value, self::PREFIX) || strlen($value) > self::MAX_BYTES * 1.4) {
            return false;
        }

        $contents = base64_decode(substr($value, strlen(self::PREFIX)), true);
        if ($contents === false || $contents === '' || strlen($contents) > self::MAX_BYTES) {
            return false;
        }

        $size = @getimagesizefromstring($contents);
        if ($size === false || $size[2] !== IMAGETYPE_PNG || $size[0] > self::MAX_WIDTH || $size[1] > self::MAX_HEIGHT) {
            return false;
        }

        return @imagecreatefromstring($contents) !== false;
    }
}
