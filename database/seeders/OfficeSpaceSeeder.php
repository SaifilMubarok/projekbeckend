<?php

namespace Database\Seeders;

use App\Models\OfficeSpace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OfficeSpaceSeeder extends Seeder
{
    public function run(): void
    {
        // Illustrative demo data, not real rental listings.
        $cities = [
            ['Bandung', ['Bandung'], 'Asia Afrika', 1500000, ['Creative Workspace', 'Innovation Hub', 'Executive Office']],
            ['Balikpapan', ['Balikpapan'], 'Jenderal Sudirman', 2000000, ['Business Hub', 'Harbor Workspace', 'Executive Suite']],
            ['Denpasar', ['Denpasar', 'Bali'], 'Teuku Umar', 2500000, ['Tropical Workspace', 'Creative Studio', 'Business Lounge']],
            ['Palembang', ['Palembang'], 'Jenderal Sudirman', 1350000, ['Smart Office', 'Musi Workspace', 'Business Center']],
            ['Surabaya', ['Surabaya'], 'Basuki Rahmat', 3000000, ['Executive Office', 'Innovation Space', 'Corporate Hub']],
            ['Yogyakarta', ['Yogyakarta', 'Jogja', 'Jogjakarta'], 'Kaliurang', 1200000, ['Creative Space', 'Startup Hub', 'Modern Office']],
            ['Batam', ['Batam'], 'Engku Putri', 2100000, ['Business Center', 'Digital Workspace', 'Executive Office']],
            ['Padang', ['Padang'], 'Khatib Sulaiman', 1300000, ['Creative Hub', 'Smart Workspace', 'Business Suite']],
            ['Malang', ['Malang'], 'Soekarno Hatta', 1250000, ['Startup Space', 'Creative Office', 'Innovation Hub']],
            ['Manado', ['Manado'], 'Pierre Tendean', 1750000, ['Bay Workspace', 'Business Lounge', 'Executive Center']],
        ];
        $disk = Storage::disk('public');
        // Unsplash sample photographs for fictional demo listings.
        $sources = [
            '1497366754035-f200968a6e72',
            '1497366811353-6870744d04b2',
            '1524758631624-e2822e304c36',
            '1497366216548-37526070297c',
            '1521737711867-e3b97375f902',
            '1517502884422-41eaead166d4',
        ];
        foreach ($sources as $index => $source) {
            $target = 'demo-offices/office-' . ($index + 1) . '.jpg';
            if ($disk->exists($target)) {
                continue;
            }
            try {
                $response = \Illuminate\Support\Facades\Http::timeout(20)
                    ->get("https://images.unsplash.com/photo-{$source}?w=1000&h=650&fit=crop&fm=jpg&q=75");
                if ($response->successful() && @getimagesizefromstring($response->body()) !== false) {
                    $disk->put($target, $response->body());
                } else {
                    $this->command?->warn("Could not download demo photo {$index}.");
                }
            } catch (\Throwable $e) {
                $this->command?->warn("Demo photo download failed: {$index}.");
            }
        }
        $photos = array_values(array_filter($disk->files('demo-offices'), fn ($path) =>
            in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)
        ));
        $placeholder = 'demo-offices/placeholder.svg';
        if (!$photos) {
            $disk->put($placeholder, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 450"><rect width="800" height="450" fill="#e2e8f0"/><rect x="100" y="80" width="600" height="220" rx="12" fill="#94a3b8"/><path d="M300 80V300M500 80V300M100 190H700" stroke="#f8fafc" stroke-width="8"/><rect x="190" y="310" width="420" height="22" rx="5" fill="#334155"/><path d="M220 332V385M580 332V385" stroke="#334155" stroke-width="12"/><text x="400" y="425" text-anchor="middle" font-family="sans-serif" font-size="22" fill="#334155">OfficeSpace - Demo</text></svg>');
            $photos = [$placeholder];
        }
        $created = 0;
        $position = 0;
        foreach ($cities as [$label, $aliases, $street, $price, $names]) {
            $city = DB::table('cities')->whereNull('deleted_at')->whereIn(DB::raw('LOWER(name)'), array_map('strtolower', $aliases))->first();
            if (!$city) {
                $this->command?->warn("City not found: {$label}. Skipping.");
                continue;
            }
            foreach ($names as $i => $suffix) {
                $name = "{$label} {$suffix}";
                $slug = Str::slug($name);
                $slot = $position++;
                $existing = OfficeSpace::withTrashed()->where('slug', $slug)->orWhere('name', $name)->first();
                if ($existing) {
                    if (!$existing->trashed() && str_ends_with($existing->address ?? '', ' (alamat demo)')) {
                        $existing->update(['address' => substr($existing->address, 0, -strlen(' (alamat demo)'))]);
                    }
                    if (!$existing->trashed() && $existing->thumbnail === $placeholder && $photos[0] !== $placeholder) {
                        DB::transaction(function () use ($existing, $photos, $slot, $placeholder) {
                            $existing->update(['thumbnail' => $photos[$slot % count($photos)]]);
                            foreach (array_unique([$photos[$slot % count($photos)], $photos[($slot + 1) % count($photos)], $photos[($slot + 2) % count($photos)]]) as $photo) {
                                $existing->photos()->firstOrCreate(['photo' => $photo]);
                            }
                            $existing->photos()->where('photo', $placeholder)->delete();
                        });
                    }
                    continue;
                }
                DB::transaction(function () use ($city, $name, $label, $street, $price, $i, $photos, $slot, &$created) {
                    $thumbnail = $photos[$slot % count($photos)];
                    $office = OfficeSpace::create([
                        'name' => $name,
                        'city_id' => $city->id,
                        'thumbnail' => $thumbnail,
                        'address' => OfficeAddressSeeder::addressFor($name, "Jl. {$street}, {$label}"),
                        'price' => $price + $i * 350000,
                        'duration' => 30,
                        'is_open' => true,
                        'is_full_booked' => false,
                        'about' => [
                            'Ruang kerja fleksibel dengan suasana nyaman untuk freelancer dan tim kreatif.',
                            'Ruang kantor modern untuk startup dan kolaborasi tim, dengan fasilitas penunjang produktivitas.',
                            'Ruang kantor profesional untuk perusahaan yang membutuhkan privasi dan kenyamanan kerja.',
                        ][$i] . ' Data ilustrasi untuk demonstrasi aplikasi.',
                    ]);
                    foreach (array_unique([$thumbnail, $photos[($slot + 1) % count($photos)], $photos[($slot + 2) % count($photos)]]) as $photo) {
                        $office->photos()->create(['photo' => $photo]);
                    }
                    foreach (['High-Speed WiFi', 'Air Conditioner', 'Meeting Room', 'Parking Area', 'Free Coffee & Tea', 'Security'] as $benefit) {
                        $office->benefits()->create(['name' => $benefit]);
                    }
                    $created++;
                });
            }
        }
        $this->command?->info("Created {$created} demo office spaces. Existing records were preserved.");
    }
}
