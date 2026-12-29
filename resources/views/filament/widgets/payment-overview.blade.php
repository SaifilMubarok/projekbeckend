<x-filament-widgets::widget class="fo-payments" wire:poll.60s>
    <x-filament::section heading="Status pembayaran" description="Semua booking">
        <div class="fo-breakdown">
            <div aria-hidden="true"
                style="--paid: {{ $summary->paidPercentage() }}%;"
                @class(['fo-ring', 'fo-no-payments' => ! $summary->total()])>
                <div>
                    @if ($summary->total())
                        <strong>{{ number_format($summary->paidPercentage(), 1, ',', '.') }}%</strong>
                        <span>Lunas</span>
                    @else
                        <strong>0</strong>
                        <span>Booking</span>
                    @endif
                </div>
            </div>
            <div class="fo-legend">
                @foreach ([
                    ['Lunas', $summary->paid, $summary->paidAmount, true],
                    ['Menunggu', $summary->pending, $summary->pendingAmount, false],
                ] as [$label, $count, $amount, $paid])
                    <a href="{{ $summary->paymentUrl($paid) }}" @class(['fo-paid' => $paid, 'fo-unpaid' => ! $paid])>
                        <span>
                            {{ $label }} · {{ number_format($count, 0, ',', '.') }}
                            @if ($summary->total())
                                ({{ number_format($count * 100 / $summary->total(), 1, ',', '.') }}%)
                            @endif
                        </span>
                        <strong>Rp {{ number_format($amount, 0, ',', '.') }}</strong>
                    </a>
                @endforeach
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
