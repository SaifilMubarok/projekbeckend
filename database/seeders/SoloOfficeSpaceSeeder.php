<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\OfficeSpace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class SoloOfficeSpaceSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SoloCitySeeder::class);
        $city = City::where('slug', 'solo')->firstOrFail();

        // Fictional listings for the local catalog.
        $offices = [
            'laweyan' => [
                'name' => 'Solo Laweyan Studio',
                'address' => 'Jl. Dr. Rajiman, Laweyan, Solo',
                'price' => 1_250_000,
                'about' => 'Studio terang untuk pekerja lepas dan tim kreatif. Area santai di samping meja kerja bisa dipakai untuk membahas sketsa dan meninjau desain bersama.',
                'benefits' => ['Wi-Fi', 'AC', 'Meja kerja', 'Area santai', 'Kopi dan teh', 'Parkir motor'],
            ],
            'manahan' => [
                'name' => 'Solo Manahan Workspace',
                'address' => 'Jl. Adi Sucipto, Manahan, Solo',
                'price' => 1_600_000,
                'about' => 'Ruang kerja bersama untuk tim kecil dengan meja berjajar dan ruang rapat terpisah. Tim bisa berdiskusi tanpa mengganggu rekan yang sedang fokus.',
                'benefits' => ['Wi-Fi', 'AC', 'Ruang rapat', 'Papan tulis', 'Pantri', 'Parkir mobil'],
            ],
            'sriwedari' => [
                'name' => 'Solo Sriwedari Executive Office',
                'address' => 'Jl. Slamet Riyadi, Sriwedari, Solo',
                'price' => 1_950_000,
                'about' => 'Kantor privat dengan ruang tunggu tamu dan meja rapat besar. Cocok untuk konsultasi, presentasi proposal, dan pertemuan dengan klien.',
                'benefits' => ['Wi-Fi', 'AC', 'Ruang rapat privat', 'Proyektor', 'Ruang tunggu', 'Resepsionis'],
            ],
        ];

        foreach ($offices as $area => $details) {
            $photos = $this->storePhotos($area);

            // Keep admin edits and do not recreate deleted offices.
            if (OfficeSpace::withTrashed()->where('slug', Str::slug($details['name']))
                ->orWhere('thumbnail', $photos[0])->exists()) {
                continue;
            }

            DB::transaction(function () use ($city, $details, $photos) {
                $office = $city->officeSpaces()->create([
                    'name' => $details['name'],
                    'address' => OfficeAddressSeeder::addressFor($details['name'], $details['address']),
                    'about' => $details['about'],
                    'price' => $details['price'],
                    'duration' => 30,
                    'is_open' => true,
                    'is_full_booked' => false,
                    'thumbnail' => $photos[0],
                ]);

                foreach ($photos as $photo) {
                    $office->photos()->create(['photo' => $photo]);
                }

                foreach ($details['benefits'] as $benefit) {
                    $office->benefits()->create(['name' => $benefit]);
                }
            });
        }
    }

    private function storePhotos(string $area): array
    {
        $disk = Storage::disk('public');
        $photos = [];
        foreach (range(1, 3) as $number) {
            $path = "solo-offices/{$area}-{$number}.jpg";
            if (! $disk->exists($path) && ! $disk->put($path, File::get(__DIR__.'/images/'.$path))) {
                throw new RuntimeException("Gagal menyimpan foto {$path} di disk public.");
            }

            $photos[] = $path;
        }

        return $photos;
    }
}
