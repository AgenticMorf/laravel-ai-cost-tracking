<?php

namespace AgenticMorf\AiCostTracking\Services;

use Illuminate\Support\Facades\File;

class PricingCalculator
{
    /** @var array<string, array<string, mixed>>|null */
    protected ?array $prices = null;

    public function __construct(
        protected ?string $pricingFile = null
    ) {
        $this->pricingFile = $pricingFile ?? config('ai-cost-tracking.pricing_file')
            ?? __DIR__.'/../../resources/model_prices_and_context_window.json';
    }

    /**
     * @param  array{model: string, prompt_tokens: int, completion_tokens: int, completion_tokens_details?: array<string, int>|null, prompt_tokens_details?: array<string, int>|null}  $usage
     */
    public function calculate(array $usage): float
    {
        $spec = $this->getModelSpec($usage['model']);
        if ($spec === null) {
            return 0.0;
        }

        $inputCost = (float) ($spec['input_cost_per_token'] ?? 0);
        $outputCost = (float) ($spec['output_cost_per_token'] ?? 0);
        $reasoningCost = (float) ($spec['output_cost_per_reasoning_token'] ?? $outputCost);

        $promptTokens = $usage['prompt_tokens'];
        $completionTokens = $usage['completion_tokens'];
        $reasoningTokens = (int) ($usage['completion_tokens_details']['reasoning_tokens'] ?? 0);
        $cachedTokens = (int) ($usage['prompt_tokens_details']['cached_tokens'] ?? 0);

        $billablePrompt = max(0, $promptTokens - $cachedTokens);
        $billableCompletion = max(0, $completionTokens - $reasoningTokens);

        $cost = ($billablePrompt / 1000) * $inputCost
            + ($billableCompletion / 1000) * $outputCost
            + ($reasoningTokens / 1000) * $reasoningCost;

        if ($usage['event_type'] === 'embeddings_generated') {
            $embeddingCost = (float) ($spec['input_cost_per_token'] ?? 0);
            $cost = ($promptTokens / 1000) * $embeddingCost;
        }

        if ($usage['event_type'] === 'image_generated') {
            $imageCount = (int) ($usage['image_count'] ?? 1);
            $costPerImage = (float) ($spec['output_cost_per_image'] ?? 0);
            $cost = $imageCount * $costPerImage;
        }

        if ($usage['event_type'] === 'transcription_generated') {
            $audioTokens = $usage['prompt_tokens'] + $usage['completion_tokens'];
            $costPerToken = (float) ($spec['input_cost_per_audio_token'] ?? $spec['input_cost_per_token'] ?? 0);
            $cost = ($audioTokens / 1000) * $costPerToken;
        }

        if ($usage['event_type'] === 'audio_generated') {
            $charCount = (int) ($usage['character_count'] ?? 0);
            $costPerChar = (float) ($spec['output_cost_per_character'] ?? 0);
            $costPerRequest = (float) ($spec['output_cost_per_request'] ?? 0);
            $cost = $charCount > 0 ? ($charCount * $costPerChar) : $costPerRequest;
        }

        if ($usage['event_type'] === 'reranked') {
            $docCount = (int) ($usage['document_count'] ?? 0);
            $costPerDoc = (float) ($spec['output_cost_per_document'] ?? 0);
            $costPerQuery = (float) ($spec['input_cost_per_query'] ?? 0);
            $cost = $docCount > 0 ? ($docCount * $costPerDoc) : $costPerQuery;
        }

        return round($cost, 10);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function getModelSpec(string $model): ?array
    {
        $prices = $this->loadPrices();
        if (isset($prices[$model])) {
            return $prices[$model];
        }

        $normalized = strtolower(trim($model));
        foreach (array_keys($prices) as $key) {
            if (strtolower($key) === $normalized) {
                return $prices[$key];
            }
        }

        return null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function loadPrices(): array
    {
        if ($this->prices !== null) {
            return $this->prices;
        }

        $this->prices = $this->loadFromFile($this->pricingFile);

        if ($this->prices === [] && $this->pricingFile !== $this->fallbackPricingFile()) {
            $this->prices = $this->loadFromFile($this->fallbackPricingFile());
        }

        return $this->prices;
    }

    protected function loadFromFile(string $path): array
    {
        if (! File::exists($path)) {
            return [];
        }

        $content = File::get($path);
        $decoded = json_decode($content, true);
        if (! is_array($decoded)) {
            return [];
        }

        unset($decoded['sample_spec']);
        $decoded = array_filter($decoded, fn ($v) => is_array($v));

        return $decoded;
    }

    protected function fallbackPricingFile(): string
    {
        return __DIR__.'/../../resources/model_prices.json';
    }

    public function estimateCost(string $model, int $inputTokens, int $outputTokens): float
    {
        return $this->calculate([
            'model' => $model,
            'prompt_tokens' => $inputTokens,
            'completion_tokens' => $outputTokens,
            'completion_tokens_details' => null,
            'prompt_tokens_details' => null,
            'event_type' => 'agent_prompted',
        ]);
    }

    /**
     * Get litellm_provider from pricing JSON for a model.
     */
    public function getProviderForModel(string $model): ?string
    {
        $spec = $this->getModelSpec($model);

        return isset($spec['litellm_provider']) ? (string) $spec['litellm_provider'] : null;
    }
}
