<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\OfficeSpace;
use Database\Seeders\OfficeAddressSeeder;
use Database\Seeders\OfficeSpaceSeeder;
use Database\Seeders\SoloOfficeSpaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OfficeAddressSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_sample_offices_are_created_with_distinct_building_addresses(): void
    {
        Storage::fake('public');
        Http::fake(['images.unsplash.com/*' => Http::response(file_get_contents(database_path('seeders/images/solo.jpg')))]);
        $cities = ['Bandung', 'Balikpapan', 'Denpasar', 'Palembang', 'Surabaya', 'Yogyakarta', 'Batam', 'Padang', 'Malang', 'Manado'];
        foreach ($cities as $name) {
            City::create(['name' => $name, 'photo' => 'city.jpg']);
        }

        $this->seed(OfficeSpaceSeeder::class);
        $this->seed(SoloOfficeSpaceSeeder::class);

        $addresses = OfficeSpace::pluck('address');
        $this->assertCount(33, $addresses);
        $this->assertCount(33, $addresses->unique());
        foreach ($addresses as $address) {
            $this->assertMatchesRegularExpression('/^.+, .*Jl\. .+\d{5}, Indonesia$/', $address);
            $this->assertLessThanOrEqual(255, mb_strlen($address));
        }
    }

    public function test_only_original_sample_addresses_are_replaced_and_reruns_are_safe(): void
    {
        Storage::fake('public');
        $this->seed(SoloOfficeSpaceSeeder::class);
        $studio = OfficeSpace::where('slug', 'solo-laweyan-studio')->firstOrFail();
        $expected = $studio->address;
        $studio->update(['address' => 'Jl. Dr. Rajiman, Laweyan, Solo', 'is_popular' => true, 'rating' => 4.6]);
        $workspace = OfficeSpace::where('slug', 'solo-manahan-workspace')->firstOrFail();
        $workspace->update(['address' => 'Alamat pilihan admin']);
        $deleted = OfficeSpace::where('slug', 'solo-sriwedari-executive-office')->firstOrFail();
        $deleted->update(['address' => 'Jl. Slamet Riyadi, Sriwedari, Solo']);
        $deleted->delete();
        $before = OfficeSpace::withTrashed()->get()->makeHidden('address')->toArray();

        $this->seed(OfficeAddressSeeder::class);
        $this->seed(OfficeAddressSeeder::class);

        $this->assertSame($expected, $studio->refresh()->address);
        $this->assertSame('Alamat pilihan admin', $workspace->refresh()->address);
        $this->assertSame('Jl. Slamet Riyadi, Sriwedari, Solo', $deleted->refresh()->address);
        $this->assertSame($before, OfficeSpace::withTrashed()->get()->makeHidden('address')->toArray());
    }
}
