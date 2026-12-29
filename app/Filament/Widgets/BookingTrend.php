<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\ForAdmins;
use App\Models\BookingTransaction;
use Carbon\CarbonImmutable;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

class BookingTrend extends ChartWidget
{
    use ForAdmins;

    protected static ?int $sort = 2;

    protected static ?bool $isLazyLoaded = false;

    protected ?string $pollingInterval = '60s';

    protected ?string $heading = 'Tren booking';

    protected ?string $maxHeight = '200px';

    public ?string $filter = '6';

    protected function getFilters(): array
    {
        return ['6' => '6 bulan', '12' => '12 bulan'];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $months = $this->filter === '12' ? 12 : 6;
        $start = CarbonImmutable::now('Asia/Jakarta')->startOfMonth()->subMonths($months - 1);
        $query = BookingTransaction::query();
        $labels = [];

        // Compare UTC timestamps to WIB boundaries without DB-specific date functions.
        for ($i = 0; $i < $months; $i++) {
            $month = $start->addMonths($i);
            $labels[] = $month->locale('id')->isoFormat('MMM');
            $query->selectRaw(
                "COUNT(CASE WHEN created_at >= ? AND created_at < ? THEN 1 END) AS m{$i}",
                [$month->utc(), $month->addMonth()->utc()],
            );
        }

        $counts = $query->where('created_at', '>=', $start->utc())
            ->where('created_at', '<', $start->addMonths($months)->utc())
            ->toBase()->first();

        return [
            'labels' => $labels,
            'datasets' => [[
                'label' => 'Booking',
                'data' => array_map('intval', array_values((array) $counts)),
                'borderColor' => '#3b82f6',
                'backgroundColor' => 'rgba(59, 130, 246, 0.10)',
                'fill' => true,
                'cubicInterpolationMode' => 'monotone',
                'pointRadius' => 4,
                'pointHoverRadius' => 6,
                'pointBackgroundColor' => '#ffffff',
                'pointBorderWidth' => 2,
                'borderWidth' => 3,
            ]],
        ];
    }

    public function getDescription(): string
    {
        $count = array_sum($this->getCachedData()['datasets'][0]['data']);

        return $count ? number_format($count, 0, ',', '.').' booking dalam periode ini' : 'Belum ada booking dalam periode ini';
    }

    public function getChartAssistiveContent(): string
    {
        $data = $this->getCachedData();

        return implode(', ', array_map(
            fn ($month, $count) => "$month $count",
            $data['labels'], $data['datasets'][0]['data'],
        ));
    }

    protected function getOptions(): RawJs
    {
        // Chart.js renders axis labels on the canvas. Re-evaluate their contrast on theme changes.
        return RawJs::make(<<<'JS'
            (() => {
                const tickColor = () => document.documentElement.classList.contains('dark') ? '#a1a1aa' : '#52525b';

                return {
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { ticks: { maxRotation: 0, color: tickColor } },
                        y: { beginAtZero: true, suggestedMax: 4, ticks: { precision: 0, maxTicksLimit: 6, color: tickColor } },
                    },
                };
            })()
            JS);
    }
}
