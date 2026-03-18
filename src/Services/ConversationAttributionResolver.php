<?php

namespace AgenticMorf\AiCostTracking\Services;

use App\Models\Group;
use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ConversationAttributionResolver
{
    /**
     * Resolve user_id, team_id, group_id, base_id from conversation (DB lookup).
     * Conversation is the source of truth; no session.
     *
     * @return array{user_id: string|null, team_id: string|null, group_id: string|null, base_id: string|null}
     */
    public function resolve(string $conversationId): array
    {
        $result = [
            'user_id' => null,
            'team_id' => null,
            'group_id' => null,
            'base_id' => null,
        ];

        $conversation = DB::table('agent_conversations')
            ->where('id', $conversationId)
            ->first();

        if (! $conversation) {
            return $result;
        }

        $result['user_id'] = $conversation->user_id ? (string) $conversation->user_id : null;

        $teamClass = config('teams.models.team') ?? Team::class;
        $groupClass = config('teams.models.group') ?? Group::class;

        if (Schema::hasTable('conversation_bases')) {
            $primaryBase = DB::table('conversation_bases')
                ->where('conversation_id', $conversationId)
                ->orderBy('created_at')
                ->first();

            if ($primaryBase) {
                $result['base_id'] = (string) $primaryBase->base_id;

                $base = DB::table('bases')->where('id', $primaryBase->base_id)->first();
                if ($base && $base->team_id) {
                    $result['team_id'] = (string) $base->team_id;
                }
            }
        }

        if (Schema::hasTable('conversation_shares')) {
            if ($result['team_id'] === null) {
                $teamShare = DB::table('conversation_shares')
                    ->where('conversation_id', $conversationId)
                    ->where('shareable_type', $teamClass)
                    ->orderBy('created_at')
                    ->first();
                if ($teamShare) {
                    $result['team_id'] = (string) $teamShare->shareable_id;
                }
            }

            $groupShare = DB::table('conversation_shares')
                ->where('conversation_id', $conversationId)
                ->where('shareable_type', $groupClass)
                ->orderBy('created_at')
                ->first();
            if ($groupShare) {
                $result['group_id'] = (string) $groupShare->shareable_id;
            }
        }

        return $result;
    }
}
