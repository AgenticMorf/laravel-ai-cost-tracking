---
title: Installation
---

# Installation

## Requirements

- PHP ^8.2
- Laravel ^11.0 or ^12.0
- laravel/ai ^0.2
- agenticmorf/laravel-ai-model-manager

## Composer

```bash
composer require agenticmorf/laravel-ai-cost-tracking
```

[Packagist](https://packagist.org/packages/agenticmorf/laravel-ai-cost-tracking)

## Migration

```bash
php artisan migrate
```

The package creates the `ai_spend_logs` table.
