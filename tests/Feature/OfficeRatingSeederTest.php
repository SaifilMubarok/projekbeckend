<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\OfficeSpace;
use Database\Seeders\OfficeRatingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficeRatingSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_ratings_are_mixed_in_each_city_and_other_fields_are_preserved(): void
    {
        foreach (['Solo', 'Semarang'] as $city) {
            $this->createOffices($city, 3);
        }
        $deleted = $this->createOffices('Malang', 1)->officeSpaces()->sole();
        $deleted->delete();
        $before = OfficeSpace::all()->makeHidden('rating')->toArray();

        $this->seed(OfficeRatingSeeder::class);

        $this->assertSame($before, OfficeSpace::all()->makeHidden('rating')->toArray());
        $this->assertSoftDeleted($deleted);
        $this->assertSame('3.5', $deleted->refresh()->rating);
        foreach (['solo', 'semarang'] as $slug) {
            $offices = $this->getJson('/api/city/'.$slug)->assertOk()->json('data.officeSpaces');
            $this->assertMixedRatings(array_column($offices, 'rating'));
        }
    }

    public function test_small_cities_share_the_distribution_and_reruns_do_not_create_offices(): void
    {
        $this->seed(OfficeRatingSeeder::class);
        $this->assertDatabaseCount('office_spaces', 0);
        $this->createOffices('Solo', 1);
        $this->createOffices('Malang', 2);

        $this->seed(OfficeRatingSeeder::class);
        $this->seed(OfficeRatingSeeder::class);

        $offices = $this->getJson('/api/offices')->assertOk()->json('data');
        $this->assertMixedRatings(array_column($offices, 'rating'));
    }

    private function createOffices(string $name, int $count): City
    {
        $city = City::create(['name' => $name, 'photo' => 'city.jpg']);
        foreach (range(1, $count) as $i) {
            $city->officeSpaces()->create([
                'name' => "{$name} Studio {$i}",
                'thumbnail' => 'office.jpg',
                'address' => $name,
                'about' => 'Studio',
                'price' => 1500000,
                'duration' => 30,
                'is_open' => true,
                'is_full_booked' => false,
                'is_popular' => $i === 1,
                'rating' => 3.5,
            ]);
        }

        return $city;
    }

    private function assertMixedRatings(array $ratings): void
    {
        $this->assertCount(3, $ratings);
        $this->assertContains(null, $ratings);
        $scores = array_values(array_filter($ratings, fn ($value) => $value !== null));
        $this->assertCount(2, $scores);
        $this->assertGreaterThanOrEqual(1, min($scores));
        $this->assertLessThanOrEqual(2.9, min($scores));
        $this->assertGreaterThanOrEqual(4, max($scores));
        $this->assertLessThanOrEqual(5, max($scores));
    }
}
