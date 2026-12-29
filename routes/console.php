<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('firstoffice:admin', function () {
    $email = trim((string) $this->ask('Email akun admin yang sudah ada'));
    $user = User::where('email', $email)->first();
    if (! $user) {
        $this->error('Akun tidak ditemukan. Periksa email dan database yang aktif.');

        return 1;
    }

    if ($user->isAdmin()) {
        $this->info('Akun sudah memiliki akses admin.');

        return 0;
    }

    if (! $this->confirm("Beri akses admin kepada {$user->email} dan cabut token API lamanya?")) {
        $this->info('Tidak ada perubahan.');

        return 0;
    }

    DB::transaction(function () use ($user) {
        $user->tokens()->delete();
        $user->role = 'admin';
        $user->saveOrFail();
    });

    $this->info('Akses admin aktif. Gunakan email dan kata sandi yang sama.');
})->purpose('Tetapkan akun terpilih sebagai admin Filament dan API');
