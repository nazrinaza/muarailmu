<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Support\Ringgit;
use App\Models\Order;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;

class SalesChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Jualan kitab';

    protected ?string $description = 'Pesanan dibayar, termasuk kos pos';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    public ?string $filter = '30';

    protected int|string|array $columnSpan = ['default' => 1, 'lg' => 2];

    public static function canView(): bool
    {
        return auth()->user()->managesShop();
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getFilters(): array
    {
        return ['7' => '7 hari', '30' => '30 hari', 'tahun' => '12 bulan'];
    }

    /** @return array<string, int> Label tempoh => jumlah sen, termasuk tempoh tanpa jualan. */
    public function series(): array
    {
        $yearly = $this->filter === 'tahun';
        // $filter datang daripada pelayar, jadi nilai lain dianggap 30 hari.
        $days = $this->filter === '7' ? 7 : 30;
        $start = $yearly ? now()->startOfMonth()->subMonths(11) : today()->subDays($days - 1);
        [$key, $label] = $yearly ? ['Y-m', 'M y'] : ['Y-m-d', 'j M'];

        $totals = [];
        foreach (Order::whereIn('status', OrderStatus::paid())->where('paid_at', '>=', $start)
            ->selectRaw('DATE(paid_at) as hari, SUM(total_sen) as jumlah')->groupBy('hari')->toBase()->get() as $row) {
            $slot = Carbon::parse($row->hari)->format($key);
            $totals[$slot] = ($totals[$slot] ?? 0) + (int) $row->jumlah;
        }

        $series = [];
        for ($date = $start->copy(); $date <= now(); $yearly ? $date->addMonth() : $date->addDay()) {
            $series[$date->translatedFormat($label)] = $totals[$date->format($key)] ?? 0;
        }

        return $series;
    }

    protected function getData(): array
    {
        $series = $this->series();

        return [
            'labels' => array_keys($series),
            'datasets' => [['label' => 'Jualan', 'data' => array_map(fn (int $sen) => $sen / 100, array_values($series)), 'backgroundColor' => '#25639A', 'borderWidth' => 0, 'borderRadius' => 4, 'maxBarThickness' => 24]],
        ];
    }

    public function isEmpty(): bool
    {
        return array_sum($this->series()) === 0;
    }

    public function getEmptyStateHeading(): string
    {
        return 'Belum ada jualan dalam tempoh ini';
    }

    public function getChartAssistiveContent(): View
    {
        $rows = [];
        foreach ($this->series() as $label => $sen) {
            $rows[] = [$label, Ringgit::format($sen)];
        }

        return view('filament.chart-table', ['caption' => 'Jualan kitab', 'columns' => ['Tempoh', 'Jualan'], 'rows' => $rows]);
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                font: { family: 'Hanken Grotesk' },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: { displayColors: false, callbacks: { label: (c) => 'RM' + c.parsed.y.toLocaleString('ms-MY', { minimumFractionDigits: 2 }) } },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { family: 'Hanken Grotesk' }, maxRotation: 0, autoSkipPadding: 16 } },
                    y: { beginAtZero: true, border: { display: false }, ticks: { font: { family: 'Hanken Grotesk' }, maxTicksLimit: 5, callback: (v) => 'RM' + v.toLocaleString('ms-MY') } },
                },
            }
        JS);
    }
}
