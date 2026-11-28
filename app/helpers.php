<?php

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Storage;

if (! function_exists('site_logo')) {
    function site_logo(): string
    {
        try {
            $logo = SiteSetting::getValue('logo');

            if (! empty($logo) && Storage::disk('public_uploads')->exists($logo)) {
                $publicUrl = rtrim((string) config('filesystems.disks.public_uploads.url'), '/');

                if ($publicUrl !== '') {
                    return $publicUrl.'/'.ltrim($logo, '/');
                }
            }
        } catch (Throwable) {
            // Settings table may not exist yet during early boot/migrate.
        }

        if (file_exists(public_path('img/logo.svg'))) {
            return asset('img/logo.svg');
        }

        if (file_exists(public_path('img/logo-mark.svg'))) {
            return asset('img/logo-mark.svg');
        }

        return asset('vendor/sneat/img/favicon/favicon.ico');
    }
}

if (! function_exists('site_favicon')) {
    function site_favicon(): string
    {
        try {
            $favicon = SiteSetting::getValue('favicon');

            if (! empty($favicon) && Storage::disk('public_uploads')->exists($favicon)) {
                $publicUrl = rtrim((string) config('filesystems.disks.public_uploads.url'), '/');

                if ($publicUrl !== '') {
                    return $publicUrl.'/'.ltrim($favicon, '/');
                }
            }
        } catch (Throwable) {
            // Settings table may not exist yet during early boot/migrate.
        }

        if (file_exists(public_path('favicon.ico'))) {
            return asset('favicon.ico');
        }

        return asset('vendor/sneat/img/favicon/favicon.ico');
    }
}

if (! function_exists('password_rule_hint')) {
    function password_rule_hint(): string
    {
        return 'Password must be at least 8 characters and include uppercase, lowercase, a number, and a symbol.';
    }
}

if (! function_exists('avatar_placeholder')) {
    function avatar_placeholder(string $initials = 'U'): string
    {
        $safe = htmlspecialchars(strtoupper(substr($initials, 0, 2)), ENT_QUOTES, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100">'
            .'<rect fill="#d1fae5" width="100" height="100"/>'
            .'<text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" '
            .'fill="#065f46" font-size="36" font-family="Public Sans, Arial, sans-serif" font-weight="600">'
            .$safe
            .'</text></svg>';

        return 'data:image/svg+xml,'.rawurlencode($svg);
    }
}

if (! function_exists('audit_model_label')) {
    function audit_model_label(?string $auditableType): string
    {
        if ($auditableType === null || $auditableType === '') {
            return '—';
        }

        return strtolower(class_basename($auditableType));
    }
}

if (! function_exists('backend_panel')) {
    function backend_panel(): string
    {
        $name = request()->route()?->getName();

        if (is_string($name)) {
            foreach (['staff', 'council', 'admin'] as $panel) {
                if ($name === $panel || str_starts_with($name, $panel.'.')) {
                    return $panel;
                }
            }
        }

        foreach (['staff', 'council', 'admin'] as $panel) {
            if (auth($panel)->check()) {
                return $panel;
            }
        }

        return 'admin';
    }
}

if (! function_exists('panel_route')) {
    function panel_route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        return route(backend_panel().'.'.$name, $parameters, $absolute);
    }
}

if (! function_exists('audit_event_label')) {
    function audit_event_label(?string $event): string
    {
        return $event !== null && $event !== ''
            ? ucfirst($event)
            : '—';
    }
}
