<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\BookingTransactions\BookingTransactionResource;
use App\Filament\Resources\Cities\CityResource;
use App\Filament\Resources\OfficeSpaces\OfficeSpaceResource;
use App\Filament\Support\BookingSummary;
use App\Filament\Widgets\Concerns\ForAdmins;
use App\Models\City;
use App\Models\OfficeSpace;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OfficeOverview extends StatsOverviewWidget
{
    use ForAdmins;

    protected static ?int $sort = 1;

    protected static ?bool $isLazyLoaded = false;

    protected ?string $pollingInterval = '60s';

    protected int|array|null $columns = ['default' => 2, 'xl' => 4];

    protected function getStats(): array
    {
        $offices = OfficeSpace::query()
            ->selectRaw('COUNT(*) AS total, COUNT(CASE WHEN is_open = 1 AND is_full_booked = 0 THEN 1 END) AS available')
            ->toBase()->first();
        $cities = City::query()->count();
        $withOffices = City::query()->has('officeSpaces')->count();
        $bookings = BookingSummary::current();

        return [
            Stat::make('Total kantor', number_format($offices->total, 0, ',', '.'))
                ->description(number_format($offices->available, 0, ',', '.').' tersedia')
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->extraAttributes(['class' => 'fo-stat fo-offices'])
                ->url(OfficeSpaceResource::getUrl()),
            Stat::make('Total kota', number_format($cities, 0, ',', '.'))
                ->description(number_format($withOffices, 0, ',', '.').' dengan kantor')
                ->icon(Heroicon::OutlinedMapPin)
                ->extraAttributes(['class' => 'fo-stat fo-cities'])
                ->url(CityResource::getUrl()),
            Stat::make('Total booking', number_format($bookings->total(), 0, ',', '.'))
                ->description(number_format($bookings->paid, 0, ',', '.').' sudah lunas')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->extraAttributes(['class' => 'fo-stat fo-bookings'])
                ->url(BookingTransactionResource::getUrl()),
            Stat::make('Belum lunas', number_format($bookings->pending, 0, ',', '.'))
                ->description('Cek pembayaran')
                ->descriptionIcon(Heroicon::OutlinedArrowRight)
                ->icon(Heroicon::OutlinedClock)
                ->extraAttributes(['class' => 'fo-stat fo-pending'])
                ->url(BookingSummary::paymentUrl(false)),
        ];
    }
}
