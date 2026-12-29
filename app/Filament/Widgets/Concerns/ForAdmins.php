<?php

namespace App\Filament\Widgets\Concerns;

use Filament\Facades\Filament;

trait ForAdmins
{
    public static function canView(): bool
    {
        return Filament::auth()->user()?->isAdmin() === true;
    }
}
