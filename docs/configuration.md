---
title: Configuration
---

# Configuration

Publish the config:

```bash
php artisan vendor:publish --tag=ai-cost-tracking-config
```

Edit `config/ai-cost-tracking.php`:

- **enabled** — Enable cost tracking (env: `AI_COST_TRACKING_ENABLED`, default: true)
- **pricing_file** — Custom pricing JSON path (env: `AI_COST_TRACKING_PRICING_FILE`)
- **broadcast_channel** — Channel for SpendLogged broadcasts (env: `AI_COST_TRACKING_BROADCAST_CHANNEL`, default: `global.spend.updated`)
- **user_resolver** — Closure returning the current user ID for attribution
- **layout** — Livewire layout for SpendTracker and PricingCalculator
- **middleware** — Route middleware (default: `web`, `auth`)
- **route_prefix** — URL prefix (default: `spend`)
- **route_name_prefix** — Route name prefix (default: `spend.`)
- **poll_interval** — SpendTracker poll interval in seconds (env: `AI_COST_TRACKING_POLL_INTERVAL`, default: 30)
