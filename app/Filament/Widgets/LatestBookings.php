<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\BookingTransactions\BookingTransactionResource;
use App\Filament\Widgets\Concerns\ForAdmins;
use App\Models\BookingTransaction;
use Filament\Actions\Action;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Str;

class LatestBookings extends TableWidget
{
    use ForAdmins;

    protected static ?int $sort = 4;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Booking terbaru')
            ->query(BookingTransaction::query()
                ->with(['officeSpace' => fn ($office) => $office->withTrashed()->select('id', 'name')])
                ->latest()->orderByDesc('id')->limit(5))
            ->paginated(false)
            ->poll('60s')
            ->headerActions([
                Action::make('all')
                    ->label('Lihat semua')
                    ->link()
                    ->icon(Heroicon::OutlinedArrowRight)
                    ->iconPosition(IconPosition::After)
                    ->url(BookingTransactionResource::getUrl()),
            ])
            ->recordUrl(fn (BookingTransaction $record) => BookingTransactionResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('booking_trx_id')->label('Kode booking')->color('primary')->weight('medium')
                    ->extraAttributes(['class' => 'fo-code'])
                    ->description(fn (BookingTransaction $record) => Str::limit($record->name, 16)),
                TextColumn::make('name')->label('Pemesan')->limit(28)->visibleFrom('sm'),
                TextColumn::make('officeSpace.name')->label('Kantor')->limit(32)->visibleFrom('xl')->placeholder('Kantor tidak tersedia'),
                TextColumn::make('created_at')->label('Dibuat (WIB)')->visibleFrom('xl')
                    ->dateTime('d M Y, H:i', 'Asia/Jakarta'),
                TextColumn::make('total_amount')->label('Total')->visibleFrom('sm')->alignEnd()
                    ->formatStateUsing(fn ($state) => 'Rp '.number_format($state, 0, ',', '.')),
                TextColumn::make('is_paid')->label('Status')->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Lunas' : 'Menunggu')
                    ->color(fn ($state) => $state ? 'success' : 'warning'),
            ])
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading('Belum ada booking')
            ->emptyStateDescription('Lima booking terbaru akan muncul di sini.');
    }
}
