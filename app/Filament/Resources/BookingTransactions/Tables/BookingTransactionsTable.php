<?php

namespace App\Filament\Resources\BookingTransactions\Tables;

use App\Models\BookingTransaction;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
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
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (BookingTransaction $record): bool => !$record->is_paid && !$record->trashed())
                    ->requiresConfirmation()
                    ->modalHeading('Setujui pembayaran?')
                    ->modalDescription('Pastikan pembayaran sudah diterima. Status akan menjadi lunas dan notifikasi WhatsApp akan dikirim.')
                    ->action(function (BookingTransaction $record): void {
                        $updated = BookingTransaction::whereKey($record->getKey())
                            ->where('is_paid', false)
                            ->update(['is_paid' => true]);

                        if (!$updated) {
                            Notification::make()->title('Transaksi sudah diproses atau tidak tersedia')->warning()->send();
                            return;
                        }

                        $record->refresh();
                        $accepted = false;
                        $token = config('services.fonnte.token');
                        if ($token) {
                            try {
                                $phone = ltrim($record->phone_number, '+');
                                if (str_starts_with($phone, '0')) {
                                    $phone = '62'.substr($phone, 1);
                                }
                                $message = "Halo {$record->name}, pembayaran booking OfficeSpace telah dikonfirmasi.\n"
                                    ."Kode booking: {$record->booking_trx_id}\n"
                                    ."Kantor: ".($record->officeSpace?->name ?? '-')."\n"
                                    ."Total: Rp".number_format($record->total_amount, 0, ',', '.')."\n"
                                    ."Status: LUNAS\nTerima kasih telah menggunakan OfficeSpace.";
                                $response = Http::withHeaders(['Authorization' => $token])
                                    ->asForm()->connectTimeout(3)->timeout(8)
                                    ->post('https://api.fonnte.com/send', [
                                        'target' => $phone,
                                        'message' => $message,
                                    ]);
                                $accepted = $response->successful() && $response->json('status') === true;
                            } catch (\Throwable $exception) {
                                $accepted = false;
                            }
                        }
                        if ($accepted) {
                            Notification::make()->title('Pembayaran disetujui')->body('Permintaan WhatsApp diterima Fonnte.')->success()->send();
                        } else {
                            Log::warning('Approval WhatsApp not accepted', ['booking_id' => $record->id]);
                            Notification::make()->title('Pembayaran disetujui')->body('WhatsApp belum terkirim. Periksa token dan koneksi Fonnte.')->warning()->send();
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