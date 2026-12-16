<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BookingTransaction;
use App\Models\OfficeSpace;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class BookingTransactionController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'regex:/^\+?[0-9]{9,15}$/'],
            'office_space_id' => ['required', 'integer'],
            'started_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $office = OfficeSpace::findOrFail($data['office_space_id']);
        if (!$office->is_open || $office->is_full_booked) {
            throw ValidationException::withMessages(['office_space_id' => 'Ruang kantor tidak tersedia.']);
        }

        $phone = ltrim($data['phone_number'], '+');
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }

        // Price and duration are taken from the selected office package.
        $booking = BookingTransaction::create([
            'name' => $data['name'],
            'phone_number' => $phone,
            'office_space_id' => $office->id,
            'booking_trx_id' => BookingTransaction::generateUniqueTrxId(),
            'is_paid' => false,
            'started_at' => $data['started_at'],
            'duration' => $office->duration,
            'ended_at' => Carbon::parse($data['started_at'])->addDays((int) $office->duration)->toDateString(),
            'total_amount' => $office->price,
        ]);

        $status = 'not_configured';
        if ($token = config('services.fonnte.token')) {
            try {
                $message = "Halo {$booking->name}, booking OfficeSpace berhasil dibuat.\n"
                    ."Kode: {$booking->booking_trx_id}\n"
                    ."Kantor: {$office->name}\n"
                    ."Mulai: {$booking->started_at}\n"
                    ."Durasi: {$booking->duration} hari\n"
                    ."Total: Rp".number_format($booking->total_amount, 0, ',', '.')."\n"
                    ."Status: Menunggu pembayaran.";
                $response = Http::withHeaders(['Authorization' => $token])
                    ->asForm()->connectTimeout(3)->timeout(8)
                    ->post('https://api.fonnte.com/send', [
                        'target' => $phone,
                        'message' => $message,
                    ]);
                $status = $response->successful() && $response->json('status') === true
                    ? 'accepted' : 'failed';
            } catch (\Throwable $exception) {
                $status = 'failed';
            }
            if ($status === 'failed') {
                Log::warning('Booking WhatsApp notification failed', ['booking_id' => $booking->id]);
            }
        }

        return response()->json(['data' => $booking, 'whatsapp_status' => $status], 201);
    }

    public function booking_details(Request $request)
    {
        $data = $request->validate([
            'booking_trx_id' => ['required', 'string', 'max:30'],
            'phone_number' => ['required', 'regex:/^\+?[0-9]{9,15}$/'],
        ]);
        $phone = ltrim($data['phone_number'], '+');
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        }
        $booking = BookingTransaction::with('officeSpace')
            ->where('booking_trx_id', $data['booking_trx_id'])
            ->whereIn('phone_number', array_unique([$phone, $data['phone_number'], str_starts_with($phone, '62') ? '0'.substr($phone, 2) : $phone]))
            ->firstOrFail();

        return response()->json(['data' => $booking]);
    }
}
