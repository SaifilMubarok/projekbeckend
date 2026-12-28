<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SoloCitySeeder extends Seeder
{
    public function run(): void
    {
        $city = City::withTrashed()->firstOrNew(['slug' => 'solo'], ['name' => 'Solo']);
        $disk = Storage::disk('public');

        // Keep the photo selected by the admin if it is still available.
        if (! $city->photo || ! $disk->exists($city->photo)) {
            // Pura Mangkunegaran by SakaReksapustaka (CC0 1.0).
            // https://commons.wikimedia.org/wiki/File:Pura_Mangkunegaran_Surakarta.jpg
            $path = 'cities/solo.jpg';
            if (! $disk->exists($path) && ! $disk->put($path, File::get(__DIR__.'/images/solo.jpg'))) {
                throw new RuntimeException('Gagal menyimpan foto Solo di disk public.');
            }

            $city->photo = $path;
        }

        if ($city->trashed()) {
            $city->restore();
        } else {
            $city->save();
        }
    }
}
