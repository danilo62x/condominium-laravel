# Condomínio / Laravel

[Read in English](./README.md)

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](./LICENSE) ![Free](https://img.shields.io/badge/price-free-brightgreen)

Gestão de condomínio em Laravel 11 + Tailwind: página pública com áreas comuns, avisos e documentos abertos; administração com unidades e frações ideais, geração da cota do mês por rateio da fração — a soma das cotas fecha com a despesa e a tela mostra a conferência —, juros de atraso calculados com a memória à vista, reserva de área comum que recusa conflito dizendo com qual reserva bate, assembleia com voto ponderado pela fração em que unidade inadimplente não vota e a ata só sai com quórum, ocorrências com prazo por prioridade, e prestação de contas comparada com o previsto. i18n pt-BR/en/es, PWA, dark mode.

## Destaques

- Cota rateada pela fração ideal, com conferência
- Juros de atraso calculados, não gravados
- Assembleia com voto ponderado e quórum
- Reserva que recusa conflito de horário
- i18n pt-BR/en/es, PWA, dark mode

## Telas em destaque

- Cotas: Rateio e inadimplência
- Assembleia: Voto ponderado e quórum
- Reservas: Calendário e conflito
- Prestação: Receita × despesa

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

- `sindico@portaria.com` / `demo123`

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

- React 19: https://github.com/danilo62x/condominium-react
- Vue 3: https://github.com/danilo62x/condominium-vue3
- Angular 19: https://github.com/danilo62x/condominium-angular
- HTML estático: https://github.com/danilo62x/condominium-html

Mais templates gratuitos (painéis admin, sistemas por segmento e apps Flutter): https://github.com/danilo62x?tab=repositories

## Licença

[MIT](./LICENSE), copyright 2026 Danilo Quinelato.
