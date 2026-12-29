<?php

namespace App\Filament\Resources\OfficeSpaces\Schemas;

use App\Models\OfficeSpace;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class OfficeSpaceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state))),

                TextInput::make('slug')
                    ->required()
                    ->readOnly(),

                FileUpload::make('thumbnail')
                    ->disk('public')
                    ->visibility('public')
                    ->image()
                    ->required(),

                Textarea::make('about')
                    ->required()
                    ->rows(10)
                    ->cols(20)
                    ->columnSpanFull(),

                Repeater::make('photos')
                    ->relationship('photos')
                    ->schema([
                        FileUpload::make('photo')
                            ->disk('public')
                            ->visibility('public')
                            ->image()
                            ->required(),
                    ]),

                Repeater::make('benefits')
                    ->relationship('benefits')
                    ->schema([
                        TextInput::make('name')
                            ->required(),
                    ]),

                Select::make('city_id')
                    ->relationship('city', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),

                TextInput::make('address')
                    ->required()
                    ->maxLength(255)
                    ->helperText('Masukkan nama gedung, jalan dan nomor, kelurahan, kecamatan, kota, provinsi, dan kode pos. Cocokkan dengan lokasi di Google Maps.'),

                Toggle::make('is_popular')
                    ->label('Popular')
                    ->default(false),

                TextInput::make('rating')
                    ->label('Rating')
                    ->numeric()
                    ->nullable()
                    ->minValue(0)
                    ->maxValue(5)
                    ->step(0.1)
                    ->rule('decimal:0,1')
                    ->helperText('Isi 0 sampai 5, misalnya 4.7. Kosongkan jika belum ada rating.'),

                TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->prefix('IDR'),

                TextInput::make('duration')
                    ->required()
                    ->numeric()
                    ->prefix('Days'),

                Select::make('is_open')
                    ->options([
                        true => 'Open',
                        false => 'Not Open',
                    ])
                    ->required(),

                Select::make('is_full_booked')
                    ->options([
                        true => 'Not Available',
                        false => 'Available',
                    ])
                    ->required(),
                TextInput::make('slug')
                    ->required()
                    ->readOnly()
                    ->unique(OfficeSpace::class, 'slug', ignoreRecord: true),
            ]);
    }
}
