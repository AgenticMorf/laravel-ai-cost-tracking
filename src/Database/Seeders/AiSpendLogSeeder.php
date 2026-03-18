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

class AiSpendLogSeeder extends Seeder
{
    public function run(): void
    {
        $userModel = config('auth.providers.users.model', User::class);
        $users = $userModel::query()->limit(5)->get();
        if ($users->isEmpty()) {
            $this->command?->warn('AiSpendLogSeeder: No users found. Skipping.');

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
        $start = $end->copy()->subDays(14);

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $this->createAgentLogs($date, $end, $users, $teams, $base, $groups);
            $this->createEmbeddingLogs($date, $end, $users, $teams, $base, $groups);
            $this->createNonChatEventLogs($date, $end, $users, $teams, $base, $groups);
            $this->createAnonymousAndQueueOriginLogs($date, $end, $users, $teams, $base);
        }
    }

    /**
     * @param  Collection<int, User>  $users
     * @param  Collection<int, Team>  $teams
     * @param  Collection<int, Group>  $groups
     */
    protected function createAgentLogs(
        Carbon $date,
        Carbon $end,
        Collection $users,
        Collection $teams,
        ?Base $base,
        Collection $groups
    ): void {
        $count = random_int(3, 8);
        for ($i = 0; $i < $count; $i++) {
            $user = $users->random();
            $team = $teams->isNotEmpty() ? $teams->random() : null;
            $group = $groups->isNotEmpty() ? $groups->random() : null;

            $log = SpendLog::factory()
                ->forUser($user)
                ->chat()
                ->create(['created_at' => $this->randomTimeInDay($date, $end)]);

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

    /**
     * @param  Collection<int, User>  $users
     * @param  Collection<int, Team>  $teams
     * @param  Collection<int, Group>  $groups
     */
    protected function createEmbeddingLogs(
        Carbon $date,
        Carbon $end,
        Collection $users,
        Collection $teams,
        ?Base $base,
        Collection $groups
    ): void {
        $count = random_int(1, 4);
        for ($i = 0; $i < $count; $i++) {
            $user = $users->random();
            $team = $teams->isNotEmpty() ? $teams->random() : null;
            $group = $groups->isNotEmpty() ? $groups->random() : null;

            $log = SpendLog::factory()
                ->forUser($user)
                ->embeddings()
                ->create(['created_at' => $this->randomTimeInDay($date, $end)]);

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

    /**
     * @param  Collection<int, User>  $users
     * @param  Collection<int, Team>  $teams
     * @param  Collection<int, Group>  $groups
     */
    protected function createNonChatEventLogs(
        Carbon $date,
        Carbon $end,
        Collection $users,
        Collection $teams,
        ?Base $base,
        Collection $groups
    ): void {
        $user = $users->random();
        $team = $teams->isNotEmpty() ? $teams->random() : null;
        $group = $groups->isNotEmpty() ? $groups->random() : null;

        $factories = [
            fn () => SpendLog::factory()->forUser($user)->imageGenerated(),
            fn () => SpendLog::factory()->forUser($user)->transcriptionGenerated(),
            fn () => SpendLog::factory()->forUser($user)->audioGenerated(),
            fn () => SpendLog::factory()->forUser($user)->reranked(),
        ];

        foreach ($factories as $factory) {
            $log = $factory()->create(['created_at' => $this->randomTimeInDay($date, $end)]);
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

    /**
     * @param  Collection<int, User>  $users
     * @param  Collection<int, Team>  $teams
     */
    protected function createAnonymousAndQueueOriginLogs(
        Carbon $date,
        Carbon $end,
        Collection $users,
        Collection $teams,
        ?Base $base
    ): void {
        $user = $users->random();
        $team = $teams->isNotEmpty() ? $teams->random() : null;

        SpendLog::factory()
            ->forUser($user)
            ->anonymousChat()
            ->create(['created_at' => $this->randomTimeInDay($date, $end)]);

        $queueOrigins = [
            fn () => SpendLog::factory()->forUser($user)->articleExtraction(),
            fn () => SpendLog::factory()->forUser($user)->mediaAltText(),
            fn () => SpendLog::factory()->forUser($user)->readingTime(),
        ];

        foreach ($queueOrigins as $factory) {
            $log = $factory()->create(['created_at' => $this->randomTimeInDay($date, $end)]);
            if ($team) {
                $log->update(['team_id' => $team->id]);
            }
            if ($base) {
                $log->update(['base_id' => $base->id]);
            }
        }
    }

    private function randomTimeInDay(Carbon $date, Carbon $end): Carbon
    {
        $maxSeconds = $date->isSameDay($end)
            ? (int) $date->copy()->startOfDay()->diffInSeconds($end)
            : 86399;

        return $date->copy()->addSeconds(random_int(0, max(0, $maxSeconds)))->min(Carbon::now());
    }
}
