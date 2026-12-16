<?php

namespace App\Filament\Resources\OfficeSpaces\Schemas;

use App\Models\OfficeSpace;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Schemas\Schema;

class OfficeSpaceInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name'),
                ImageEntry::make('thumbnail')->disk('public')->visibility('public'),
                ImageEntry::make('photos.photo')->label('Photos')->disk('public')->visibility('public'),
                TextEntry::make('address'),
                IconEntry::make('is_open')
                    ->boolean(),
                IconEntry::make('is_full_booked')
                    ->boolean(),
                TextEntry::make('price')
                    ->money(),
                TextEntry::make('duration')
                    ->numeric(),
                TextEntry::make('about')
                    ->columnSpanFull(),
                TextEntry::make('city.name')
                    ->label('City'),
                TextEntry::make('slug'),
                TextEntry::make('deleted_at')
                    ->dateTime()
                    ->visible(fn (OfficeSpace $record): bool => $record->trashed()),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
