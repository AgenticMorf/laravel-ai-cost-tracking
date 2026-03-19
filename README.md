# agenticmorf/laravel-ai-cost-tracking

Documentation is available on [GitHub Pages](https://agenticmorf.github.io/laravel-ai-cost-tracking/).

AI cost tracking for laravel/ai with LiteLLM parity and FluxUI spend dashboard.

## Requirements

- PHP ^8.2
- Laravel ^11.0 or ^12.0
- laravel/ai ^0.2
- agenticmorf/laravel-ai-model-manager

## Installation

```bash
composer require agenticmorf/laravel-ai-cost-tracking
```

## Configuration

Publish the config:

```bash
php artisan vendor:publish --tag=ai-cost-tracking-config
```

## Routes

With default config, these routes are registered (with `web` and `auth` middleware):

- `GET /spend` — Spend tracker
- `GET /spend/calculator` — Pricing calculator

## License

MIT
