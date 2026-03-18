<?php

namespace AgenticMorf\AiCostTracking\Database\Seeders;

use App\Models\Base;
use App\Models\Group;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use AgenticMorf\AiCostTracking\Models\SpendLog;

class SpendLogChatHistorySeeder extends Seeder
{
    public function run(): void
    {
        $userModel = config('auth.providers.users.model', User::class);
        $users = $userModel::query()->limit(5)->get();
        if ($users->isEmpty()) {
            $this->command?->warn('SpendLogChatHistorySeeder: No users found. Skipping.');

            return;
        }

        $teamModel = config('teams.models.team');
        $teams = $teamModel && class_exists($teamModel)
            ? $teamModel::query()->limit(3)->get()
            : collect();

        $base = Base::query()->first();
        $groups = $teams->isNotEmpty() && class_exists(Group::class)
            ? Group::query()->whereIn('team_id', $teams->pluck('id'))->limit(5)->get()
            : collect();

        $end = Carbon::now();
        $start = $end->copy()->subDays(7);

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $sessionCount = random_int(2, 5);
            for ($s = 0; $s < $sessionCount; $s++) {
                $this->createSession($date, $end, $users, $teams, $base, $groups);
            }
        }
    }

    /**
     * @param  Collection<int, User>  $users
     * @param  Collection<int, Team>  $teams
     * @param  Collection<int, Group>  $groups
     */
    protected function createSession(
        Carbon $date,
        Carbon $end,
        Collection $users,
        Collection $teams,
        ?Base $base,
        Collection $groups
    ): void {
        $messageCount = random_int(3, 8);
        $maxSessionSeconds = $date->isSameDay($end)
            ? (int) $date->copy()->startOfDay()->diffInSeconds($end)
            : 86399;
        $maxMessageOffset = ($messageCount - 1) * 90;
        $maxBaseSeconds = max(0, $maxSessionSeconds - $maxMessageOffset);
        $baseTime = $date->copy()->addSeconds(random_int(0, $maxBaseSeconds));

        $user = $users->random();
        $team = $teams->isNotEmpty() ? $teams->random() : null;
        $group = $groups->isNotEmpty() ? $groups->random() : null;

        for ($m = 0; $m < $messageCount; $m++) {
            $createdAt = $baseTime->copy()->addSeconds($m * random_int(15, 90))->min(Carbon::now());

            $log = SpendLog::factory()
                ->forUser($user)
                ->chat()
                ->create([
                    'created_at' => $createdAt,
                    'metadata' => [
                        'session_day' => $date->format('Y-m-d'),
                        'message_index' => $m,
                    ],
                ]);

            if ($team) {
                $log->update(['team_id' => $team->id]);
            }
            if ($base) {
                $log->update(['base_id' => $base->id]);
            }
            if ($group) {
                $log->update(['group_id' => $group->id]);
            }
        }
    }
}
