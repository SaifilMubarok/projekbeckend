<?php

namespace Tests\Feature;

use App\Filament\Resources\BookingTransactions\Pages\ListBookingTransactions;
use App\Models\BookingTransaction;
use App\Models\City;
use App\Models\OfficeSpace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class BookingWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    private OfficeSpace $office;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config([
            'services.whatsapp.provider' => 'fonnte',
            'services.fonnte.token' => 'test-only',
            'services.twilio.account_sid' => 'AC'.str_repeat('a', 32),
            'services.twilio.auth_token' => 'test-only',
            'services.twilio.whatsapp_from' => '+15005550006',
        ]);

        $this->office = OfficeSpace::create([
            'name' => 'Ruang Satu',
            'city_id' => City::create(['name' => 'Semarang', 'photo' => 'test.jpg'])->id,
            'address' => 'Jalan Satu',
            'about' => 'Ruang uji',
            'thumbnail' => 'test.jpg',
            'is_open' => true,
            'is_full_booked' => false,
            'duration' => 30,
            'price' => 3000000,
        ]);
    }

    private function payload(): array
    {
        return [
            'name' => 'Tamu Uji',
            'phone_number' => '081234567890',
            'office_space_id' => $this->office->id,
            'started_at' => today()->addDay()->toDateString(),
        ];
    }

    public function test_booking_and_approval_send_one_whatsapp_each_and_check_does_not_send(): void
    {
        Http::fake(['api.fonnte.com/send' => Http::response(['status' => true])]);

        $this->getJson('/api/offices')->assertOk()
            ->assertJsonPath('data.0.is_open', true)
            ->assertJsonPath('data.0.is_full_booked', false);
        $result = $this->postJson('/api/booking-transaction', $this->payload())
            ->assertCreated()->assertJsonPath('whatsapp_status', 'accepted')
            ->assertJsonPath('data.phone_number', '6281234567890')
            ->assertJsonPath('data.is_paid', false);
        $code = $result->json('data.booking_trx_id');

        Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'test-only')
            && $request['target'] === '6281234567890'
            && str_contains($request['message'], $code)
            && str_contains($request['message'], 'Menunggu pembayaran'));
        Http::assertSentCount(1);

        $booking = BookingTransaction::sole();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $first = Livewire::test(ListBookingTransactions::class)->loadTable();
        $second = Livewire::test(ListBookingTransactions::class)->loadTable();
        $second->mountTableAction('approve', $booking);
        $first->callTableAction('approve', $booking)->assertHasNoErrors();
        $second->callMountedTableAction();

        $this->assertTrue((bool) $booking->refresh()->is_paid);
        $first->assertTableActionHidden('approve', $booking);
        Http::assertSent(fn (Request $request) => $request['target'] === '6281234567890'
            && str_contains($request['message'], $code)
            && str_contains($request['message'], 'LUNAS'));

        $this->postJson('/api/check-booking', ['booking_trx_id' => $code, 'phone_number' => '+6281234567890'])
            ->assertOk()->assertJsonPath('data.booking_trx_id', $code);
        $this->postJson('/api/check-booking', ['booking_trx_id' => $code, 'phone_number' => '081234567891'])
            ->assertNotFound();
        Http::assertSentCount(2);
    }

    public function test_twilio_uses_whatsapp_addresses_for_both_messages_without_sms_or_fonnte(): void
    {
        config(['services.whatsapp.provider' => 'twilio']);
        $url = 'https://api.twilio.com/2010-04-01/Accounts/'.config('services.twilio.account_sid').'/Messages.json';
        Http::fake([$url => Http::response(['sid' => 'SMtest', 'status' => 'queued'], 201)]);

        $this->postJson('/api/booking-transaction', $this->payload())
            ->assertCreated()->assertJsonPath('whatsapp_status', 'accepted');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(ListBookingTransactions::class)->loadTable()
            ->callTableAction('approve', BookingTransaction::sole())->assertHasNoErrors();

        Http::assertSentCount(2);
        foreach (['Menunggu pembayaran', 'LUNAS'] as $status) {
            Http::assertSent(fn (Request $request) => $request->url() === $url
                && $request['From'] === 'whatsapp:+15005550006'
                && $request['To'] === 'whatsapp:+6281234567890'
                && str_contains($request['Body'], $status));
        }
    }

    public function test_unavailable_or_missing_office_does_not_create_booking_or_notify(): void
    {
        Http::fake();
        foreach ([['is_open' => false], ['is_open' => true, 'is_full_booked' => true]] as $state) {
            $this->office->update($state);
            $this->postJson('/api/booking-transaction', $this->payload())
                ->assertUnprocessable()->assertJsonValidationErrors('office_space_id');
        }
        $this->office->delete();
        $this->postJson('/api/booking-transaction', $this->payload())
            ->assertUnprocessable()->assertJsonValidationErrors('office_space_id');
        $this->assertDatabaseCount('booking_transactions', 0);
        Http::assertNothingSent();
    }

    public function test_unconfigured_twilio_does_not_fall_back_to_fonnte(): void
    {
        config(['services.whatsapp.provider' => 'twilio', 'services.twilio.auth_token' => null]);
        Http::fake();
        $this->postJson('/api/booking-transaction', $this->payload())
            ->assertCreated()->assertJsonPath('whatsapp_status', 'not_configured');
        Http::assertNothingSent();
    }

    public function test_rejected_twilio_request_is_not_retried_through_fonnte(): void
    {
        config(['services.whatsapp.provider' => 'twilio']);
        Http::fake(['api.twilio.com/*' => Http::response(['status' => 'failed', 'sid' => 'SMtest'], 201)]);
        $this->postJson('/api/booking-transaction', $this->payload())
            ->assertCreated()->assertJsonPath('whatsapp_status', 'failed');
        Http::assertSentCount(1);
    }

    public function test_invalid_phone_or_past_date_does_not_create_a_booking(): void
    {
        Http::fake();
        $this->postJson('/api/booking-transaction', [
            ...$this->payload(),
            'phone_number' => '081234567890123',
            'started_at' => today()->subDay()->toDateString(),
        ])->assertUnprocessable()->assertJsonValidationErrors('started_at');
        $this->postJson('/api/booking-transaction', [
            ...$this->payload(),
            'phone_number' => '081234567890123',
        ])->assertUnprocessable()->assertJsonValidationErrors('phone_number');
        $this->assertDatabaseCount('booking_transactions', 0);
        Http::assertNothingSent();
    }

    public function test_gateway_failure_does_not_cancel_booking_or_payment(): void
    {
        Http::fake(['api.fonnte.com/send' => Http::failedConnection()]);
        $this->postJson('/api/booking-transaction', $this->payload())
            ->assertCreated()->assertJsonPath('whatsapp_status', 'failed');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(ListBookingTransactions::class)->loadTable()
            ->callTableAction('approve', BookingTransaction::sole())->assertHasNoErrors();
        $this->assertTrue((bool) BookingTransaction::sole()->is_paid);
    }
}
