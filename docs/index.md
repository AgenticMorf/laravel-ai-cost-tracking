---
title: Laravel AI Cost Tracking
---

# Laravel AI Cost Tracking

AI cost tracking for laravel/ai with LiteLLM parity and FluxUI spend dashboard.

## Features

- Listens to laravel/ai events (AgentPrompted, AgentStreamed, EmbeddingsGenerated, ImageGenerated, TranscriptionGenerated, AudioGenerated, Reranked)
- SpendLog model with per-user, per-conversation, per-base attribution
- Pricing aligned with LiteLLM model pricing
- SpendTracker Livewire component for spend overview
- PricingCalculator Livewire component for cost estimation
- SpendLogged broadcasts for real-time updates (Reverb)

## Quick Links

- [agenticmorf/laravel-ai-cost-tracking on Packagist](https://packagist.org/packages/agenticmorf/laravel-ai-cost-tracking)
- [Installation](installation)
- [Configuration](configuration)
- [Usage](usage)
