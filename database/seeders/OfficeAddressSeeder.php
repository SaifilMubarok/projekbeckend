<?php

namespace Database\Seeders;

use App\Models\OfficeSpace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OfficeAddressSeeder extends Seeder
{
    // Real building locations serve as map examples for fictional office listings.
    // Key by both the original address and the listing name to preserve edits in Filament.
    private const ADDRESSES = [
        'Jl. Asia Afrika, Bandung' => [
            'Bandung Creative Workspace' => 'Office & Beyond Cimanuk Building, Jl. Cimanuk No. 6, Citarum, Bandung Wetan, Kota Bandung, Jawa Barat 40115, Indonesia',
            'Bandung Innovation Hub' => 'Lima Building, Jl. Sunda No. 55-61, Kebon Pisang, Sumur Bandung, Kota Bandung, Jawa Barat 40112, Indonesia',
            'Bandung Executive Office' => 'Menara Asia Afrika, Jl. Asia Afrika No. 133-137, Kebon Pisang, Sumur Bandung, Kota Bandung, Jawa Barat 40112, Indonesia',
        ],
        'Jl. Jenderal Sudirman, Balikpapan' => [
            'Balikpapan Business Hub' => 'Grha Bintang, Jl. Jenderal Sudirman No. 423, Damai, Balikpapan Kota, Kota Balikpapan, Kalimantan Timur 76114, Indonesia',
            'Balikpapan Harbor Workspace' => 'ATWORK Coworking Space, Jl. Jenderal Sudirman No. 43, RT 07, Klandasan Ilir, Balikpapan Kota, Kota Balikpapan, Kalimantan Timur 76113, Indonesia',
            'Balikpapan Executive Suite' => 'PAM Tower, Jl. Jenderal Sudirman No. 47, Gunung Bahagia, Balikpapan Selatan, Kota Balikpapan, Kalimantan Timur 76114, Indonesia',
        ],
        'Jl. Teuku Umar, Denpasar' => [
            'Denpasar Tropical Workspace' => 'The Space Bali, Jl. Bypass Ngurah Rai No. 888 XX, Pemogan, Denpasar Selatan, Kota Denpasar, Bali 80221, Indonesia',
            'Denpasar Creative Studio' => 'Bali Loop, Jl. Nusa Indah No. 81, Sumerta Kelod, Denpasar Timur, Kota Denpasar, Bali 80239, Indonesia',
            'Denpasar Business Lounge' => 'Renon Landmark, Jl. Prof. Moh. Yamin No. 7, Sumerta Kelod, Denpasar Timur, Kota Denpasar, Bali 80226, Indonesia',
        ],
        'Jl. Jenderal Sudirman, Palembang' => [
            'Palembang Smart Office' => 'Technology Office Palembang, Ruko Taman Mandiri Blok B1 No. 17-18, Lantai 2, Jl. Kapten A. Rivai, Sungai Pangeran, Ilir Timur I, Kota Palembang, Sumatera Selatan 30127, Indonesia',
            'Palembang Musi Workspace' => 'SUA Coworking Space, Jl. MP Mangkunegara No. 432, Bukit Sangkal, Kalidoni, Kota Palembang, Sumatera Selatan 30114, Indonesia',
            'Palembang Business Center' => 'The HUB Sudirman, Jl. Jenderal Sudirman No. 3264-3265, 20 Ilir D. III, Ilir Timur I, Kota Palembang, Sumatera Selatan 30129, Indonesia',
        ],
        'Jl. Basuki Rahmat, Surabaya' => [
            'Surabaya Executive Office' => 'Ciputra World Office Surabaya, Jl. Mayjen Sungkono No. 87-89, Gunung Sari, Dukuh Pakis, Kota Surabaya, Jawa Timur 60224, Indonesia',
            'Surabaya Innovation Space' => 'Intiland Tower Surabaya, Jl. Panglima Sudirman No. 101-103, Embong Kaliasin, Genteng, Kota Surabaya, Jawa Timur 60271, Indonesia',
            'Surabaya Corporate Hub' => 'Pakuwon Tower, Jl. Embong Malang No. 21-31, Kedungdoro, Tegalsari, Kota Surabaya, Jawa Timur 60261, Indonesia',
        ],
        'Jl. Kaliurang, Yogyakarta' => [
            'Yogyakarta Creative Space' => 'Genius Idea Coworking Space, Jl. Magelang No. 32-34, Cokrodiningratan, Jetis, Kota Yogyakarta, Daerah Istimewa Yogyakarta 55233, Indonesia',
            'Yogyakarta Startup Hub' => 'Ideazone Private Office & Coworking Space, Jl. Magelang No. 188, Karangwaru, Tegalrejo, Kota Yogyakarta, Daerah Istimewa Yogyakarta 55242, Indonesia',
            'Yogyakarta Modern Office' => 'HQ Senopati, Jl. Panembahan Senopati No. 17, Ngupasan, Gondomanan, Kota Yogyakarta, Daerah Istimewa Yogyakarta 55122, Indonesia',
        ],
        'Jl. Engku Putri, Batam' => [
            'Batam Business Center' => 'Adhya Graha Permata, Komplek Permata Niaga Blok A No. 1, Jl. Jenderal Sudirman, Sukajadi, Batam Kota, Kota Batam, Kepulauan Riau 29462, Indonesia',
            'Batam Digital Workspace' => 'Hive Five Batam, Jl. Central Raya Blok B1 No. 6, Sukajadi, Batam Kota, Kota Batam, Kepulauan Riau 29444, Indonesia',
            'Batam Executive Office' => 'Aria Office Tower, Lantai 7 Unit 11, Jl. Harbour Bay, Sungai Jodoh, Batu Ampar, Kota Batam, Kepulauan Riau 29444, Indonesia',
        ],
        'Jl. Khatib Sulaiman, Padang' => [
            'Padang Creative Hub' => 'Kubik Coworking Space, Jl. Olo Ladang No. 12, Olo, Padang Barat, Kota Padang, Sumatera Barat 25116, Indonesia',
            'Padang Smart Workspace' => 'Telkom AI Center Padang, Jl. Batang Tarusan No. 3, Alai Parak Kopi, Padang Utara, Kota Padang, Sumatera Barat 25139, Indonesia',
            'Padang Business Suite' => 'Gedung Bank Nagari, Jl. Pemuda No. 21, Olo, Padang Barat, Kota Padang, Sumatera Barat 25117, Indonesia',
        ],
        'Jl. Soekarno Hatta, Malang' => [
            'Malang Startup Space' => 'EJSC Malang, Gedung Bakorwil III, Jl. Simpang Ijen No. 2, Oro-Oro Dowo, Klojen, Kota Malang, Jawa Timur 65119, Indonesia',
            'Malang Creative Office' => 'Malang Creative Center, Jl. Ahmad Yani No. 53, Blimbing, Kota Malang, Jawa Timur 65118, Indonesia',
            'Malang Innovation Hub' => 'Urban Office Malang, Jl. Blimbing Indah Megah Blok B7 No. 10A, Polowijen, Blimbing, Kota Malang, Jawa Timur 65126, Indonesia',
        ],
        'Jl. Pierre Tendean, Manado' => [
            'Manado Bay Workspace' => 'Kantor Pengelola Megamas, Kawasan Megamas Blok 2B2 No. 1, Jl. Piere Tendean Boulevard, Wenang Selatan, Wenang, Kota Manado, Sulawesi Utara 95111, Indonesia',
            'Manado Business Lounge' => 'Sarang Inovasi, Jl. Sam Ratulangi No. 458, Lantai 3, Ranotana, Sario, Kota Manado, Sulawesi Utara 95116, Indonesia',
            'Manado Executive Center' => 'Gedung MLC, Jl. Sam Ratulangi No. 81, Wenang Selatan, Wenang, Kota Manado, Sulawesi Utara 95111, Indonesia',
        ],
        'Jl. Dr. Rajiman, Laweyan, Solo' => [
            'Solo Laweyan Studio' => 'Solo Center Point, Jl. Slamet Riyadi No. 373, Sondakan, Laweyan, Kota Surakarta, Jawa Tengah 57147, Indonesia',
        ],
        'Jl. Adi Sucipto, Manahan, Solo' => [
            'Solo Manahan Workspace' => 'Kaspa Space, Jl. Adi Sucipto Blok I, Manahan, Banjarsari, Kota Surakarta, Jawa Tengah 57139, Indonesia',
        ],
        'Jl. Slamet Riyadi, Sriwedari, Solo' => [
            'Solo Sriwedari Executive Office' => 'El Samara Coworking Space, Jl. Wora Wari No. 3, Sriwedari, Laweyan, Kota Surakarta, Jawa Tengah 57141, Indonesia',
        ],
    ];

    public static function addressFor(string $name, string $original): string
    {
        return self::ADDRESSES[$original][$name] ?? $original;
    }

    public function run(): void
    {
        $updated = DB::transaction(function (): int {
            $count = 0;
            foreach (self::ADDRESSES as $original => $offices) {
                foreach ($offices as $name => $address) {
                    $count += OfficeSpace::query()
                        ->where('slug', Str::slug($name))
                        ->where('name', $name)
                        ->whereIn('address', [$original, $original.' (alamat demo)'])
                        ->toBase()
                        ->update(['address' => $address]);
                }
            }

            return $count;
        });

        $this->command?->info("Alamat {$updated} kantor contoh diperbarui.");
    }
}
