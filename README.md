# Bloom — Multi-Tenant Fundraising SaaS

A production-grade, multi-tenant fundraising / donation platform boilerplate. Each
organization (tenant) gets its own isolated database, subdomain (or custom domain),
branded public site, donation pages, donor CRM, and analytics — all managed from a
per-tenant admin, with a super-admin platform panel on top.

> **Bloom** is a placeholder brand name — find-and-replace it with your own.

Built with **Laravel 13 · PHP 8.4 · Inertia v3 · React 19 · Tailwind v4**.

---

## Features

**Fundraising**
- Campaigns — rich editor, cover image, story, FAQ, updates timeline, goals & deadlines, scheduled publishing, cloning
- Donations — one-time & recurring (weekly/monthly/yearly), multi-step branded checkout, cover-the-fee, anonymous & tribute gifts
- Donor CRM — tags, saved segments, import/export, activity timeline, major/recurring auto-flags
- Recurring engine — dunning/retries, magic-link donor portal, admin management
- Receipts & reports — PDF tax receipts, emailed receipts, date-range reports, CSV export
- Analytics — trends, top campaigns, channels, UTM-attributed conversion tracking
- Embeddable widgets — one-line iframe / JS donation cards for any site

**Payments** — Stripe Connect · Stripe API keys · PayPal (REST) · offline/manual pledges — a per-tenant, toggleable provider list.

**Public tenant site** — branded home page, campaign list & detail pages, post-donation thank-you page with receipt download, advanced **SEO** (meta, Open Graph, JSON-LD) and **AEO** (`FAQPage` structured data, `llms.txt`, `sitemap.xml`), and admin-side customization of all of it.

**Onboarding** — business-discovery wizard, branding studio (logo/colours/fonts/dark mode with live preview), custom-domain connect (DNS + verification), payment connect, "Workspace Ready" success checklist, and a guided dashboard tour.

**Workspace** — org settings, branding, custom domain, email notifications (editable templates + live preview), team members & roles, billing (Stripe/Paddle subscriptions).

**Platform (super-admin)** — tenant management + full onboarding drill-down, plans, coupons, taxes, invoice/payment ledger, audit logs, feature flags & usage, API keys, webhooks, support, global settings, system health.

---

## Tech stack

| Layer | Tech |
| --- | --- |
| Backend | Laravel 13, PHP 8.4 |
| Multi-tenancy | [stancl/tenancy](https://tenancyforlaravel.com) v3 — database-per-tenant, subdomain/domain identification |
| Frontend | Inertia.js v3 + React 19, TypeScript, Vite (Rolldown) |
| Styling | Tailwind CSS v4 |
| Billing | Laravel Cashier (Stripe) + Cashier Paddle |
| Auth | Laravel Fortify (2FA, passkeys) |
| Permissions | spatie/laravel-permission (per tenant) |
| Typed routes | Laravel Wayfinder |
| PDF | barryvdh/laravel-dompdf |
| Testing / QA | PHPUnit, Larastan (L7), Pint, ESLint, Prettier |

---

## Quick start (Docker)

The fastest way to get running — no local PHP/Node needed.

```bash
docker compose up --build
```

Then open:

| URL | What |
| --- | --- |
| http://localhost:8000 | Marketing site + super-admin panel (`/admin`) |
| http://acme.localhost:8000 | A seeded demo tenant workspace |

`*.localhost` resolves to `127.0.0.1` automatically in modern browsers, so the seeded
tenants work out of the box. Reset everything with `docker compose down -v`.

See [Docker & deployment](#docker--deployment) for details.

---

## Local development

**Requirements:** PHP 8.4, Composer, Node 22+, SQLite.

```bash
# 1. Install dependencies, create .env, generate key, migrate, build assets
composer setup

# 2. Seed demo data (super admin + 3 demo tenants)
php artisan db:seed

# 3. Run the app (serves PHP + Vite + queue + logs together)
composer dev
```

`composer dev` starts the Laravel server, the Vite dev server, the queue worker, and
log tailing concurrently. The app is served at **http://localhost:8000**.

> **Tenant subdomains:** the seeded tenants live at `http://acme.localhost:8000`,
> `http://globex.localhost:8000`, `http://initech.localhost:8000`. No hosts-file
> changes needed — browsers route `*.localhost` to loopback.

### Demo credentials

All seeded accounts use the password **`password`**.

| Role | Where | Email |
| --- | --- | --- |
| Super admin | `localhost:8000/admin` | `admin@example.com` |
| Tenant owner (Acme) | `acme.localhost:8000` | `alice@acme.test` |
| Tenant admin (Acme) | `acme.localhost:8000` | `bob@acme.test` |
| Tenant member (Acme) | `acme.localhost:8000` | `carol@acme.test` |

---

## Architecture

**Central vs. tenant.** The central domain (`localhost` / your apex) serves the
marketing site, workspace sign-up, and the super-admin panel. Every tenant subdomain
or connected custom domain serves that organization's app + public site. Routing is
**not** domain-constrained — central vs. tenant is decided in PHP by tenancy context
(see `app/Http/Controllers/HomeController.php`), which keeps generated URLs
same-origin during local development.

**Database-per-tenant.** Each tenant has its own database (`database/tenant<uuid>.sqlite`
in dev; switch to MySQL/Postgres for production). The central database holds tenants,
plans, and platform data. Tenant identification runs on every request via
`InitializeTenancyByDomainOrSubdomain` — subdomains resolve by label, custom domains
by FQDN.

**Routes**
- `routes/web.php` — central + host-aware entry points (`/`, `/dashboard`, `/sitemap.xml`, `/llms.txt`)
- `routes/tenant.php` — tenant-only paths (public donation pages, workspace admin), guarded by `PreventAccessFromCentralDomains`

**Tenant customization** lives in the tenant `data` JSON column (branding, SEO/AEO,
email settings, onboarding answers) — no migration needed to add a field. Tenant
media (campaign/branding/blog uploads) is served from shared public `/storage` disks
so it resolves on any host.

**Tenant migrations** live in `database/migrations/tenant/` and run with
`php artisan tenants:migrate` (separate from the central `php artisan migrate`).

---

## Testing & code quality

```bash
php artisan test              # full PHPUnit suite
vendor/bin/pint --test        # PHP code style (Laravel Pint)
php -d memory_limit=1G vendor/bin/phpstan analyse   # static analysis (Larastan L7)

npm run build                 # production build (also compiles typed routes)
npm run lint:check            # ESLint
npm run types:check           # tsc --noEmit
npm run format:check          # Prettier
```

The PHP suite (**~350 tests**), Pint, and PHPStan are all green.

---

## CI/CD

GitHub Actions workflows in `.github/workflows/`:

- **`ci.yml`** (push to `main` + PRs) — Pint, PHPStan, and PHPUnit as hard gates;
  Vite build as the frontend gate; ESLint/tsc/Prettier run advisory.
- **`deploy.yml`** (push to `main` + `v*` tags) — builds the production Docker image
  and pushes it to the GitHub Container Registry (`ghcr.io`). An optional SSH deploy
  job is included (commented) — add `DEPLOY_HOST` / `DEPLOY_USER` / `DEPLOY_SSH_KEY`
  secrets to enable it.

---

## Docker & deployment

The `Dockerfile` is a multi-stage build: Node builds the frontend assets, then a
PHP 8.4 image serves the app via **nginx + php-fpm** (supervisor). `docker/` holds
the nginx, supervisor, PHP, and entrypoint config.

```bash
docker compose up --build          # build + run (http://localhost:8000)
docker compose exec app php artisan tinker
docker compose down                # stop (add -v to wipe data volumes)
```

The entrypoint creates `.env`, generates the app key (only if unset), runs central +
tenant migrations, seeds (when `DB_SEED=true`), and caches config in production.
SQLite databases and uploaded media persist in named volumes.

**Going to production:**

- Set a real `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, and your
  `CENTRAL_DOMAIN` / `APP_URL`.
- For scale, switch tenant databases to **MySQL/Postgres**: set `DB_CONNECTION`,
  point at the DB service, and set `tenancy.database.suffix` to `''` (real databases
  per tenant instead of `.sqlite` files). See the commented `mysql` service in
  `docker-compose.yml`.
- Custom domains verify via DNS; set `CUSTOM_DOMAIN_SIMULATE=false` and wire real TLS
  at your load balancer / edge.
- Uncomment the `scheduler` service (or run `php artisan schedule:work`) so recurring
  donations, scheduled publishing, and dunning run.

---

## License

MIT.
