<?php

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Models\BookingTransaction;
use App\Models\City;
use App\Models\OfficeSpace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CatalogCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public')->put('office.jpg', file_get_contents(database_path('seeders/images/solo.jpg')));
        Http::preventStrayRequests();
    }

    private function office(int $cityId): array
    {
        return [
            'name' => 'Studio Solo',
            'city_id' => $cityId,
            'thumbnail' => 'office.jpg',
            'address' => 'Jl. Slamet Riyadi, Surakarta',
            'price' => 1250000,
            'duration' => 30,
            'is_open' => true,
            'is_full_booked' => false,
            'about' => 'Studio untuk pengujian',
        ];
    }

    public function test_api_key_alone_and_customer_token_cannot_write_even_with_unknown_ids(): void
    {
        $key = Str::random(40);
        ApiKey::create(['name' => 'Client', 'key' => $key]);
        config(['services.office_api.require_key' => true]);
        $this->withHeader('X-API-Key', $key);

        foreach ([401, 403] as $status) {
            if ($status === 403) {
                Sanctum::actingAs(User::factory()->create());
            }
            foreach (['cities', 'offices'] as $path) {
                $this->getJson("/api/$path")->assertOk();
                $this->postJson("/api/$path")->assertStatus($status);
                $this->putJson("/api/$path/99")->assertStatus($status);
                $this->patchJson("/api/$path/99")->assertStatus($status);
                $this->deleteJson("/api/$path/99")->assertStatus($status);
            }
        }

        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->withHeader('X-API-Key', 'invalid')->postJson('/api/offices')->assertUnauthorized();
        $this->withHeader('X-API-Key', $key)->postJson('/api/offices')->assertUnprocessable();
    }

    public function test_admin_can_manage_catalog_and_both_slugs_and_ids_stay_in_sync(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $file = UploadedFile::fake()->createWithContent('solo.jpg', Storage::disk('public')->get('office.jpg'));
        $city = $this->postJson('/api/cities', ['name' => 'Solo', 'photo' => $file])
            ->assertCreated()->assertJsonPath('data.slug', 'solo')->json('data');
        Storage::disk('public')->assertExists($city['photo']);
        $cityUrl = '/api/cities/'.$city['id'];
        $this->putJson($cityUrl, ['name' => 'Surakarta', 'photo' => $city['photo']])
            ->assertOk()->assertJsonPath('data.slug', 'surakarta');

        $data = $this->office($city['id']);
        $office = $this->postJson('/api/offices', $data)
            ->assertCreated()->assertJsonPath('data.city.name', 'Surakarta')
            ->assertJsonPath('data.is_popular', false)->assertJsonPath('data.rating', null)->json('data');
        $url = '/api/offices/'.$office['id'];
        $this->patchJson($url, ['rating' => 4.7, 'is_popular' => true])
            ->assertOk()->assertJsonPath('data.rating', 4.7)->assertJsonPath('data.is_popular', true);
        $this->assertDatabaseHas('office_spaces', ['id' => $office['id'], 'rating' => 4.7, 'is_popular' => 1]);
        $this->putJson($url, [...$data, 'name' => 'Studio Baru', 'rating' => null])
            ->assertOk()->assertJsonPath('data.rating', null)->assertJsonPath('data.is_popular', true);
        $this->getJson('/api/office/studio-solo')->assertNotFound();
        $this->getJson('/api/office/studio-baru')->assertOk()->assertJsonPath('data.address', $data['address']);
        $this->getJson('/api/city/surakarta')->assertOk()->assertJsonPath('data.officeSpaces.0.id', $office['id']);
        $this->getJson($cityUrl)->assertOk()->assertJsonPath('data.officeSpaces_count', 1);
        $this->deleteJson($cityUrl)->assertUnprocessable();
        $this->deleteJson($url)->assertOk();
        $this->getJson($url)->assertNotFound();
        $this->getJson('/api/office/studio-baru')->assertNotFound();
        $this->deleteJson($cityUrl)->assertOk();
        $this->getJson($cityUrl)->assertNotFound();
        $this->postJson('/api/offices', $data)->assertUnprocessable()->assertJsonValidationErrors('city_id');
        $this->assertSoftDeleted('cities', ['id' => $city['id']]);
        $this->assertSoftDeleted('office_spaces', ['id' => $office['id']]);
        Storage::disk('public')->assertExists(['office.jpg', $city['photo']]);
    }

    public function test_tc14_and_transaction_history_including_archived_bookings(): void
    {
        $city = City::create(['name' => 'Solo', 'photo' => 'office.jpg']);
        $office = new OfficeSpace($this->office($city->id));
        $office->id = 31;
        $office->save();
        foreach (['/api/offices/31', '/api/office/studio-solo'] as $url) {
            $this->getJson($url)->assertOk()->assertJsonPath('data.id', 31)->assertJsonPath('data.name', 'Studio Solo')
                ->assertJsonStructure(['data' => ['city', 'benefits', 'photos', 'rating', 'is_popular', 'address']]);
        }
        $this->getJson('/api/offices/32')->assertNotFound();
        $this->getJson('/api/offices/31xyz')->assertNotFound();
        $this->getJson('/api/booking-transaction')->assertMethodNotAllowed();

        $booking = BookingTransaction::create([
            'name' => 'Uji', 'phone_number' => '08000000000', 'booking_trx_id' => 'DEMO',
            'office_space_id' => 31, 'duration' => 30, 'is_paid' => true, 'total_amount' => 1249877,
            'started_at' => '2026-01-01', 'ended_at' => '2026-01-31',
        ]);
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->deleteJson('/api/offices/31')->assertUnprocessable();
        $booking->delete();
        $this->deleteJson('/api/offices/31')->assertUnprocessable();
        $this->assertDatabaseHas('booking_transactions', ['id' => $booking->id, 'is_paid' => 1, 'total_amount' => 1249877]);
        $this->assertNotSoftDeleted($office);
    }

    public function test_invalid_payloads_fail_without_partial_updates(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $city = City::create(['name' => 'Solo', 'photo' => 'office.jpg']);
        $this->postJson('/api/cities', ['name' => 'Solo!', 'photo' => 'office.jpg'])->assertUnprocessable();
        $this->patchJson('/api/cities/'.$city->id, ['name' => '!!!', 'photo' => '../private.jpg'])->assertUnprocessable();
        $this->assertSame('Solo', $city->refresh()->name);
        $this->postJson('/api/offices', [
            'name' => '', 'price' => -1, 'duration' => 0, 'city_id' => 567, 'thumbnail' => 'missing.jpg',
            'rating' => 5.1, 'is_popular' => 'unknown', 'address' => str_repeat('x', 256),
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'price', 'duration', 'city_id', 'thumbnail', 'rating', 'is_popular', 'address']);
        $office = OfficeSpace::create($this->office($city->id));
        $this->patchJson("/api/offices/$office->id", ['slug' => 'unexpected'])->assertUnprocessable();
        $this->patchJson("/api/offices/$office->id", ['rating' => 3.14])->assertUnprocessable();
        $this->assertNull($office->refresh()->rating);
    }
}
