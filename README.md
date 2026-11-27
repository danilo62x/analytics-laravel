# Product Analytics & BI / Laravel

[Leia em português](./README.pt-BR.md)

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](./LICENSE) ![Free](https://img.shields.io/badge/price-free-brightgreen)

A product analytics platform: public site plus the product itself, with an overview (active users, sessions, conversion, revenue) and a period picker, a funnel builder that assembles steps from events, a cohort retention matrix, an event catalog with sparklines, segments with a condition builder, dashboards and reports.

Everything runs on mock data, so no backend, external API or service is needed.

## Highlights

- Internationalisation in Portuguese (pt-BR), English and Spanish
- Installable PWA
- Light and dark themes
- Responsive layout from phone to desktop
- Mock data in Portuguese (Brazil), easy to replace with a real API

## Tech stack

- Laravel 11
- PHP 8.2+
- Blade
- Alpine.js
- Tailwind CSS v4
- ApexCharts
- Vite

## Requirements

- PHP 8.2 or newer with Composer
- Node.js 20 or newer and npm

## Getting started

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
php artisan serve
```

No database is required: the seed data lives in PHP classes and the login is simulated by middleware.

Use `npm run dev` instead of `npm run build` while editing, to get hot reload of the assets.

Demo account:

- `analista@prisma.com` / `demo123`

## Project structure

```
app/
├── Http/  Controllers, Middleware
├── Models/
├── Providers/
├── Support/
resources/  css/, js/, views/
routes/  console.php, web.php
```

## Other stacks

This template also exists in 4 other stacks, with the same screens and visual identity. All of them are free:

- React 19: https://github.com/danilo62x/analytics-react
- Vue 3: https://github.com/danilo62x/analytics-vue3
- Angular 19: https://github.com/danilo62x/analytics-angular
- Static HTML: https://github.com/danilo62x/analytics-html

More free templates (admin dashboards, vertical systems and Flutter apps): https://github.com/danilo62x?tab=repositories

## License

[MIT](./LICENSE), copyright 2026 Danilo Quinelato.
