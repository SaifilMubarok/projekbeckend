<?php

namespace App\Services;

use App\Models\BookingTransaction;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BookingWhatsApp
{
    public static function normalizePhone(string $number): string
    {
        $number = ltrim(trim($number), '+');

        return str_starts_with($number, '0') ? '62'.substr($number, 1) : $number;
    }

    public function send(BookingTransaction $booking, string $officeName): string
    {
        $phone = self::normalizePhone($booking->phone_number);
        if (! preg_match('/^[1-9][0-9]{8,14}$/D', $phone)) {
            return 'failed';
        }

        $message = $this->message($booking, $officeName);
        $provider = config('services.whatsapp.provider');

        // Never retry via another channel. The first request may already be queued.
        try {
            $status = match ($provider) {
                'fonnte' => $this->sendFonnte($phone, $message),
                'twilio' => $this->sendTwilio($phone, $message),
                default => 'not_configured',
            };
        } catch (HttpClientException|TransferException) {
            $status = 'failed';
        }

        if ($status === 'failed') {
            Log::warning('Booking WhatsApp request failed', [
                'booking_id' => $booking->id,
                'provider' => $provider,
                'is_paid' => (bool) $booking->is_paid,
            ]);
        }

        return $status;
    }

    private function message(BookingTransaction $booking, string $officeName): string
    {
        $intro = $booking->is_paid
            ? 'pembayaran booking OfficeSpace telah dikonfirmasi.'
            : 'booking OfficeSpace berhasil dibuat.';
        $status = $booking->is_paid ? 'LUNAS' : 'Menunggu pembayaran';

        return "Halo {$booking->name}, {$intro}\n"
            ."Kode booking: {$booking->booking_trx_id}\n"
            ."Kantor: {$officeName}\n"
            ."Mulai: {$booking->started_at}\n"
            ."Durasi: {$booking->duration} hari\n"
            .'Total: Rp'.number_format($booking->total_amount, 0, ',', '.')."\n"
            ."Status: {$status}";
    }

    private function sendFonnte(string $phone, string $message): string
    {
        $token = config('services.fonnte.token');
        if (blank($token)) {
            return 'not_configured';
        }

        $response = Http::withHeaders(['Authorization' => $token])
            ->asForm()->withoutRedirecting()->connectTimeout(3)->timeout(8)
            ->post('https://api.fonnte.com/send', [
                'target' => $phone,
                'message' => $message,
            ]);

        return $response->successful() && $response->json('status') === true
            ? 'accepted' : 'failed';
    }

    private function sendTwilio(string $phone, string $message): string
    {
        $sid = config('services.twilio.account_sid');
        $token = config('services.twilio.auth_token');
        $from = config('services.twilio.whatsapp_from');

        if (! preg_match('/^AC[0-9a-fA-F]{32}$/D', (string) $sid)
            || blank($token) || ! preg_match('/^\+[1-9]\d{7,14}$/D', (string) $from)) {
            return 'not_configured';
        }

        $response = Http::withBasicAuth($sid, $token)
            ->asForm()->withoutRedirecting()->connectTimeout(3)->timeout(8)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                'From' => 'whatsapp:'.$from,
                'To' => 'whatsapp:+'.$phone,
                'Body' => $message,
            ]);

        return $response->successful() && filled($response->json('sid'))
            && in_array($response->json('status'), ['accepted', 'queued', 'sending', 'sent', 'delivered', 'read'], true)
            ? 'accepted' : 'failed';
    }
}
