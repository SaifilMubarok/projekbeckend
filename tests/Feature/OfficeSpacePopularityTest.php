<?php

namespace Tests\Feature;

use App\Filament\Resources\OfficeSpaces\Pages\CreateOfficeSpace;
use App\Filament\Resources\OfficeSpaces\Pages\EditOfficeSpace;
use App\Models\City;
use App\Models\OfficeSpace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class OfficeSpacePopularityTest extends TestCase
{
    use RefreshDatabase;

    private function officeData(): array
    {
        return [
            'name' => 'Studio Solo',
            'city_id' => City::create(['name' => 'Solo', 'photo' => 'solo.jpg'])->id,
            'thumbnail' => 'studio.jpg',
            'address' => 'Jl. Slamet Riyadi',
            'about' => 'Ruang kerja untuk tim kecil',
            'price' => 1500000,
            'duration' => 30,
            'is_open' => 1,
            'is_full_booked' => 0,
        ];
    }

    public function test_all_office_endpoints_keep_popularity_independent_from_nullable_ratings(): void
    {
        $office = OfficeSpace::create($this->officeData())->refresh();
        $this->assertFalse($office->is_popular);
        $this->assertNull($office->rating);

        $endpoints = [
            '/api/offices' => 'data.0',
            '/api/offices?per_page=1' => 'data.0',
            '/api/office/studio-solo' => 'data',
            '/api/city/solo' => 'data.officeSpaces.0',
        ];
        foreach ([[false, null], [true, null], [false, 0], [true, 4.7], [false, 5]] as [$popular, $rating]) {
            $office->update(['is_popular' => $popular, 'rating' => $rating]);
            foreach ($endpoints as $url => $path) {
                $data = $this->getJson($url)->assertOk()->json($path);
                $this->assertSame($office->id, $data['id']);
                $this->assertSame($popular, $data['is_popular']);
                $this->assertArrayHasKey('rating', $data);
                $this->assertSame($rating, $data['rating']);
            }
        }
    }

    public function test_admin_can_create_edit_and_clear_a_rating_without_changing_popularity(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $data = $this->officeData();
        $image = file_get_contents(database_path('seeders/images/solo.jpg'));
        $data['thumbnail'] = UploadedFile::fake()->createWithContent('studio.jpg', $image);
        $data['photos'] = [['photo' => [UploadedFile::fake()->createWithContent('gallery.jpg', $image)]]];
        $data['benefits'] = [['name' => 'Wi-Fi']];

        Livewire::test(CreateOfficeSpace::class)
            ->assertFormSet(['is_popular' => false, 'rating' => null])
            ->fillForm([...$data, 'is_popular' => true, 'rating' => '4.7'])
            ->call('create')
            ->assertHasNoFormErrors();

        $office = OfficeSpace::sole();
        $this->assertTrue($office->is_popular);
        $this->assertSame('4.7', $office->rating);

        $form = Livewire::test(EditOfficeSpace::class, ['record' => $office->id]);
        $form->fillForm(['rating' => ''])->call('save')->assertHasNoFormErrors();
        $this->assertNull($office->refresh()->rating);
        $this->assertTrue($office->is_popular);

        $form->fillForm(['rating' => '0'])->call('save')->assertHasNoFormErrors();
        $form->fillForm(['is_popular' => false])->call('save')->assertHasNoFormErrors();
        $this->assertFalse($office->refresh()->is_popular);
        $this->assertSame('0.0', $office->rating);
    }

    public function test_filament_rejects_invalid_ratings_and_accepts_the_upper_bound(): void
    {
        Storage::fake('public')->put('studio.jpg', 'image');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $office = OfficeSpace::create($this->officeData());
        $form = Livewire::test(EditOfficeSpace::class, ['record' => $office->id]);

        foreach (['-0.1', '5.1', '4.75', 'abc'] as $value) {
            $form->fillForm(['rating' => $value])->call('save')->assertHasFormErrors(['rating']);
            $this->assertNull($office->refresh()->rating);
        }
        $form->fillForm(['rating' => '5'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('5.0', $office->refresh()->rating);
    }
}
