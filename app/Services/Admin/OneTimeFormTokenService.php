<?php

namespace App\Services\Admin;

use Illuminate\Support\Str;

class OneTimeFormTokenService
{
    public function issue(string $bucket): string
    {
        $token = (string) Str::uuid();
        session()->put($this->key($bucket, $token), true);

        return $token;
    }

    public function isValid(string $bucket, string $token): bool
    {
        return session()->has($this->key($bucket, $token));
    }

    public function consume(string $bucket, string $token): bool
    {
        $key = $this->key($bucket, $token);

        if (! session()->has($key)) {
            return false;
        }

        session()->forget($key);

        return true;
    }

    public function restore(string $bucket, string $token): void
    {
        session()->put($this->key($bucket, $token), true);
    }

    private function key(string $bucket, string $token): string
    {
        return 'one_time_form_tokens.'.$bucket.'.'.$token;
    }
}
