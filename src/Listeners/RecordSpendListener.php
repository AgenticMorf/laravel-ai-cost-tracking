<?php

namespace AgenticMorf\AiCostTracking\Listeners;

use App\Services\AiTrackingContext;
use Laravel\Ai\Events\AgentPrompted;
use Laravel\Ai\Events\AudioGenerated;
use Laravel\Ai\Events\EmbeddingsGenerated;
use Laravel\Ai\Events\ImageGenerated;
use Laravel\Ai\Events\Reranked;
use Laravel\Ai\Events\TranscriptionGenerated;
use AgenticMorf\AiCostTracking\Services\ConversationAttributionResolver;
use AgenticMorf\AiCostTracking\Services\PricingCalculator;
use AgenticMorf\AiCostTracking\Services\SpendLogRepository;
use AgenticMorf\AiCostTracking\Services\UsageExtractor;

class RecordSpendListener
{
    public function __construct(
        protected UsageExtractor $extractor,
        protected SpendLogRepository $repository,
        protected ConversationAttributionResolver $attributionResolver,
        protected PricingCalculator $pricingCalculator
    ) {}

    public function handleAgentPrompted(AgentPrompted $event): void
    {
        if (! config('ai-cost-tracking.enabled', true)) {
            return;
        }

        $usage = $this->extractor->fromAgentPrompted($event);
        $attribution = $this->resolveAttribution($event, 'chat');
        $provider = $this->resolveProvider($event->response->meta?->provider ?? null, $usage['model']);

        $this->repository->create(
            usage: $usage,
            userId: $attribution['user_id'],
            teamId: $attribution['team_id'],
            requestId: $event->invocationId,
            tags: ['origin' => $attribution['origin']],
            metadata: $attribution['metadata'],
            groupId: $attribution['group_id'],
            baseId: $attribution['base_id'],
            conversationId: $attribution['conversation_id'],
            origin: $attribution['origin'],
            provider: $provider,
        );
    }

    public function handleEmbeddingsGenerated(EmbeddingsGenerated $event): void
    {
        if (! config('ai-cost-tracking.enabled', true)) {
            return;
        }

        $usage = $this->extractor->fromEmbeddingsGenerated($event);
        $attribution = $this->resolveAttributionForEmbeddings();
        $provider = $event->provider->driver() ?? $this->resolveProvider(null, $usage['model']);

        $this->repository->create(
            usage: $usage,
            userId: $attribution['user_id'],
            teamId: $attribution['team_id'],
            requestId: $event->invocationId,
            tags: ['origin' => $attribution['origin']],
            metadata: $attribution['metadata'],
            groupId: $attribution['group_id'],
            baseId: $attribution['base_id'],
            conversationId: null,
            origin: $attribution['origin'],
            provider: $provider,
        );
    }

    public function handleImageGenerated(ImageGenerated $event): void
    {
        $this->handleNonChatEvent($event, 'image_generated', fn () => $this->extractor->fromImageGenerated($event), $event->provider->driver());
    }

    public function handleTranscriptionGenerated(TranscriptionGenerated $event): void
    {
        $this->handleNonChatEvent($event, 'transcription_generated', fn () => $this->extractor->fromTranscriptionGenerated($event), $event->provider->driver());
    }

    public function handleAudioGenerated(AudioGenerated $event): void
    {
        $this->handleNonChatEvent($event, 'audio_generated', fn () => $this->extractor->fromAudioGenerated($event), $event->provider->driver());
    }

    public function handleReranked(Reranked $event): void
    {
        $this->handleNonChatEvent($event, 'reranked', fn () => $this->extractor->fromReranked($event), $event->provider->driver());
    }

    /**
     * @param  ImageGenerated|TranscriptionGenerated|AudioGenerated|Reranked  $event
     */
    protected function handleNonChatEvent(object $event, string $origin, callable $usageExtractor, ?string $providerDriver): void
    {
        if (! config('ai-cost-tracking.enabled', true)) {
            return;
        }

        $usage = $usageExtractor();
        $attribution = $this->resolveAttributionForEmbeddings();
        $attribution['origin'] = $origin;
        $provider = $providerDriver ?? $this->resolveProvider(null, $usage['model']);

        $this->repository->create(
            usage: $usage,
            userId: $attribution['user_id'],
            teamId: $attribution['team_id'],
            requestId: $event->invocationId,
            tags: ['origin' => $origin],
            metadata: $attribution['metadata'],
            groupId: $attribution['group_id'],
            baseId: $attribution['base_id'],
            conversationId: null,
            origin: $origin,
            provider: $provider,
        );
    }

    /**
     * @return array{user_id: string|null, team_id: string|null, group_id: string|null, base_id: string|null, conversation_id: string|null, origin: string, metadata: array}
     */
    protected function resolveAttribution(AgentPrompted $event, string $defaultOrigin): array
    {
        $conversationId = $event->response->conversationId ?? null;

        if ($conversationId !== null && $conversationId !== '') {
            $resolved = $this->attributionResolver->resolve($conversationId);

            return [
                'user_id' => $resolved['user_id'],
                'team_id' => $resolved['team_id'],
                'group_id' => $resolved['group_id'],
                'base_id' => $resolved['base_id'],
                'conversation_id' => $conversationId,
                'origin' => $defaultOrigin,
                'metadata' => [],
            ];
        }

        $context = class_exists(AiTrackingContext::class)
            ? AiTrackingContext::get()
            : null;

        if ($context !== null) {
            return [
                'user_id' => $context['user_id'],
                'team_id' => $context['team_id'],
                'group_id' => $context['group_id'],
                'base_id' => $context['base_id'],
                'conversation_id' => null,
                'origin' => $context['origin'] ?? $defaultOrigin,
                'metadata' => [],
            ];
        }

        return [
            'user_id' => auth()->id() ? (string) auth()->id() : null,
            'team_id' => null,
            'group_id' => null,
            'base_id' => null,
            'conversation_id' => null,
            'origin' => 'anonymous_chat',
            'metadata' => ['is_anonymous' => true],
        ];
    }

    /**
     * @return array{user_id: string|null, team_id: string|null, group_id: string|null, base_id: string|null, conversation_id: null, origin: string, metadata: array}
     */
    protected function resolveAttributionForEmbeddings(): array
    {
        $context = class_exists(AiTrackingContext::class)
            ? AiTrackingContext::get()
            : null;

        if ($context !== null) {
            return [
                'user_id' => $context['user_id'],
                'team_id' => $context['team_id'],
                'group_id' => $context['group_id'],
                'base_id' => $context['base_id'],
                'conversation_id' => null,
                'origin' => $context['origin'] ?? 'embeddings',
                'metadata' => [],
            ];
        }

        $userId = config('ai-cost-tracking.user_resolver') instanceof \Closure
            ? config('ai-cost-tracking.user_resolver')()
            : null;

        return [
            'user_id' => $userId !== null ? (string) $userId : null,
            'team_id' => null,
            'group_id' => null,
            'base_id' => null,
            'conversation_id' => null,
            'origin' => 'embeddings',
            'metadata' => [],
        ];
    }

    protected function resolveProvider(?string $metaProvider, string $model): ?string
    {
        if ($metaProvider !== null && $metaProvider !== '') {
            return $metaProvider;
        }

        return $this->pricingCalculator->getProviderForModel($model);
    }
}
