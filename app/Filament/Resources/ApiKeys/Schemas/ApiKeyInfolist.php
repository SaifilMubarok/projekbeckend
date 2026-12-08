<?php

namespace App\Filament\Resources\ApiKeys\Schemas;

use App\Models\ApiKey;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ApiKeyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name'),
                TextEntry::make('key'),
                TextEntry::make('deleted_at')
                    ->dateTime()
                    ->visible(fn (ApiKey $record): bool => $record->trashed()),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
