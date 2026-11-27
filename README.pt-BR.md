# Analytics & BI / Laravel

[Read in English](./README.md)

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](./LICENSE) ![Free](https://img.shields.io/badge/price-free-brightgreen)

Plataforma de analytics de produto em Laravel 11 + Tailwind: site público e produto com visão geral (usuários ativos, sessões, conversão, receita) e seletor de período, construtor de funil que monta as etapas a partir dos eventos, matriz de retenção por coorte, catálogo de eventos com sparkline, segmentos com construtor de condições, relatórios agendados e alertas por métrica. Os KPIs saem das séries, então gráfico e número nunca divergem. i18n pt-BR/en/es, PWA, dark mode.

## Destaques

- Construtor de funil sobre os eventos
- Matriz de retenção por coorte
- Segmentos com construtor de condições
- Relatórios agendados e alertas
- i18n pt-BR/en/es, PWA, dark mode

## Telas em destaque

- Visão geral: KPIs e série por período
- Funil: Etapas e queda
- Coortes: Matriz de retenção
- Segmentos: Construtor de condições

## Stack

- Laravel 11
- PHP 8.2+
- Blade
- Alpine.js
- Tailwind CSS v4
- ApexCharts
- Vite

## Requisitos

- PHP 8.2 ou mais novo, com Composer
- Node.js 20 ou mais novo, com npm

## Como rodar

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
php artisan serve
```

Não precisa de banco de dados: os dados de exemplo ficam em classes PHP e o login é simulado por middleware.

Durante o desenvolvimento, use `npm run dev` no lugar de `npm run build` para ter hot reload dos assets.

Conta de demonstração:

- `analista@prisma.com` / `demo123`

## Estrutura do projeto

```
app/
├── Http/  Controllers, Middleware
├── Models/
├── Providers/
├── Support/
resources/  css/, js/, views/
routes/  console.php, web.php
```

## Outras tecnologias

Este template também existe em outras 4 tecnologias, com as mesmas telas e a mesma identidade visual. Todas são gratuitas:

- React 19: https://github.com/danilo62x/analytics-react
- Vue 3: https://github.com/danilo62x/analytics-vue3
- Angular 19: https://github.com/danilo62x/analytics-angular
- HTML estático: https://github.com/danilo62x/analytics-html

Mais templates gratuitos (painéis admin, sistemas por segmento e apps Flutter): https://github.com/danilo62x?tab=repositories

## Licença

[MIT](./LICENSE), copyright 2026 Danilo Quinelato.
