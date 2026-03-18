<?php

namespace AgenticMorf\AiCostTracking\Services;

use Laravel\Ai\Events\AgentPrompted;
use Laravel\Ai\Events\AudioGenerated;
use Laravel\Ai\Events\EmbeddingsGenerated;
use Laravel\Ai\Events\ImageGenerated;
use Laravel\Ai\Events\Reranked;
use Laravel\Ai\Events\TranscriptionGenerated;
use Laravel\Ai\Responses\Data\Usage;

class UsageExtractor
{
    /**
     * @return array{model: string, prompt_tokens: int, completion_tokens: int, completion_tokens_details: array<string, int>|null, prompt_tokens_details: array<string, int>|null, event_type: string}
     */
    public function fromAgentPrompted(AgentPrompted $event): array
    {
        $response = $event->response;
        $usage = $response->usage ?? new Usage(0, 0, 0, 0, 0);
        $meta = $response->meta ?? null;
        $model = $meta?->model ?? 'unknown';

        return [
            'model' => $model,
            'prompt_tokens' => $usage->promptTokens,
            'completion_tokens' => $usage->completionTokens,
            'completion_tokens_details' => $usage->reasoningTokens > 0
                ? ['reasoning_tokens' => $usage->reasoningTokens]
                : null,
            'prompt_tokens_details' => ($usage->cacheReadInputTokens > 0 || $usage->cacheWriteInputTokens > 0)
                ? [
                    'cached_tokens' => $usage->cacheReadInputTokens + $usage->cacheWriteInputTokens,
                ]
                : null,
            'event_type' => 'agent_prompted',
        ];
    }

    /**
     * @return array{model: string, prompt_tokens: int, completion_tokens: int, completion_tokens_details: null, prompt_tokens_details: null, event_type: string}
     */
    public function fromEmbeddingsGenerated(EmbeddingsGenerated $event): array
    {
        $model = $event->model;
        $tokens = $event->response->tokens;

        return [
            'model' => $model,
            'prompt_tokens' => $tokens,
            'completion_tokens' => 0,
            'completion_tokens_details' => null,
            'prompt_tokens_details' => null,
            'event_type' => 'embeddings_generated',
        ];
    }

    /**
     * @return array{model: string, prompt_tokens: int, completion_tokens: int, image_count: int, completion_tokens_details: null, prompt_tokens_details: null, event_type: string}
     */
    public function fromImageGenerated(ImageGenerated $event): array
    {
        $usage = $event->response->usage ?? new Usage(0, 0, 0, 0, 0);
        $meta = $event->response->meta ?? null;
        $model = $meta?->model ?? $event->model;

        return [
            'model' => $model,
            'prompt_tokens' => $usage->promptTokens,
            'completion_tokens' => $usage->completionTokens,
            'image_count' => $event->response->images->count(),
            'completion_tokens_details' => null,
            'prompt_tokens_details' => null,
            'event_type' => 'image_generated',
        ];
    }

    /**
     * @return array{model: string, prompt_tokens: int, completion_tokens: int, completion_tokens_details: null, prompt_tokens_details: null, event_type: string}
     */
    public function fromTranscriptionGenerated(TranscriptionGenerated $event): array
    {
        $usage = $event->response->usage ?? new Usage(0, 0, 0, 0, 0);
        $meta = $event->response->meta ?? null;
        $model = $meta?->model ?? $event->model;

        return [
            'model' => $model,
            'prompt_tokens' => $usage->promptTokens,
            'completion_tokens' => $usage->completionTokens,
            'completion_tokens_details' => null,
            'prompt_tokens_details' => null,
            'event_type' => 'transcription_generated',
        ];
    }

    /**
     * @return array{model: string, prompt_tokens: int, completion_tokens: int, character_count: int, completion_tokens_details: null, prompt_tokens_details: null, event_type: string}
     */
    public function fromAudioGenerated(AudioGenerated $event): array
    {
        $meta = $event->response->meta ?? null;
        $model = $meta?->model ?? $event->model;

        return [
            'model' => $model,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'character_count' => 0,
            'completion_tokens_details' => null,
            'prompt_tokens_details' => null,
            'event_type' => 'audio_generated',
        ];
    }

    /**
     * @return array{model: string, prompt_tokens: int, completion_tokens: int, document_count: int, completion_tokens_details: null, prompt_tokens_details: null, event_type: string}
     */
    public function fromReranked(Reranked $event): array
    {
        $meta = $event->response->meta ?? null;
        $model = $meta?->model ?? $event->model;
        $docCount = count($event->response->results);

        return [
            'model' => $model,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'document_count' => $docCount,
            'completion_tokens_details' => null,
            'prompt_tokens_details' => null,
            'event_type' => 'reranked',
        ];
    }
}
