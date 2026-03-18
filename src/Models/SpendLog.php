<?php

namespace AgenticMorf\AiCostTracking\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use AgenticMorf\AiCostTracking\Database\Factories\SpendLogFactory;

class SpendLog extends Model
{
    use HasFactory;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory(): SpendLogFactory
    {
        return SpendLogFactory::new();
    }

    protected $table = 'ai_spend_logs';

    public const UPDATED_AT = null;

    protected $fillable = [
        'model',
        'spend',
        'prompt_tokens',
        'completion_tokens',
        'completion_tokens_details',
        'prompt_tokens_details',
        'user_id',
        'team_id',
        'group_id',
        'base_id',
        'conversation_id',
        'origin',
        'provider',
        'request_id',
        'event_type',
        'tags',
        'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'spend' => 'decimal:10',
            'prompt_tokens' => 'integer',
            'completion_tokens' => 'integer',
            'completion_tokens_details' => 'array',
            'prompt_tokens_details' => 'array',
            'tags' => 'array',
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model', User::class), 'user_id');
    }
}
