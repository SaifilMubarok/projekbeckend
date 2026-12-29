<?php

namespace App\Filament\Resources\BookingTransactions\Tables;

use App\Models\BookingTransaction;
use App\Services\BookingWhatsApp;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class BookingTransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50])
            ->deferLoading()
            ->columns([
                TextColumn::make('booking_trx_id')
                    ->searchable(),

                TextColumn::make('name')
                    ->searchable(),

                TextColumn::make('phone_number')
                    ->searchable(),

                TextColumn::make('officeSpace.name')
                    ->searchable(),

                TextColumn::make('started_at')
                    ->date()
                    ->sortable(),

                TextColumn::make('ended_at')
                    ->date()
                    ->sortable(),

                TextColumn::make('duration')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('total_amount')
                    ->numeric()
                    ->sortable(),

                IconColumn::make('is_paid')
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->label('Sudah Bayar?'),

                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_paid')
                    ->label('Status pembayaran')
                    ->placeholder('Semua status')
                    ->trueLabel('Lunas')
                    ->falseLabel('Menunggu'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (BookingTransaction $record): bool => ! $record->is_paid && ! $record->trashed())
                    ->requiresConfirmation()
                    ->modalHeading('Setujui pembayaran?')
                    ->modalDescription('Pastikan pembayaran sudah diterima. Status akan menjadi lunas dan notifikasi WhatsApp akan dikirim.')
                    ->action(function (BookingTransaction $record, BookingWhatsApp $whatsApp): void {
                        $updated = BookingTransaction::whereKey($record->getKey())
                            ->where('is_paid', false)
                            ->update(['is_paid' => true]);

                        if (! $updated) {
                            Notification::make()->title('Transaksi sudah diproses atau tidak tersedia')->warning()->send();

                            return;
                        }

                        $record->refresh();
                        $status = $whatsApp->send($record, $record->officeSpace?->name ?? '-');
                        $notice = Notification::make()->title('Pembayaran disetujui');

                        if ($status === 'accepted') {
                            $notice->body('Penyedia WhatsApp menerima permintaan pengiriman.')->success()->send();
                        } elseif ($status === 'not_configured') {
                            $notice->body('WhatsApp belum dikonfigurasi. Periksa pengaturan di .env.')->warning()->send();
                        } else {
                            $notice->body('Pengiriman WhatsApp belum terkonfirmasi. Periksa koneksi dan dasbor penyedia.')->warning()->send();
                        }
                    }),
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
