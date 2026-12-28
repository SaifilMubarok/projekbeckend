<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BookingTransaction;
use App\Models\OfficeSpace;
use App\Services\BookingWhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class BookingTransactionController extends Controller
{
    public function store(Request $request, BookingWhatsApp $whatsApp)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'regex:/^\+?[0-9]{9,15}$/'],
            'office_space_id' => ['required', 'integer'],
            'started_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ]);

        $office = OfficeSpace::find($data['office_space_id']);
        if (! $office || ! $office->is_open || $office->is_full_booked) {
            throw ValidationException::withMessages([
                'office_space_id' => 'Kantor tidak ditemukan atau tidak tersedia. Pilih ID yang tersedia dari GET /api/offices.',
            ]);
        }

        $phone = BookingWhatsApp::normalizePhone($data['phone_number']);
        if (strlen($phone) > 15) {
            throw ValidationException::withMessages(['phone_number' => 'Nomor WhatsApp maksimal 15 digit termasuk kode negara.']);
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

        $status = $whatsApp->send($booking, $office->name);

        return response()->json(['data' => $booking, 'whatsapp_status' => $status], 201);
    }

    public function booking_details(Request $request)
    {
        $data = $request->validate([
            'booking_trx_id' => ['required', 'string', 'max:30'],
            'phone_number' => ['required', 'regex:/^\+?[0-9]{9,15}$/'],
        ]);
        $phone = BookingWhatsApp::normalizePhone($data['phone_number']);
        $numbers = [$phone, '+'.$phone, $data['phone_number']];
        if (str_starts_with($phone, '62')) {
            $numbers[] = '0'.substr($phone, 2);
        }

        $booking = BookingTransaction::with('officeSpace')
            ->where('booking_trx_id', $data['booking_trx_id'])
            ->whereIn('phone_number', $numbers)
            ->firstOrFail();

        return response()->json(['data' => $booking]);
    }
}
