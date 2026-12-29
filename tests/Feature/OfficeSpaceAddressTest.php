<?php

namespace Tests\Feature;

use App\Filament\Resources\OfficeSpaces\Pages\CreateOfficeSpace;
use App\Filament\Resources\OfficeSpaces\Pages\EditOfficeSpace;
use App\Models\City;
use App\Models\OfficeSpace;
use App\Models\User;
use Database\Seeders\SoloOfficeSpaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class OfficeSpaceAddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_filament_saves_and_reloads_the_full_address_on_create_and_edit(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $city = City::create(['name' => 'Solo', 'photo' => 'solo.jpg']);
        $address = 'Gedung Uji, Jl. Contoh No. 12, Laweyan, Surakarta, Jawa Tengah 57148';
        $image = file_get_contents(database_path('seeders/images/solo.jpg'));

        Livewire::test(CreateOfficeSpace::class)
            ->fillForm([
                'name' => 'Kantor Uji',
                'city_id' => $city->id,
                'address' => $address,
                'thumbnail' => UploadedFile::fake()->createWithContent('office.jpg', $image),
                'photos' => [],
                'benefits' => [],
                'about' => 'Ruang kerja',
                'price' => 1500000,
                'duration' => 30,
                'is_open' => 1,
                'is_full_booked' => 0,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $office = OfficeSpace::sole();
        $this->assertSame($address, $office->address);
        $updated = 'Unit A & B, Lantai 2, '.$address;
        Livewire::test(EditOfficeSpace::class, ['record' => $office->id])
            ->assertFormSet(['address' => $address])
            ->fillForm(['address' => $updated])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($updated, $office->refresh()->address);
        Livewire::test(EditOfficeSpace::class, ['record' => $office->id])
            ->assertFormSet(['address' => $updated]);
        $this->getJson('/api/office/'.$office->slug)->assertOk()->assertJsonPath('data.address', $updated);
    }

    public function test_filament_rejects_empty_and_oversized_addresses_without_overwriting_the_saved_value(): void
    {
        Storage::fake('public');
        $this->seed(SoloOfficeSpaceSeeder::class);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $office = OfficeSpace::firstOrFail();
        $address = $office->address;
        $form = Livewire::test(EditOfficeSpace::class, ['record' => $office->id]);

        foreach (['', str_repeat('a', 256)] as $invalid) {
            $form->fillForm(['address' => $invalid])->call('save')->assertHasFormErrors(['address']);
            $this->assertSame($address, $office->refresh()->address);
        }
    }

    public function test_catalog_detail_and_city_return_the_stored_address_of_each_office(): void
    {
        Storage::fake('public');
        $this->seed(SoloOfficeSpaceSeeder::class);
        $addresses = OfficeSpace::pluck('address', 'id')->sortKeys()->all();
        $endpoints = [
            '/api/offices' => 'data',
            '/api/offices?per_page=3' => 'data',
            '/api/city/solo' => 'data.officeSpaces',
        ];

        foreach ($endpoints as $url => $path) {
            $offices = $this->getJson($url)->assertOk()->json($path);
            $this->assertSame($addresses, collect($offices)->pluck('address', 'id')->sortKeys()->all());
        }

        foreach (OfficeSpace::all() as $office) {
            $this->getJson('/api/office/'.$office->slug)->assertOk()
                ->assertJsonPath('data.address', $office->address);
        }
    }
}
