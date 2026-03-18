<section class="w-full">
    <div class="flex min-h-0 flex-col gap-6">
        <flux:card>
            <flux:heading size="lg">{{ __('AI Pricing Calculator') }}</flux:heading>
            <flux:subheading>{{ __('Estimate costs for model usage') }}</flux:subheading>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <flux:input wire:model.live="model" label="{{ __('Model') }}" placeholder="gpt-4o" />
                <flux:input wire:model.live="inputTokens" type="number" label="{{ __('Input tokens') }}" />
                <flux:input wire:model.live="outputTokens" type="number" label="{{ __('Output tokens') }}" />
                <flux:input wire:model.live="requestsPerMonth" type="number" label="{{ __('Requests/month') }}" />
            </div>
            <div class="mt-4 flex gap-4">
                <flux:button wire:click="calculate" variant="primary">{{ __('Calculate') }}</flux:button>
            </div>
        </flux:card>

        <flux:card>
            <flux:heading>{{ __('Estimate') }}</flux:heading>
            <p class="mt-2 text-lg">${{ number_format($estimatedCost, 6) }} {{ __('per request') }}</p>
            <p class="mt-1 text-lg font-semibold">${{ number_format($monthlyProjection, 2) }} {{ __('projected monthly') }}</p>
        </flux:card>
    </div>
</section>
