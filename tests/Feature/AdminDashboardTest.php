<?php

namespace Tests\Feature;

use App\Filament\Resources\BookingTransactions\Pages\ListBookingTransactions;
use App\Filament\Support\BookingSummary;
use App\Filament\Widgets\BookingTrend;
use App\Filament\Widgets\LatestBookings;
use App\Filament\Widgets\OfficeOverview;
use App\Filament\Widgets\PaymentOverview;
use App\Models\BookingTransaction;
use App\Models\City;
use App\Models\OfficeSpace;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    public function test_widgets_are_only_visible_to_admins_and_support_an_empty_database(): void
    {
        $widgets = [OfficeOverview::class, BookingTrend::class, PaymentOverview::class, LatestBookings::class];
        foreach ($widgets as $widget) {
            $this->assertFalse($widget::canView());
        }

        $this->actingAs(User::factory()->create(['role' => 'customer']))->get('/admin')->assertForbidden();
        foreach ($widgets as $widget) {
            $this->assertFalse($widget::canView());
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/admin')
            ->assertOk()->assertSeeTextInOrder([
                'Total kantor', 'Total kota', 'Total booking', 'Belum lunas', 'Tren booking',
                'Belum ada booking dalam periode ini', 'Status pembayaran', 'Rp 0',
                'Booking terbaru', 'Lima booking terbaru akan muncul di sini.',
            ]);
        $this->assertEquals(0, BookingSummary::current()->paidPercentage());
    }

    public function test_totals_and_payment_links_match_active_records(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $office = $this->office();
        $this->office(['is_open' => false]);
        $this->office(['is_full_booked' => true]);
        $this->office()->delete();

        $paid = $this->booking($office, 1, true);
        $pending = $this->booking($office, 2, false);
        $this->booking($office, 3, true)->delete();

        $this->get('/admin')->assertOk()->assertSeeTextInOrder([
            'Total kantor', '3', '1 tersedia', 'Total kota', '4', '3 dengan kantor',
            'Total booking', '2', '1 sudah lunas', 'Belum lunas', '1', 'Cek pembayaran',
            '50,0%', 'Rp 100.001', 'Rp 100.002',
        ])->assertSee(BookingSummary::paymentUrl(false))->assertSee(BookingSummary::paymentUrl(true));

        foreach ([0 => $pending, 1 => $paid] as $value => $booking) {
            parse_str(parse_url(BookingSummary::paymentUrl((bool) $value), PHP_URL_QUERY), $params);
            Livewire::withQueryParams($params)->test(ListBookingTransactions::class)->loadTable()
                ->assertCountTableRecords(1)->assertCanSeeTableRecords([$booking]);
        }
        Http::assertNothingSent();
    }

    public function test_trend_counts_booking_creation_by_jakarta_month_and_fills_gaps(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->travelTo(CarbonImmutable::parse('2026-01-20 12:00:00', 'UTC'));
        $office = $this->office();

        foreach (['2025-07-31 16:59:59', '2025-07-31 17:00:00', '2025-12-31 16:59:59', '2025-12-31 17:00:00'] as $i => $utc) {
            $this->booking($office, $i, true, $utc);
        }
        $this->booking($office, 4, false)->delete();
        $chart = Livewire::test(BookingTrend::class)->assertSet('filter', '6');
        $chart->assertSee('Agt 1, Sep 0, Okt 0, Nov 0, Des 1, Jan 1');
        $chart->set('filter', '12')->assertSee('4 booking dalam periode ini');
        $chart->assertSee('Feb 0, Mar 0, Apr 0, Mei 0, Jun 0, Jul 1, Agt 1, Sep 0, Okt 0, Nov 0, Des 1, Jan 1');
    }

    public function test_latest_five_preserve_office_name_and_use_id_to_break_time_ties(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $office = $this->office();
        $bookings = collect(range(1, 6))->map(fn ($i) => $this->booking($office, $i, $i % 2 === 0, '2026-01-01 10:00:00'));
        $this->booking($office, 7, true, '2026-01-02 09:00:00')->delete();
        $this->booking($office, 8, true, '2025-12-01 08:00:00');
        $office->delete();

        Livewire::test(LatestBookings::class)
            ->assertCanSeeTableRecords($bookings->reverse()->take(5), inOrder: true)
            ->assertDontSee('FO1001')->assertDontSee('FO1007')->assertDontSee('FO1008')
            ->assertSee($office->name)->assertSee('Lunas')->assertSee('Menunggu')
            ->assertSee('Rp 100.006')->assertSee('17:00');
    }

    private function office(array $attributes = []): OfficeSpace
    {
        $city = City::create(['name' => 'Kota '.(City::count() + 1), 'photo' => 'city.jpg']);

        return OfficeSpace::create([
            'name' => 'Gedung '.$city->id, 'city_id' => $city->id, 'thumbnail' => 'office.jpg',
            'address' => 'Jl. Uji 12', 'about' => 'Kantor uji', 'is_open' => true,
            'is_full_booked' => false, 'duration' => 30, 'price' => 100000, ...$attributes,
        ]);
    }

    private function booking(OfficeSpace $office, int $id, bool $paid, ?string $created = null): BookingTransaction
    {
        $booking = new BookingTransaction([
            'booking_trx_id' => 'FO'.(1000 + $id), 'office_space_id' => $office->id,
            'name' => 'Pemesan '.$id, 'phone_number' => '0000000000',
            'is_paid' => $paid, 'total_amount' => 100000 + $id, 'duration' => 30,
            'started_at' => '2026-02-01', 'ended_at' => '2026-03-03',
        ]);
        $booking->created_at = $created ?? now();
        $booking->save();

        return $booking;
    }
}
