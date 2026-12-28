<?php

namespace App\Filament\Resources\ApiKeys\Schemas;

use App\Models\ApiKey;
use Closure;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ApiKeyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('key')
                    ->label('API key')
                    ->default(fn (string $operation) => $operation === 'create' ? Str::random(48) : null)
                    ->password()
                    ->autocomplete('new-password')
                    ->revealable()
                    ->copyable()
                    ->helperText(fn (string $operation) => $operation === 'create'
                        ? 'Salin kunci sebelum menyimpan. Kunci tidak dapat ditampilkan kembali.'
                        : 'Kosongkan agar kunci lama tetap aktif. Isi untuk menggantinya dan salin sebelum menyimpan.')
                    ->required(fn (string $operation) => $operation === 'create')
                    ->dehydrated(fn (?string $state) => filled($state))
                    ->regex('/^[a-zA-Z0-9_-]{32,128}$/D')
                    ->validationMessages(['regex' => 'Gunakan 32–128 huruf, angka, tanda hubung, atau garis bawah.'])
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail) {
                        if (is_string($value) && ApiKey::matchesKey($value, includeTrashed: true)) {
                            $fail('Kunci pernah digunakan. Pilih kunci baru.');
                        }
                    }),
            ]);
    }
}
