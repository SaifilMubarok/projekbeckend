<?php

namespace Tests\Feature;

use App\Models\OfficeSpace;
use Database\Seeders\SoloOfficeSpaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SoloOfficeSpaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_solo_offices_have_public_galleries_and_can_be_viewed_in_the_api(): void
    {
        $disk = Storage::fake('public');
        $this->seed(SoloOfficeSpaceSeeder::class);

        $this->getJson('/api/city/solo')->assertOk()
            ->assertJsonPath('data.officeSpaces_count', 3)
            ->assertJsonCount(3, 'data.officeSpaces');

        $prices = [
            'solo-laweyan-studio' => 1_250_000,
            'solo-manahan-workspace' => 1_600_000,
            'solo-sriwedari-executive-office' => 1_950_000,
        ];
        foreach ($prices as $slug => $price) {
            $office = $this->getJson('/api/office/'.$slug)->assertOk()
                ->assertJsonPath('data.city.slug', 'solo')
                ->assertJsonPath('data.price', $price)
                ->assertJsonPath('data.duration', 30)
                ->assertJsonPath('data.is_open', true)
                ->assertJsonPath('data.is_full_booked', false)
                ->assertJsonCount(3, 'data.photos')
                ->assertJsonCount(6, 'data.benefits')
                ->json('data');

            $this->assertContains($office['thumbnail'], array_column($office['photos'], 'photo'));
            $this->assertSame($disk->url($office['thumbnail']), $office['thumbnail_url']);
            foreach ($office['photos'] as $photo) {
                $this->assertSame('image/jpeg', $disk->mimeType($photo['photo']));
                $this->assertSame($disk->url($photo['photo']), $photo['photo_url']);
            }
        }
    }

    public function test_reseeding_restores_missing_files_without_duplicating_or_resetting_offices(): void
    {
        $disk = Storage::fake('public');
        $this->seed(SoloOfficeSpaceSeeder::class);
        $studio = OfficeSpace::where('slug', 'solo-laweyan-studio')->firstOrFail();
        $studio->update(['price' => 900_000, 'is_full_booked' => true]);
        $disk->delete($studio->thumbnail);
        $deleted = OfficeSpace::where('slug', 'solo-manahan-workspace')->firstOrFail();
        $deleted->delete();

        $this->seed(SoloOfficeSpaceSeeder::class);

        $this->assertDatabaseCount('cities', 1);
        $this->assertDatabaseCount('office_spaces', 3);
        $this->assertDatabaseCount('office_space_photos', 9);
        $this->assertDatabaseCount('office_space_benefits', 18);
        $this->assertSoftDeleted($deleted);
        $this->assertSame(900_000, $studio->refresh()->price);
        $this->assertTrue((bool) $studio->is_full_booked);
        $disk->assertExists($studio->thumbnail);
    }
}
