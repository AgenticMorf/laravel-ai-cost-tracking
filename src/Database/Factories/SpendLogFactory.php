<?php

namespace AgenticMorf\AiCostTracking\Database\Factories;

use App\Models\Base;
use App\Models\Group;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use AgenticMorf\AiCostTracking\Models\SpendLog;
use AgenticMorf\AiCostTracking\Services\PricingCalculator;

/**
 * @extends Factory<SpendLog>
 */
class SpendLogFactory extends Factory
{
    protected $model = SpendLog::class;

    private const CHAT_MODELS = ['gpt-4o', 'gpt-4o-mini', 'openrouter/anthropic/claude-3.5-sonnet'];

    private const EMBEDDING_MODEL = 'text-embedding-3-small';

    private const IMAGE_MODELS = ['gpt-4o'];

    private const TRANSCRIPTION_MODELS = ['gpt-4o'];

    private const AUDIO_MODELS = ['gpt-4o'];

    private const RERANK_MODELS = ['gpt-4o'];

    private const PROVIDERS = ['openai', 'anthropic', 'ollama', 'openrouter'];

    public function definition(): array
    {
        $model = self::CHAT_MODELS[array_rand(self::CHAT_MODELS)];
        $promptTokens = fake()->numberBetween(100, 2500);
        $completionTokens = fake()->numberBetween(50, 800);
        $calculator = app(PricingCalculator::class);
        $spend = $calculator->calculate([
            'model' => $model,
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'completion_tokens_details' => null,
            'prompt_tokens_details' => null,
            'event_type' => 'agent_prompted',
        ]);

        return [
            'model' => $model,
            'spend' => $spend,
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'completion_tokens_details' => null,
            'prompt_tokens_details' => null,
            'user_id' => null,
            'team_id' => null,
            'group_id' => null,
            'base_id' => null,
            'conversation_id' => null,
            'origin' => 'chat',
            'provider' => self::PROVIDERS[array_rand(self::PROVIDERS)],
            'request_id' => (string) Str::uuid(),
            'event_type' => 'agent_prompted',
            'tags' => ['origin' => 'chat'],
            'metadata' => null,
            'created_at' => now(),
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
        ]);
    }

    public function forTeam(Team $team): static
    {
        return $this->state(fn (array $attributes) => [
            'team_id' => $team->id,
        ]);
    }

    public function forGroup(Group $group): static
    {
        return $this->state(fn (array $attributes) => [
            'group_id' => $group->id,
        ]);
    }

    public function forBase(Base $base): static
    {
        return $this->state(fn (array $attributes) => [
            'base_id' => $base->id,
        ]);
    }

    public function chat(): static
    {
        return $this->state(fn (array $attributes) => [
            'origin' => 'chat',
            'tags' => ['origin' => 'chat'],
        ]);
    }

    public function anonymousChat(): static
    {
        return $this->state(fn (array $attributes) => [
            'origin' => 'anonymous_chat',
            'tags' => ['origin' => 'anonymous_chat'],
            'metadata' => ['is_anonymous' => true],
        ]);
    }

    public function articleExtraction(): static
    {
        $model = self::EMBEDDING_MODEL;
        $tokens = fake()->numberBetween(100, 2000);
        $calculator = app(PricingCalculator::class);
        $spend = $calculator->calculate([
            'model' => $model,
            'prompt_tokens' => $tokens,
            'completion_tokens' => 0,
            'completion_tokens_details' => null,
            'prompt_tokens_details' => null,
            'event_type' => 'embeddings_generated',
        ]);

        return $this->state(fn (array $attributes) => array_merge($attributes, [
            'model' => $model,
            'spend' => $spend,
            'prompt_tokens' => $tokens,
            'completion_tokens' => 0,
            'event_type' => 'embeddings_generated',
            'origin' => 'article_extraction',
            'tags' => ['origin' => 'article_extraction'],
        ]));
    }

    public function mediaAltText(): static
    {
        return $this->state(fn (array $attributes) => [
            'origin' => 'media_alt_text',
            'tags' => ['origin' => 'media_alt_text'],
        ]);
    }

    public function readingTime(): static
    {
        return $this->state(fn (array $attributes) => [
            'origin' => 'reading_time',
            'tags' => ['origin' => 'reading_time'],
        ]);
    }

    public function embeddings(): static
    {
        $model = self::EMBEDDING_MODEL;
        $tokens = fake()->numberBetween(100, 2000);
        $calculator = app(PricingCalculator::class);
        $spend = $calculator->calculate([
            'model' => $model,
            'prompt_tokens' => $tokens,
            'completion_tokens' => 0,
            'completion_tokens_details' => null,
            'prompt_tokens_details' => null,
            'event_type' => 'embeddings_generated',
        ]);

        return $this->state(fn (array $attributes) => array_merge($attributes, [
            'model' => $model,
            'spend' => $spend,
            'prompt_tokens' => $tokens,
            'completion_tokens' => 0,
            'event_type' => 'embeddings_generated',
            'origin' => 'embeddings',
            'tags' => ['origin' => 'embeddings'],
        ]));
    }

    public function imageGenerated(): static
    {
        $model = self::IMAGE_MODELS[array_rand(self::IMAGE_MODELS)];
        $imageCount = fake()->numberBetween(1, 4);
        $calculator = app(PricingCalculator::class);
        $spend = $calculator->calculate([
            'model' => $model,
            'prompt_tokens' => 100,
            'completion_tokens' => 0,
            'image_count' => $imageCount,
            'completion_tokens_details' => null,
            'prompt_tokens_details' => null,
            'event_type' => 'image_generated',
        ]);

        return $this->state(fn (array $attributes) => array_merge($attributes, [
            'model' => $model,
            'spend' => $spend,
            'prompt_tokens' => 100,
            'completion_tokens' => 0,
            'event_type' => 'image_generated',
            'origin' => 'image_generated',
            'tags' => ['origin' => 'image_generated'],
        ]));
    }

    public function transcriptionGenerated(): static
    {
        $model = self::TRANSCRIPTION_MODELS[array_rand(self::TRANSCRIPTION_MODELS)];
        $promptTokens = fake()->numberBetween(500, 5000);
        $completionTokens = fake()->numberBetween(100, 2000);
        $calculator = app(PricingCalculator::class);
        $spend = $calculator->calculate([
            'model' => $model,
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'completion_tokens_details' => null,
            'prompt_tokens_details' => null,
            'event_type' => 'transcription_generated',
        ]);

        return $this->state(fn (array $attributes) => array_merge($attributes, [
            'model' => $model,
            'spend' => $spend,
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'event_type' => 'transcription_generated',
            'origin' => 'transcription_generated',
            'tags' => ['origin' => 'transcription_generated'],
        ]));
    }

    public function audioGenerated(): static
    {
        $model = self::AUDIO_MODELS[array_rand(self::AUDIO_MODELS)];
        $charCount = fake()->numberBetween(100, 2000);
        $calculator = app(PricingCalculator::class);
        $spend = $calculator->calculate([
            'model' => $model,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'character_count' => $charCount,
            'completion_tokens_details' => null,
            'prompt_tokens_details' => null,
            'event_type' => 'audio_generated',
        ]);

        return $this->state(fn (array $attributes) => array_merge($attributes, [
            'model' => $model,
            'spend' => $spend,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'event_type' => 'audio_generated',
            'origin' => 'audio_generated',
            'tags' => ['origin' => 'audio_generated'],
            'metadata' => is_array($attributes['metadata'] ?? null)
                ? array_merge($attributes['metadata'], ['character_count' => $charCount])
                : ['character_count' => $charCount],
        ]));
    }

    public function reranked(): static
    {
        $model = self::RERANK_MODELS[array_rand(self::RERANK_MODELS)];
        $docCount = fake()->numberBetween(5, 50);
        $calculator = app(PricingCalculator::class);
        $spend = $calculator->calculate([
            'model' => $model,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'document_count' => $docCount,
            'completion_tokens_details' => null,
            'prompt_tokens_details' => null,
            'event_type' => 'reranked',
        ]);

        return $this->state(fn (array $attributes) => array_merge($attributes, [
            'model' => $model,
            'spend' => $spend,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'event_type' => 'reranked',
            'origin' => 'reranked',
            'tags' => ['origin' => 'reranked'],
        ]));
    }

    public function withConversation(string $conversationId): static
    {
        return $this->state(fn (array $attributes) => [
            'conversation_id' => $conversationId,
        ]);
    }
}
