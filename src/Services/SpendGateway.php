<?php

namespace AgenticMorf\AiCostTracking\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use AgenticMorf\AiCostTracking\Models\SpendLog;

class SpendGateway
{
    public static function fromConfig(): self
    {
        return new self;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function getLogs(Carbon $startDate, Carbon $endDate, array $filters = []): array
    {
        $query = SpendLog::query()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderByDesc('created_at');

        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        if (! empty($filters['team_id'])) {
            $query->where('team_id', $filters['team_id']);
        }
        if (! empty($filters['model'])) {
            $query->where('model', $filters['model']);
        }
        if (! empty($filters['event_type'])) {
            $query->where('event_type', $filters['event_type']);
        }

        $limit = (int) ($filters['limit'] ?? 100);
        $logs = $query->limit($limit)->get();

        return $logs->map(fn (SpendLog $log) => $this->logToArray($log))->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getReport(string $groupBy, Carbon $startDate, Carbon $endDate): array
    {
        $column = match ($groupBy) {
            'team' => 'team_id',
            'user' => 'user_id',
            'model' => 'model',
            default => 'model',
        };

        return SpendLog::query()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select($column, DB::raw('SUM(spend) as total_spend'), DB::raw('COUNT(*) as count'))
            ->groupBy($column)
            ->orderByDesc('total_spend')
            ->get()
            ->map(fn ($row) => [
                'group' => $row->{$column},
                'total_spend' => (float) $row->total_spend,
                'count' => (int) $row->count,
            ])
            ->all();
    }

    /**
     * @return array<int, array{date: string, spend: float, count: int}>
     */
    public function getDailyActivity(?string $userId, Carbon $startDate, Carbon $endDate): array
    {
        $query = SpendLog::query()
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('SUM(spend) as spend'), DB::raw('COUNT(*) as count'))
            ->groupBy(DB::raw('DATE(created_at)'));

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        return $query->orderBy('date')
            ->get()
            ->map(fn ($row) => [
                'date' => $row->date,
                'spend' => (float) $row->spend,
                'count' => (int) $row->count,
            ])
            ->all();
    }

    /**
     * @return array{chart_data: array<int, array<string, float|string>>, chart_series: array<int, array{field: string, label: string, line: string, indicator: string}>}
     */
    public function getChartData(string $range, string $groupBy = 'model'): array
    {
        [$start, $end] = $this->resolveDateRange($range);

        $column = match ($groupBy) {
            'team' => 'team_id',
            'user' => 'user_id',
            'model' => 'model',
            default => 'model',
        };

        $rows = SpendLog::query()
            ->whereBetween('created_at', [$start, $end])
            ->select(DB::raw('DATE(created_at) as date'), $column, DB::raw('SUM(spend) as spend'))
            ->groupBy(DB::raw('DATE(created_at)'), $column)
            ->orderBy('date')
            ->get();

        $chartData = [];
        $seriesByGroup = [];

        foreach ($rows as $row) {
            $date = $row->date;
            $group = $row->{$column} ?? 'unknown';
            $spend = (float) $row->spend;

            if (! isset($chartData[$date])) {
                $chartData[$date] = ['date' => $date];
            }
            $field = $this->sanitizeFieldName($group);
            $chartData[$date][$field] = $spend;
            $seriesByGroup[$field] = $group;
        }

        $chartData = array_values($chartData);
        usort($chartData, static fn (array $a, array $b) => strcmp((string) $a['date'], (string) $b['date']));

        // Ensure every data point has every series field (flux chart requires this)
        $allFields = array_keys($seriesByGroup);
        foreach ($chartData as &$point) {
            foreach ($allFields as $field) {
                $point[$field] ??= 0;
            }
        }
        unset($point);

        // Flux chart requires at least 2 data points; add synthetic preceding point when needed
        if (count($chartData) === 1 && count($allFields) > 0) {
            $firstDate = Carbon::parse($chartData[0]['date']);
            $synthetic = ['date' => $firstDate->copy()->subDay()->format('Y-m-d')];
            foreach ($allFields as $field) {
                $synthetic[$field] = 0;
            }
            array_unshift($chartData, $synthetic);
        }

        $colors = [
            ['line' => 'text-blue-500 dark:text-blue-400', 'indicator' => 'bg-blue-500'],
            ['line' => 'text-red-500 dark:text-red-400', 'indicator' => 'bg-red-500'],
            ['line' => 'text-green-500 dark:text-green-400', 'indicator' => 'bg-green-500'],
            ['line' => 'text-amber-500 dark:text-amber-400', 'indicator' => 'bg-amber-500'],
            ['line' => 'text-purple-500 dark:text-purple-400', 'indicator' => 'bg-purple-500'],
        ];

        $chartSeries = [];
        $index = 0;
        foreach ($seriesByGroup as $field => $label) {
            $c = $colors[$index % count($colors)];
            $chartSeries[] = [
                'field' => $field,
                'label' => $label,
                'line' => $c['line'],
                'indicator' => $c['indicator'],
            ];
            $index++;
        }

        return [
            'chart_data' => $chartData,
            'chart_series' => $chartSeries,
        ];
    }

    public function resetSpend(?string $scope = null): int
    {
        $query = SpendLog::query();
        if ($scope === 'user' && auth()->check()) {
            $query->where('user_id', auth()->id());
        } elseif ($scope === 'team' && session('current_team_id')) {
            $query->where('team_id', session('current_team_id'));
        }

        return $query->delete();
    }

    /**
     * @return array{Carbon, Carbon}
     */
    protected function resolveDateRange(string $range): array
    {
        $end = Carbon::now();
        $start = match ($range) {
            '7d' => $end->copy()->subDays(7),
            '30d' => $end->copy()->subDays(30),
            '90d' => $end->copy()->subDays(90),
            default => $end->copy()->subDays(7),
        };

        return [$start, $end];
    }

    protected function sanitizeFieldName(string $name): string
    {
        return trim((string) preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower($name)), '_') ?: 'unknown';
    }

    /**
     * @return array<string, mixed>
     */
    protected function logToArray(SpendLog $log): array
    {
        return [
            'id' => $log->id,
            'model' => $log->model,
            'spend' => (float) $log->spend,
            'prompt_tokens' => $log->prompt_tokens,
            'completion_tokens' => $log->completion_tokens,
            'user_id' => $log->user_id,
            'team_id' => $log->team_id,
            'event_type' => $log->event_type,
            'created_at' => $log->created_at?->toIso8601String(),
        ];
    }
}
