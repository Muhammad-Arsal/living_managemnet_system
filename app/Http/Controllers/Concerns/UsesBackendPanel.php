<?php

namespace App\Http\Controllers\Concerns;

trait UsesBackendPanel
{
    protected function panelRouteName(string $name): string
    {
        return backend_panel().'.'.$name;
    }
}
