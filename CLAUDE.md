# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**Cartify (Menu SaaS v1.0)** — Laravel 12 monolith for restaurant SaaS. Provides digital menus, table/order management, kitchen operations, payments, reporting, and multi-branch support. Stack: PHP 8.2+, Laravel 12, Livewire 3, Tailwind CSS, Vite, Laravel Reverb (WebSocket), SQLite (dev) / PostgreSQL (prod).

## Commands

```bash
# Initial setup
composer run-script setup

# Start all dev services concurrently (PHP server, Reverb, queue, logs, Vite)
composer run-script dev

# Run tests (clears config cache, then PHPUnit)
composer run-script test

# Run a single test file or method
php artisan test --filter TestClassName
php artisan test tests/Feature/SomeTest.php

# Code style (Laravel Pint)
php artisan pint

# Frontend
npm run dev      # Vite dev server
npm run build    # Production build

# Artisan utilities
php artisan migrate
php artisan reverb:start   # WebSocket server (port 8080)
php artisan queue:listen   # Process background jobs
php artisan pail           # Stream logs
```

## Architecture

### Layer Structure

1. **HTTP Layer** (`app/Http/Controllers/`, `app/Http/Middleware/`, `app/Http/Requests/`) — Route handlers, middleware, and form request validation.
2. **Domain Layer** (`app/Models/`, `app/Services/`, `app/Events/`, `app/Listeners/`) — Eloquent models, business logic, and WebSocket events.
3. **UI Layer** (`app/Livewire/`, `resources/views/`) — Livewire components for interactive panels; feature-organized Blade templates (`admin/`, `menu/`, `orders/`, `kitchen/`, `payments/`, `waiter/`, `reports/`).
4. **Persistence** (`database/migrations/`, `database/seeders/`) — 47 migrations. All three (session, queue, cache) stored in the database.

### Two-Axis Authorization Model

Every protected action is guarded by **both** axes:

| Axis | Where | What it controls |
|---|---|---|
| **Plan level** (`User.access_level`) | `feature:*` middleware | Which features the subscriber can use |
| **Operational role** (`RestaurantStaffAssignment`) | `restaurant.role:*` middleware | What staff can do per restaurant |

**Plan constants** (on `User`): `ACCESS_LEVEL_SYSTEM_ADMIN`, `ACCESS_LEVEL_CORE`, `ACCESS_LEVEL_BASIC`, `ACCESS_LEVEL_PROFESSIONAL`, `ACCESS_LEVEL_COMPLETE`, `ACCESS_LEVEL_MULTI_RESTAURANT_OWNER`.

**Operational roles**: `owner`, `manager`, `waiter`, `cashier`, `kitchen`.

Never bypass either axis. `RestaurantStaffAssignment` is a critical security boundary — staff from one owner must never access another owner's restaurants.

### Key Services

- `OrderEditingService` — all order CRUD and state transitions.
- `OrderPricingService` — pricing, discounts, and promotions.
- `ProductInventoryService` — product availability.

All order mutations must go through Order model methods or these services. Do not manipulate order state directly from controllers or Livewire components.

### Real-Time Updates

Events `RestaurantOrdersUpdated` and `RestaurantTablesUpdated` are fired after relevant mutations and broadcast via Laravel Reverb (WebSocket) to connected clients. Livewire components listen for these and must re-sync their active restaurant context when the session's `active_restaurant_id` changes.

### Multi-Restaurant Context

Active restaurant is stored in session (`active_restaurant_id`). A single `owner` can manage multiple restaurants when `FEATURE_MULTI_BRANCH` is enabled. All queries must respect this isolation — avoid cross-owner data leakage, especially in reports and staff management.

### Audit Trail

Register all payment and order state actions in `OrderActionLog`. Do not skip this for any action that modifies an order's financial state.

### Public Menu

Accessible at `/m/{restaurant:slug}` (QR-code or direct link) — unauthenticated route. Orders are submitted via form, then managed by authenticated staff through Livewire panels.

## Documentation

Detailed architectural and domain docs live in `docs/`:
- `docs/SISTEMA_V1_0_TECNICO_INTERNO.md` — internal tech guide (primary reference)
- `docs/MATRIZ_PERMISOS_V1_0.md` — full permission matrix by role
- `docs/database.md` — database schema reference
