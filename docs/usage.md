---
title: Usage
---

# Usage

## Routes

The package registers (with `web` and `auth` middleware):

- `GET /spend` — SpendTracker (named `spend.tracker`)
- `GET /spend/calculator` — PricingCalculator (named `spend.calculator`)

## Sidebar

Add a Spend nav item in your sidebar pointing to `route('spend.tracker')`.

## Real-time Updates

The package broadcasts `SpendLogged` when new spend is recorded. Use Laravel Reverb for real-time updates. Configure `config/ai-cost-tracking.broadcast_channel` if needed.

## SpendLog Model

SpendLog records include: model, spend, prompt_tokens, completion_tokens, user_id, team_id, group_id, base_id, conversation_id, origin, provider, event_type, tags, metadata.

## Suggested Packages

- livewire/flux — For SpendTracker and PricingCalculator UI
- laravel/reverb — For real-time spend updates
- keepsuit/laravel-opentelemetry — For tracing gateway calls
