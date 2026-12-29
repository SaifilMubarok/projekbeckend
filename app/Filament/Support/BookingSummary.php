<?php

namespace App\Filament\Support;

use App\Filament\Resources\BookingTransactions\BookingTransactionResource;
use App\Models\BookingTransaction;

final readonly class BookingSummary
{
    public function __construct(
        public int $paid,
        public int $pending,
        public int $paidAmount,
        public int $pendingAmount,
    ) {}

    public static function current(): self
    {
        // Share this aggregate between the cards and chart for this request only.
        return once(static function (): self {
            $groups = BookingTransaction::query()
                ->selectRaw('is_paid, COUNT(*) AS bookings, SUM(total_amount) AS amount')
                ->groupBy('is_paid')
                ->toBase()->get()->keyBy('is_paid');

            return new self(
                (int) ($groups[1]->bookings ?? 0),
                (int) ($groups[0]->bookings ?? 0),
                (int) ($groups[1]->amount ?? 0),
                (int) ($groups[0]->amount ?? 0),
            );
        });
    }

    public function total(): int
    {
        return $this->paid + $this->pending;
    }

    public function paidPercentage(): float
    {
        return $this->total() ? $this->paid * 100 / $this->total() : 0;
    }

    public static function paymentUrl(bool $paid): string
    {
        return BookingTransactionResource::getUrl('index', [
            'filters' => ['is_paid' => ['value' => (int) $paid]],
        ]);
    }
}
