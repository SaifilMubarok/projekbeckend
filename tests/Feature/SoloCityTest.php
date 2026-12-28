<?php

namespace Tests\Feature;

use App\Models\City;
use Database\Seeders\SoloCitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SoloCityTest extends TestCase
{
    use RefreshDatabase;

    public function test_solo_appears_once_with_a_public_photo_in_the_catalog_and_detail(): void
    {
        $disk = Storage::fake('public');
        $this->seed();
        $this->seed(SoloCitySeeder::class);

        $city = City::sole();
        $this->assertSame('Solo', $city->name);
        $disk->assertExists($city->photo);
        $this->assertSame('image/jpeg', $disk->mimeType($city->photo));
        $this->getJson('/api/cities')->assertOk()->assertJsonPath('data.0.slug', 'solo');
        $this->getJson('/api/city/solo')->assertOk()
            ->assertJsonPath('data.name', 'Solo')
            ->assertJsonPath('data.photo_url', $disk->url($city->photo))
            ->assertJsonPath('data.officeSpaces', []);
    }

    public function test_reseeding_preserves_custom_photos_and_existing_cities(): void
    {
        $disk = Storage::fake('public');
        $disk->put('custom.jpg', 'admin photo');
        $other = City::create(['name' => 'Malang', 'photo' => 'malang.jpg']);
        $solo = City::create(['name' => 'Solo', 'photo' => 'custom.jpg']);
        $solo->delete();

        $this->seed(SoloCitySeeder::class);

        $this->assertSame(2, City::count());
        $this->assertSame('custom.jpg', $solo->refresh()->photo);
        $this->assertSame('admin photo', $disk->get('custom.jpg'));
        $this->assertSame('malang.jpg', $other->refresh()->photo);
    }
}
