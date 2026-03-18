<?php

namespace AgenticMorf\AiCostTracking\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;
use AgenticMorf\AiCostTracking\Services\PricingCalculator as PricingCalculatorService;

#[Title('Pricing Calculator')]
class PricingCalculator extends Component
{
    public string $model = 'gpt-4o';

    public int $inputTokens = 1000;

    public int $outputTokens = 500;

    public int $requestsPerMonth = 1000;

    public float $estimatedCost = 0;

    public float $monthlyProjection = 0;

    public function mount(): void
    {
        $this->calculate();
    }

    public function updated(): void
    {
        $this->calculate();
    }

    public function calculate(): void
    {
        $calculator = app(PricingCalculatorService::class);
        $this->estimatedCost = $calculator->estimateCost(
            $this->model,
            $this->inputTokens,
            $this->outputTokens
        );
        $this->monthlyProjection = round($this->estimatedCost * $this->requestsPerMonth, 6);
    }

    public function render(): View
    {
        return view('ai-cost-tracking::livewire.pricing-calculator')
            ->layout(config('ai-cost-tracking.layout', 'components.layouts.app.sidebar'));
    }
}
