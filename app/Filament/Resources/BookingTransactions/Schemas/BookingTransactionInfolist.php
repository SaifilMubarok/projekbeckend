<?php

namespace App\Filament\Resources\BookingTransactions\Schemas;

use App\Models\BookingTransaction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class BookingTransactionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name'),
                TextEntry::make('phone_number'),
                TextEntry::make('booking_trx_id'),
                IconEntry::make('is_paid')
                    ->boolean(),
                TextEntry::make('started_at')
                    ->date(),
                TextEntry::make('ended_at')
                    ->date(),
                TextEntry::make('duration')
                    ->numeric(),
                TextEntry::make('total_amount')
                    ->numeric(),
                TextEntry::make('officeSpace.name')
                    ->label('Office space'),
                TextEntry::make('deleted_at')
                    ->dateTime()
                    ->visible(fn (BookingTransaction $record): bool => $record->trashed()),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
