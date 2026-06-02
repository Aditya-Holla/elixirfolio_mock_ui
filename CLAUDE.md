# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

MyStockDNA is a stock portfolio analysis and optimization platform. It consists of:
- **api/** - Laravel 11 PHP backend with MariaDB and Redis
- **frontends/** - Nuxt 3 (Vue 3) frontend monorepo with pnpm workspaces
- **report-server/** - Nuxt 4 service using Puppeteer for PDF report generation

## Development Commands

### Docker (Primary development method)
```bash
docker compose up -d              # Start all services
docker compose down               # Stop all services
docker compose logs -f app        # View website frontend logs
docker compose logs -f api        # View API logs
```

### API (Laravel)
Commands run inside the `api` container:
```bash
docker compose exec api php artisan migrate          # Run migrations
docker compose exec api php artisan tinker           # Laravel REPL
docker compose exec api composer install             # Install dependencies
docker compose exec api ./vendor/bin/phpunit         # Run all tests
docker compose exec api ./vendor/bin/phpunit --filter=TestName  # Run specific test
docker compose exec api ./vendor/bin/pint            # Code formatting
```

### Frontends (Nuxt/Vue)
Run pnpm commands inside the `app` Docker container (not on the host) as the `cluebots` user. pnpm is at `/usr/lib/node_modules/corepack/shims/pnpm` inside the container:
```bash
docker compose exec -u cluebots app /usr/lib/node_modules/corepack/shims/pnpm --filter @mystockdna/website dev    # Run website dev server
docker compose exec -u cluebots app /usr/lib/node_modules/corepack/shims/pnpm --filter @mystockdna/admin dev      # Run admin dev server
docker compose exec -u cluebots app /usr/lib/node_modules/corepack/shims/pnpm --filter @mystockdna/website build  # Build website
docker compose exec -u cluebots app /usr/lib/node_modules/corepack/shims/pnpm --filter @mystockdna/website lint   # Lint website
docker compose exec -u cluebots app /usr/lib/node_modules/corepack/shims/pnpm --filter @mystockdna/website lint:fix  # Fix lint issues
docker compose exec -u cluebots app /usr/lib/node_modules/corepack/shims/pnpm install                             # Install all workspace dependencies
```

### Report Server
Run pnpm commands inside the `report-server` Docker container as the `cluebots` user:
```bash
docker compose exec -u cluebots report-server /usr/lib/node_modules/corepack/shims/pnpm install                      # Install dependencies (also installs Chrome for Puppeteer)
docker compose exec -u cluebots report-server /usr/lib/node_modules/corepack/shims/pnpm --filter @mystockdna/base dev    # Run report server
```

## Architecture

### Frontend Monorepo Structure (frontends/)
- **base/** - Shared Nuxt layer with:
  - Composables: `useApi`, `useAuth`, `useForm`, `useResourceCollection`
  - UI components via `@nuxt/ui`
  - State management with Pinia stores
  - TailwindCSS 4
- **website/** - Main customer-facing app (extends base)
- **admin/** - Admin dashboard (extends base)

Both `website` and `admin` extend the `base` layer via `extends: ['../base']` in their nuxt.config.ts.

### Auto-imports (frontends/)
Interfaces in `app/interfaces/` are auto-imported via Nuxt configuration. No need to manually import them in components or pages.

### API Structure (api/)
Standard Laravel 11 structure with:
- **app/Http/Controllers/** - Organized by domain (Darwin, Player, Subscription, etc.)
- **app/Models/** - Eloquent models
- **app/Services/** - Business logic services
- **app/Jobs/** - Queue jobs (uses Laravel Horizon)
- **routes/api.php** - API routes

### Report Server (report-server/)
Nuxt 4 application with Puppeteer for server-side PDF generation. Renders pages from the website and converts them to PDF via the `/render-pdf` endpoint.

### Key Services/Integrations
- External optimization APIs (OPTIMISER_URL, DARWIN_4_URL)
- AWS S3 for file storage
- Google OAuth for authentication
- Redis for caching and queues

## Code Style

- Frontend uses ESLint with stylistic rules enabled
- Backend uses Laravel Pint for PHP formatting
- TypeScript is used throughout frontends
- Vue components use Composition API with `<script setup>`
