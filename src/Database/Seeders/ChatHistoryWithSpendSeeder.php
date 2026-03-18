<?php

namespace AgenticMorf\AiCostTracking\Database\Seeders;

use App\Models\Base;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use AgenticMorf\AiCostTracking\Models\SpendLog;
use AgenticMorf\AiCostTracking\Services\PricingCalculator;
use AgenticMorf\LaravelAIModelManager\Services\MessageMetaBuilder;

class ChatHistoryWithSpendSeeder extends Seeder
{
    private const MODELS = ['MorfLLM', 'gpt-5-mini'];

    /** @var array<string, string> model_name => provider */
    private const MODEL_PROVIDERS = [
        'MorfLLM' => 'ollama',
        'gpt-5-mini' => 'openai',
    ];

    private const USER_PROMPTS = [
        'How do I summarize a long document?',
        'What are the best practices for RAG?',
        'Can you explain vector embeddings in simple terms?',
        'Help me write a Python script to parse CSV files.',
        'What\'s the difference between chunking strategies?',
        'How do I tune retrieval for better recall?',
        'Suggest a good system prompt for a coding assistant.',
        'What model would you recommend for summarization?',
        'How do I handle rate limits when calling an API?',
        'Explain the tradeoff between chunk size and overlap.',
    ];

    private const ASSISTANT_RESPONSES = [
        'For long documents, consider using a sliding window approach with overlap. Start with 512 tokens and 64 token overlap, then tune based on your use case.',
        'RAG best practices include: use semantic search over keyword, chunk thoughtfully, include metadata for filtering, and consider hybrid search for complex queries.',
        'Vector embeddings convert text into dense numerical arrays. Similar meaning produces similar vectors, which enables semantic search and similarity matching.',
        'Here\'s a simple approach using Python\'s csv module: import csv; with open("file.csv") as f: reader = csv.DictReader(f); rows = list(reader).',
        'Fixed-size chunking is simple but can split sentences. Semantic chunking preserves meaning. Recursive character splitting balances both. Choose based on your content.',
        'To improve recall: increase top-k, use hybrid search, tune chunk size, add query expansion, or use a reranker for the final results.',
        'A good coding assistant prompt should define the role, output format, and constraints. Include examples for complex tasks.',
        'For summarization, gpt-5-mini offers a good balance of speed and quality. For longer documents, consider a two-pass approach.',
        'Implement exponential backoff with jitter. Use a circuit breaker for sustained failures. Consider batching requests when possible.',
        'Larger chunks reduce context fragmentation but may dilute relevance. Overlap helps preserve continuity. Start with 512/64 and iterate.',
    ];

    public function __construct(
        protected PricingCalculator $calculator
    ) {}

    public function run(): void
    {
        $userModel = config('auth.providers.users.model', User::class);
        $users = $userModel::query()->limit(5)->get();
        if ($users->isEmpty()) {
            $this->command?->warn('ChatHistoryWithSpendSeeder: No users found. Skipping.');

            return;
        }

        $teamModel = config('teams.models.team', Team::class);
        $teams = $teamModel && class_exists($teamModel)
            ? $teamModel::query()->limit(5)->get()
            : collect();

        $end = Carbon::now();
        $start = $end->copy()->subDays(7);

        foreach ($users as $user) {
            $this->seedConversationsForUser($user, $users, $teams, $start, $end);
        }
    }

    /**
     * @param  Collection<int, Team>  $teams
     */
    protected function seedConversationsForUser(
        User $user,
        Collection $users,
        Collection $teams,
        Carbon $start,
        Carbon $end
    ): void {
        if (config('database.default') === 'pgsql') {
            DB::statement("SELECT set_config('app.current_team_id', '', true)");
            DB::statement("SELECT set_config('app.current_user_id', ?, true)", [$user->id]);
        }

        $userTeamIds = $teams->filter(fn ($t) => $this->userBelongsToTeam($user, $t))->pluck('id')->all();
        $conversationCount = random_int(2, 5);

        for ($c = 0; $c < $conversationCount; $c++) {
            $date = $this->randomDateInRange($start, $end);
            $maxSeconds = $this->maxSecondsInDay($date, $end);
            $baseTime = $date->copy()->addSeconds(random_int(0, max(0, $maxSeconds - 600)));

            $title = $this->fakeTitle();
            $conversationId = 'con_'.Str::ulid();

            DB::table('agent_conversations')->insert([
                'id' => $conversationId,
                'user_id' => $user->id,
                'title' => $title,
                'created_at' => $baseTime,
                'updated_at' => $baseTime,
            ]);

            $shareTeamId = $userTeamIds !== [] ? ($userTeamIds[array_rand($userTeamIds)] ?? null) : null;
            if ($shareTeamId && class_exists(Team::class)) {
                DB::table('conversation_shares')->insert([
                    'conversation_id' => $conversationId,
                    'shareable_type' => Team::class,
                    'shareable_id' => $shareTeamId,
                    'created_at' => $baseTime,
                    'updated_at' => $baseTime,
                ]);
            }

            $base = Base::query()->first();
            if ($base && Schema::hasTable('conversation_bases')) {
                DB::table('conversation_bases')->insert([
                    'conversation_id' => $conversationId,
                    'base_id' => $base->id,
                    'created_at' => $baseTime,
                    'updated_at' => $baseTime,
                ]);
            }

            $messageCount = random_int(2, 6);
            $model = self::MODELS[array_rand(self::MODELS)];

            for ($m = 0; $m < $messageCount; $m++) {
                $msgTime = $baseTime->copy()->addSeconds($m * random_int(20, 90))->min(Carbon::now());

                $userPrompt = self::USER_PROMPTS[array_rand(self::USER_PROMPTS)];
                $assistantResponse = self::ASSISTANT_RESPONSES[array_rand(self::ASSISTANT_RESPONSES)];

                $meta = MessageMetaBuilder::fromModelAndProvider($model, self::MODEL_PROVIDERS[$model] ?? 'openai');

                $userMsgId = 'msg_'.Str::ulid();
                DB::table('agent_conversation_messages')->insert([
                    'id' => $userMsgId,
                    'conversation_id' => $conversationId,
                    'user_id' => $user->id,
                    'agent' => 'App\Ai\Agents\PageAnalysisAgent',
                    'role' => 'user',
                    'content' => $userPrompt,
                    'attachments' => '[]',
                    'tool_calls' => '[]',
                    'tool_results' => '[]',
                    'usage' => '[]',
                    'meta' => json_encode($meta),
                    'created_at' => $msgTime,
                    'updated_at' => $msgTime,
                ]);

                $promptTokens = random_int(80, 600);
                $completionTokens = random_int(30, 350);
                $usage = [
                    'prompt_tokens' => $promptTokens,
                    'completion_tokens' => $completionTokens,
                ];

                $calcModel = $model === 'MorfLLM' ? 'gpt-5-mini' : $model;
                $spend = $this->calculator->calculate([
                    'model' => $calcModel,
                    'prompt_tokens' => $promptTokens,
                    'completion_tokens' => $completionTokens,
                    'completion_tokens_details' => null,
                    'prompt_tokens_details' => null,
                    'event_type' => 'agent_prompted',
                ]);

                $assistantMsgId = 'msg_'.Str::ulid();
                DB::table('agent_conversation_messages')->insert([
                    'id' => $assistantMsgId,
                    'conversation_id' => $conversationId,
                    'user_id' => $user->id,
                    'agent' => 'App\Ai\Agents\PageAnalysisAgent',
                    'role' => 'assistant',
                    'content' => $assistantResponse,
                    'attachments' => '[]',
                    'tool_calls' => '[]',
                    'tool_results' => '[]',
                    'usage' => json_encode($usage),
                    'meta' => json_encode($meta),
                    'created_at' => $msgTime,
                    'updated_at' => $msgTime,
                ]);

                $teamId = $shareTeamId ?? null;
                SpendLog::create([
                    'model' => $model,
                    'spend' => $spend,
                    'prompt_tokens' => $promptTokens,
                    'completion_tokens' => $completionTokens,
                    'completion_tokens_details' => null,
                    'prompt_tokens_details' => null,
                    'user_id' => $user->id,
                    'team_id' => $teamId,
                    'group_id' => null,
                    'base_id' => $base?->id,
                    'conversation_id' => $conversationId,
                    'origin' => 'chat',
                    'provider' => self::MODEL_PROVIDERS[$model] ?? 'openai',
                    'request_id' => (string) Str::uuid(),
                    'event_type' => 'agent_prompted',
                    'tags' => ['origin' => 'chat'],
                    'metadata' => [
                        'conversation_id' => $conversationId,
                        'message_id' => $assistantMsgId,
                    ],
                    'created_at' => $msgTime->min(Carbon::now()),
                ]);
            }
        }
    }

    private function userBelongsToTeam(User $user, Team $team): bool
    {
        return DB::table('team_user')
            ->where('team_id', $team->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    private function fakeTitle(): string
    {
        $titles = [
            'RAG and document summarization',
            'Python CSV parsing help',
            'Chunking strategies discussion',
            'API rate limit handling',
            'Vector embeddings overview',
            'System prompt for coding',
            'Retrieval tuning tips',
            'Model selection for summarization',
        ];

        return $titles[array_rand($titles)];
    }

    private function randomDateInRange(Carbon $start, Carbon $end): Carbon
    {
        $startTs = $start->timestamp;
        $endTs = $end->timestamp;

        return Carbon::createFromTimestamp(random_int($startTs, $endTs));
    }

    private function maxSecondsInDay(Carbon $date, Carbon $end): int
    {
        if ($date->isSameDay($end)) {
            return (int) $date->copy()->startOfDay()->diffInSeconds($end);
        }

        return 86399;
    }
}
