<?php

namespace App\Enums;

enum SignatureSource: string
{
    case Upload = 'upload';
    case Drawn = 'drawn';

    public function label(): string
    {
        return match ($this) {
            self::Upload => 'Uploaded signature',
            self::Drawn => 'Signed on screen',
        };
    }

    public function column(): string
    {
        return match ($this) {
            self::Upload => 'signature_path',
            self::Drawn => 'drawn_signature_path',
        };
    }

    public function other(): self
    {
        return $this === self::Upload ? self::Drawn : self::Upload;
    }
}
