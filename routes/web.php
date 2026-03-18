<?php

use Illuminate\Support\Facades\Route;
use AgenticMorf\AiCostTracking\Livewire\PricingCalculator;
use AgenticMorf\AiCostTracking\Livewire\SpendTracker;

Route::middleware(config('ai-cost-tracking.middleware', ['web', 'auth']))
    ->prefix(config('ai-cost-tracking.route_prefix', 'spend'))
    ->name(config('ai-cost-tracking.route_name_prefix', 'spend.'))
    ->group(function (): void {
        Route::get('/', SpendTracker::class)->name('tracker');
        Route::get('/calculator', PricingCalculator::class)->name('calculator');
    });
