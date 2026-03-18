<?php

namespace AgenticMorf\AiCostTracking\Livewire;

use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Session;
use Livewire\Attributes\Title;
use Livewire\Component;
use AgenticMorf\AiCostTracking\Services\SpendGateway;

#[Title('AI Spend')]
class SpendTracker extends Component
{
    public array $chartData = [];

    public array $chartSeries = [];

    public array $logs = [];

    public array $report = [];

    public float $totalSpend = 0;

    public string $dateRange = '7d';

    public string $groupBy = 'model';

    public string $startDate = '';

    public string $endDate = '';

    #[Session]
    public bool $polling = false;

    public ?string $error = null;

    public function resetSpend(): void
    {
        $deleted = $this->gateway()->resetSpend('team');
        $this->refreshData();
    }

    public function mount(): void
    {
        $this->applyDateRange();
        $this->refreshData();
    }

    public function applyDateRange(): void
    {
        $end = Carbon::now();
        $start = match ($this->dateRange) {
            '7d' => $end->copy()->subDays(7),
            '30d' => $end->copy()->subDays(30),
            '90d' => $end->copy()->subDays(90),
            default => $end->copy()->subDays(7),
        };
        $this->startDate = $start->format('Y-m-d');
        $this->endDate = $end->format('Y-m-d');
    }

    public function updatedDateRange(): void
    {
        $this->applyDateRange();
        $this->refreshData();
    }

    public function updatedGroupBy(): void
    {
        $this->refreshData();
    }

    public function togglePolling(): void
    {
        $this->polling = ! $this->polling;
    }

    public function refreshData(): void
    {
        $this->error = null;

        try {
            $start = Carbon::parse($this->startDate)->startOfDay();
            $end = Carbon::parse($this->endDate)->endOfDay();

            $chart = $this->gateway()->getChartData($this->dateRange, $this->groupBy);
            $this->chartData = $chart['chart_data'];
            $this->chartSeries = $chart['chart_series'];

            $this->logs = $this->gateway()->getLogs($start, $end, ['limit' => 50]);
            $this->report = $this->gateway()->getReport($this->groupBy, $start, $end);

            $total = 0.0;
            foreach ($this->report as $row) {
                $total += (float) $row['total_spend'];
            }
            $this->totalSpend = round($total, 6);
        } catch (\Throwable $e) {
            $this->error = $e->getMessage();
            $this->chartData = [];
            $this->chartSeries = [];
            $this->logs = [];
            $this->report = [];
            $this->totalSpend = 0;
        }
    }

    public function render(): View
    {
        return view('ai-cost-tracking::livewire.spend-tracker')
            ->layout(config('ai-cost-tracking.layout', 'components.layouts.app.sidebar'));
    }

    protected function gateway(): SpendGateway
    {
        return app(SpendGateway::class);
    }
}
