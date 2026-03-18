<section class="w-full" x-data x-init="
    if (typeof window.Echo !== 'undefined') {
        window.Echo.channel('{{ config('ai-cost-tracking.broadcast_channel', 'global.spend.updated') }}')
            .listen('.spend.logged', () => { $wire.refreshData(); });
    }
">
    <div class="flex min-h-0 flex-col gap-6">
        <flux:card>
            <flux:heading size="lg">{{ __('AI Spend Overview') }}</flux:heading>
            <flux:subheading>{{ __('Track costs from Laravel AI (agents, embeddings)') }}</flux:subheading>
            <div class="mt-4 flex flex-wrap items-end gap-4">
                <flux:select wire:model.live="dateRange" label="{{ __('Range') }}" class="w-36">
                    <option value="7d">7 days</option>
                    <option value="30d">30 days</option>
                    <option value="90d">90 days</option>
                </flux:select>
                <flux:select wire:model.live="groupBy" label="{{ __('Group by') }}" class="w-36">
                    <option value="model">Model</option>
                    <option value="user">User</option>
                    <option value="team">Team</option>
                </flux:select>
                <flux:button
                    wire:click="togglePolling"
                    variant="{{ $polling ? 'primary' : 'ghost' }}"
                    icon="refresh-cw"
                    square
                    class="shrink-0 self-end"
                    aria-label="{{ $polling ? __('Pause auto-refresh') : __('Auto-refresh') }}"
                />
                <flux:button wire:click="refreshData" variant="primary" class="shrink-0 self-end">{{ __('Refresh') }}</flux:button>
                <flux:link href="{{ route('spend.calculator') }}" wire:navigate variant="ghost" class="shrink-0 self-end">{{ __('Calculator') }}</flux:link>
            </div>
        </flux:card>

        <flux:card>
            <flux:heading>{{ __('Total Spend') }}</flux:heading>
            <flux:subheading>{{ __('Period: ') }}{{ $startDate }} – {{ $endDate }}</flux:subheading>
            <p class="mt-2 text-2xl font-semibold">${{ number_format($totalSpend, 6) }}</p>
        </flux:card>

        @if(count($chartData) > 0 && count($chartSeries) > 0)
            <div @if($polling) wire:poll.{{ config('ai-cost-tracking.poll_interval', 30) }}s="refreshData" @endif>
                <flux:card>
                    <flux:heading size="lg">{{ __('Spend Over Time') }}</flux:heading>
                    <flux:chart :value="$chartData" class="mt-4">
                        <flux:chart.viewport class="aspect-[12/1]">
                            <flux:chart.svg>
                                @foreach($chartSeries as $series)
                                    <flux:chart.line field="{{ $series['field'] }}" class="{{ $series['line'] }}" curve="none" />
                                @endforeach
                                <flux:chart.axis axis="x" field="date" tick-count="8">
                                    <flux:chart.axis.line />
                                    <flux:chart.axis.tick />
                                </flux:chart.axis>
                                <flux:chart.axis axis="y">
                                    <flux:chart.axis.grid />
                                    <flux:chart.axis.tick />
                                </flux:chart.axis>
                                <flux:chart.cursor />
                            </flux:chart.svg>
                        </flux:chart.viewport>
                        <flux:chart.tooltip>
                            <flux:chart.tooltip.heading field="date" />
                            @foreach($chartSeries as $series)
                                <flux:chart.tooltip.value field="{{ $series['field'] }}" label="{{ $series['label'] }}" />
                            @endforeach
                        </flux:chart.tooltip>
                        <div class="flex flex-wrap justify-center gap-4 pt-4">
                            @foreach($chartSeries as $series)
                                <flux:chart.legend label="{{ $series['label'] }}">
                                    <flux:chart.legend.indicator class="{{ $series['indicator'] }}" />
                                </flux:chart.legend>
                            @endforeach
                        </div>
                    </flux:chart>
                </flux:card>
            </div>
        @endif

        @if($error)
            <flux:card class="border-red-500 dark:border-red-600">
                <flux:heading size="sm" class="text-red-600 dark:text-red-400">{{ __('Error') }}</flux:heading>
                <p class="mt-2 font-mono text-sm text-red-700 dark:text-red-300">{{ $error }}</p>
            </flux:card>
        @endif

        <flux:card>
            <flux:heading size="lg">{{ __('Report by ') }}{{ ucfirst($groupBy) }}</flux:heading>
            <flux:table class="mt-4">
                <flux:table.columns>
                    <flux:table.column>{{ ucfirst($groupBy) }}</flux:table.column>
                    <flux:table.column>{{ __('Total Spend') }}</flux:table.column>
                    <flux:table.column>{{ __('Requests') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($report as $row)
                        <flux:table.row>
                            <flux:table.cell>{{ $row['group'] ?? '-' }}</flux:table.cell>
                            <flux:table.cell>${{ number_format($row['total_spend'] ?? 0, 6) }}</flux:table.cell>
                            <flux:table.cell>{{ $row['count'] ?? 0 }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="3" class="text-center text-zinc-500 dark:text-zinc-400">{{ __('No spend data') }}</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>

        <flux:card>
            <flux:heading size="lg">{{ __('Recent Spend Logs') }}</flux:heading>
            <flux:table class="mt-4">
                <flux:table.columns>
                    <flux:table.column>{{ __('Date') }}</flux:table.column>
                    <flux:table.column>{{ __('Model') }}</flux:table.column>
                    <flux:table.column>{{ __('Spend') }}</flux:table.column>
                    <flux:table.column>{{ __('Tokens') }}</flux:table.column>
                    <flux:table.column>{{ __('Type') }}</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($logs as $log)
                        <flux:table.row>
                            <flux:table.cell class="text-sm">{{ $log['created_at'] ?? '-' }}</flux:table.cell>
                            <flux:table.cell class="font-mono text-xs">{{ $log['model'] ?? '-' }}</flux:table.cell>
                            <flux:table.cell>${{ number_format($log['spend'] ?? 0, 6) }}</flux:table.cell>
                            <flux:table.cell>{{ ($log['prompt_tokens'] ?? 0) + ($log['completion_tokens'] ?? 0) }}</flux:table.cell>
                            <flux:table.cell>{{ $log['event_type'] ?? '-' }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="text-center text-zinc-500 dark:text-zinc-400">{{ __('No logs') }}</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>
    </div>
</section>
