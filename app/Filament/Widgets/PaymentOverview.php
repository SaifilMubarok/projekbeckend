<?php

namespace App\Filament\Widgets;

use App\Filament\Support\BookingSummary;
use App\Filament\Widgets\Concerns\ForAdmins;
use Filament\Widgets\Widget;

class PaymentOverview extends Widget
{
    use ForAdmins;

    protected static ?int $sort = 3;

    protected static ?bool $isLazyLoaded = false;

    protected string $view = 'filament.widgets.payment-overview';

    protected function getViewData(): array
    {
        return ['summary' => BookingSummary::current()];
    }
}
