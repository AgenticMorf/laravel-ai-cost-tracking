<?php

namespace AgenticMorf\AiCostTracking;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Laravel\Ai\Events\AgentPrompted;
use Laravel\Ai\Events\AgentStreamed;
use Laravel\Ai\Events\AudioGenerated;
use Laravel\Ai\Events\EmbeddingsGenerated;
use Laravel\Ai\Events\ImageGenerated;
use Laravel\Ai\Events\Reranked;
use Laravel\Ai\Events\TranscriptionGenerated;
use AgenticMorf\AiCostTracking\Listeners\RecordSpendListener;
use AgenticMorf\AiCostTracking\Services\ConversationAttributionResolver;
use AgenticMorf\AiCostTracking\Services\PricingCalculator;
use AgenticMorf\AiCostTracking\Services\SpendGateway;
use AgenticMorf\AiCostTracking\Services\SpendLogRepository;
use AgenticMorf\AiCostTracking\Services\UsageExtractor;

class AiCostTrackingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/ai-cost-tracking.php', 'ai-cost-tracking');

        $this->app->singleton(UsageExtractor::class);
        $this->app->singleton(PricingCalculator::class, function (): PricingCalculator {
            return new PricingCalculator(config('ai-cost-tracking.pricing_file'));
        });
        $this->app->singleton(ConversationAttributionResolver::class);
        $this->app->singleton(SpendLogRepository::class);
        $this->app->singleton(SpendGateway::class, fn () => SpendGateway::fromConfig());
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'ai-cost-tracking');

        if (! $this->app->routesAreCached()) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/ai-cost-tracking.php' => config_path('ai-cost-tracking.php'),
            ], 'ai-cost-tracking-config');

            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        Event::listen(AgentPrompted::class, [RecordSpendListener::class, 'handleAgentPrompted']);
        Event::listen(AgentStreamed::class, [RecordSpendListener::class, 'handleAgentPrompted']);
        Event::listen(EmbeddingsGenerated::class, [RecordSpendListener::class, 'handleEmbeddingsGenerated']);
        Event::listen(ImageGenerated::class, [RecordSpendListener::class, 'handleImageGenerated']);
        Event::listen(TranscriptionGenerated::class, [RecordSpendListener::class, 'handleTranscriptionGenerated']);
        Event::listen(AudioGenerated::class, [RecordSpendListener::class, 'handleAudioGenerated']);
        Event::listen(Reranked::class, [RecordSpendListener::class, 'handleReranked']);
    }
}
