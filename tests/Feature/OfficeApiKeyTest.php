<?php

namespace Tests\Feature;

use App\Filament\Resources\ApiKeys\Pages\CreateApiKey;
use App\Filament\Resources\ApiKeys\Pages\EditApiKey;
use App\Filament\Resources\ApiKeys\Pages\ListApiKeys;
use App\Filament\Resources\ApiKeys\Pages\ViewApiKey;
use App\Models\ApiKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class OfficeApiKeyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.office_api.require_key' => true]);
        Http::preventStrayRequests();
    }

    public function test_api_key_is_optional_for_existing_clients_by_default(): void
    {
        config(['services.office_api.require_key' => false]);
        $this->getJson('/api/offices')->assertOk();
        $this->getJson('/api/cities')->assertOk();
        $this->postJson('/api/check-booking')->assertUnprocessable();
    }

    public function test_catalog_and_booking_are_checked_before_binding_validation_or_notifications(): void
    {
        Http::fake();
        $paths = ['/api/cities', '/api/city/missing', '/api/cities/999', '/api/offices', '/api/office/missing', '/api/offices/999'];
        foreach ($paths as $path) {
            $this->getJson($path)->assertUnauthorized()->assertExactJson(['message' => 'API key tidak ada atau tidak valid.']);
        }
        $this->postJson('/api/booking-transaction')->assertUnauthorized();
        $this->postJson('/api/check-booking')->assertUnauthorized();
        $this->assertDatabaseCount('booking_transactions', 0);
        Http::assertNothingSent();
    }

    public function test_only_the_exact_active_key_in_the_header_is_valid(): void
    {
        $secret = Str::random(48);
        $record = ApiKey::create(['name' => 'Test client', 'key' => $secret]);
        $this->assertSame('sha256:'.hash('sha256', $secret), $record->key);
        $this->assertArrayNotHasKey('key', $record->toArray());

        $this->getJson('/api/cities?api_key='.$secret)->assertUnauthorized();
        $this->getJson('/api/cities', ['X-API-Key' => $record->key])->assertUnauthorized();
        $this->getJson('/api/cities', ['X-API-Key' => 'wrong'])->assertUnauthorized();
        $headers = ['X-API-Key' => $secret];
        DB::enableQueryLog();
        $this->getJson('/api/cities', $headers)->assertOk();
        $this->assertStringNotContainsString($secret, json_encode(DB::getQueryLog()));
        DB::disableQueryLog();
        $this->postJson('/api/booking-transaction', [], $headers)->assertUnprocessable();
        $this->postJson('/api/check-booking', [], $headers)->assertUnprocessable();

        $record->delete();
        $this->getJson('/api/cities', $headers)->assertUnauthorized();
        $record->restore();
        $this->getJson('/api/cities', $headers)->assertOk();
    }

    public function test_old_keys_work_until_rotated_and_do_not_appear_in_filament(): void
    {
        $old = 'OldTestKey-'.Str::random(32);
        DB::table('api_keys')->insert(['name' => 'Old client', 'key' => $old]);
        $record = ApiKey::sole();
        $this->getJson('/api/offices', ['X-API-Key' => $old])->assertOk();
        $this->getJson('/api/offices', ['X-API-Key' => strtolower($old)])->assertUnauthorized();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(ListApiKeys::class)->assertCanSeeTableRecords([$record])->assertDontSee($old);
        Livewire::test(ViewApiKey::class, ['record' => $record->id])->assertDontSee($old);
        $edit = Livewire::test(EditApiKey::class, ['record' => $record->id])
            ->assertDontSee($old)->assertSet('data.key', null);
        $edit->fillForm(['name' => 'New name'])->call('save')->assertHasNoFormErrors();
        $this->assertSame($old, $record->refresh()->key);

        $new = Str::random(48);
        $edit->fillForm(['key' => $new])->call('save')->assertHasNoFormErrors();
        $this->getJson('/api/offices', ['X-API-Key' => $old])->assertUnauthorized();
        $this->getJson('/api/offices', ['X-API-Key' => $new])->assertOk();
    }

    public function test_filament_prepares_a_random_key_and_rejects_duplicates(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $page = Livewire::test(CreateApiKey::class);
        $secret = $page->get('data.key');
        $this->assertSame(48, strlen($secret));
        $page->fillForm(['name' => 'Postman'])->call('create')->assertHasNoFormErrors();
        $this->assertTrue(ApiKey::matchesKey($secret));
        $this->assertNotSame($secret, ApiKey::sole()->key);

        Livewire::test(CreateApiKey::class)->fillForm(['name' => 'Copy', 'key' => $secret])
            ->call('create')->assertHasFormErrors(['key']);
        $this->assertDatabaseCount('api_keys', 1);
    }

    public function test_sanctum_and_admin_login_do_not_use_the_office_key(): void
    {
        $this->get('/admin/login')->assertOk();
        $secret = Str::random(48);
        ApiKey::create(['name' => 'Postman', 'key' => $secret]);
        $this->getJson('/api/user', ['X-API-Key' => $secret])->assertUnauthorized();

        $this->actingAs(User::factory()->create(), 'web');
        $this->getJson('/api/user')->assertOk();
        $this->getJson('/api/offices')->assertUnauthorized();
    }
}
