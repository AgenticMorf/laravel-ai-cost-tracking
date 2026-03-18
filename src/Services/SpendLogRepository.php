<?php

namespace AgenticMorf\AiCostTracking\Services;

use AgenticMorf\AiCostTracking\Events\SpendLogged;
use AgenticMorf\AiCostTracking\Models\SpendLog;

class SpendLogRepository
{
    public function __construct(
        protected UsageExtractor $extractor,
        protected PricingCalculator $calculator
    ) {}

    /**
     * @param  array<string, mixed>  $tags
     * @param  array<string, mixed>  $metadata
     */
    public function create(
        array $usage,
        ?string $userId = null,
        ?string $teamId = null,
        ?string $requestId = null,
        array $tags = [],
        array $metadata = [],
        ?string $groupId = null,
        ?string $baseId = null,
        ?string $conversationId = null,
        ?string $origin = null,
        ?string $provider = null
    ): SpendLog {
        $spend = $this->calculator->calculate($usage);

        $log = SpendLog::create([
            'model' => $usage['model'],
            'spend' => $spend,
            'prompt_tokens' => $usage['prompt_tokens'],
            'completion_tokens' => $usage['completion_tokens'],
            'completion_tokens_details' => $usage['completion_tokens_details'] ?? null,
            'prompt_tokens_details' => $usage['prompt_tokens_details'] ?? null,
            'user_id' => $userId,
            'team_id' => $teamId,
            'group_id' => $groupId,
            'base_id' => $baseId,
            'conversation_id' => $conversationId,
            'origin' => $origin,
            'provider' => $provider,
            'request_id' => $requestId,
            'event_type' => $usage['event_type'],
            'tags' => $tags ?: null,
            'metadata' => $metadata ?: null,
        ]);

        event(new SpendLogged($log));

        return $log;
    }
}
