# Phase 2 — Growth: Feature Analysis, Tasks & Implementation Prompt

> Companion to `fundraising-platform-implementation-brief.md`. This document maps
> the brief's **Phase 2 (Growth)** onto the **actual stack** of this project and
> breaks it into buildable slices.

## ✅ STATUS: PHASE 2 SHIPPED (2026-07-12)

**All 7 modules are built, tested, and merged.** The suite grew to **445 tests
(443 passing, 2 pre-existing skips)**, PHPStan level 7 is clean (0 errors), and
the frontend builds. Only two dependencies were added, both approved: **`jsqr`**
(QR check-in scanner); `bacon-qr-code` (QR generation) was already installed.

| Module | Status | What shipped | Tests |
|---|---|---|---|
| **2.1 Peer-to-Peer** | ✅ Shipped | Start-a-page, first-touch attribution reusing the donate pipeline, magic-link fundraiser dashboard, campaign leaderboard, admin overview | 13 |
| **2.4 Marketing automation** | ✅ Shipped | Email broadcasts to segments + consent/unsubscribe; automation engine (trigger→condition→drip steps) with recipes; channel-adapter interface (email live, SMS/WhatsApp/push reserved) | 16 |
| **2.7 Advanced widgets** | ✅ Shipped | CORS stats endpoint; thermometer, recent-donors ticker, QR, popup widgets; live polling; theming; rebuilt builder | 12 |
| **2.6 Tenant API + webhooks** | ✅ Shipped | REST `/api/v1` (campaigns/donors/donations) with scoped API keys + rate limiting; outbound HMAC-signed webhooks with retry + delivery log + replay + Slack preset | 20 |
| **2.2 Events & ticketing** | ✅ Shipped | Event mgmt + ticket types; public checkout (free/demo confirmed, gateway→reserved); QR tickets + printable confirmation; mobile-web QR **check-in scanner** (jsqr) | 22 |
| **2.3 Volunteer management** | ✅ Shipped | Public signup, admin roster + skill/status filters, hours logging, certificate-of-appreciation PDF | 8 |
| **2.5 Advanced analytics** | ✅ Shipped | Conversion funnel, retention cohorts, linear revenue forecast, traffic-source breakdown, shareable read-only public dashboard | 6 |

Non-blocking follow-ups intentionally deferred (per module): live card charging
for event tickets, PDF tickets, scheduled report-emails, volunteer shifts,
country/geo analytics, and a WordPress plugin. Each is noted in its section below.

## 0. Context & reality check

The brief's §1 stack (Next.js / Node / Prisma / Postgres) was the *original*
proposal. **This project is built on:**

| Layer | Actual |
|---|---|
| Backend | **Laravel 13 · PHP 8.4** |
| Multi-tenancy | **stancl/tenancy v3** — database-per-tenant, subdomain/custom-domain |
| Frontend | **Inertia v3 + React 19 + TypeScript**, Vite, Tailwind v4, Wayfinder typed routes |
| Billing | Cashier (Stripe) + Cashier Paddle |
| Jobs | Laravel queue (sync in dev), scheduler |
| Isolation | separate DB per tenant (not Postgres RLS) — stronger than RLS |

**Phase 1 (MVP 1.1–1.10) is complete** in this stack — org management, campaigns,
donation forms, hosted pages, donor CRM, payments (Stripe Connect/keys, PayPal,
offline), recurring + dunning, receipts, basic analytics, embed widgets — plus
extras (branding studio, custom domains, onboarding, email notifications, SEO/AEO,
public tenant site, super-admin platform).

### What already exists that Phase 2 reuses

| Phase 2 need | Existing foundation to build on |
|---|---|
| 2.1 P2P attribution | `campaign_visits`, first-touch UTM attribution on donations |
| 2.4 Marketing automation | `EmailTemplate`, `TenantNotificationMail`, branded email blade, queue, `SendTenantNotification` |
| 2.6 API + webhooks | **Platform-level** `ApiKey` / `WebhookEndpoint` / `WebhookDelivery` models + `Admin\ApiKeyController` / `Admin\WebhookController` — a proven pattern to replicate at **tenant** scope |
| 2.7 Advanced widgets | `EmbedController` (blade iframe card + `/embed.js`), `WidgetController` (builder) |
| 2.5 Advanced analytics | `AnalyticsController`, `campaign_visits`, donation attribution, `AreaChart` component |

### Conventions every Phase 2 slice must follow

- Tenant tables → `database/migrations/tenant/2024_01_01_0000NN_*.php`, run with
  `php artisan tenants:migrate`. Non-schema tenant settings → the tenant `data`
  JSON (no migration).
- Money in **integer minor units (cents)**. Currency-aware. No float math.
- Backend: Form Requests, policies/permissions (spatie), Eloquent, jobs for
  anything slow. Run `vendor/bin/pint` + `phpstan analyse` (L7) + `php artisan test`.
- Frontend: Inertia pages in `resources/js/pages/tenant/…`, Wayfinder routes
  (`php artisan wayfinder:generate --with-form`), the four UI states
  (loading/empty/error/success), responsive + dark mode.
- New permissions added to `RolesAndPermissions` + seeded per tenant.
- Every slice: tests (feature), then browser-verify.

---

## 1. Feature analysis (per module)

Effort key: **S** ≈ 1 slice, **M** ≈ 2–3, **L** ≈ 4–6, **XL** ≈ 7+.

### 2.1 Peer-to-Peer Fundraising — **L** — *highest growth lever* — ✅ SHIPPED
**Current:** none. Campaigns/donations/donors + UTM attribution exist.
**Data (tenant DB):**
- `p2p_pages` (campaign_id, owner_donor_id nullable, fundraiser_name, email, slug unique, title, story, goal_amount cents, image_path, team_id nullable, status).
- `p2p_teams` (campaign_id, name, slug, captain, goal_amount).
- Add `p2p_page_id` (nullable) to `donations` for attribution roll-up.
**Backend:** public `PublicP2PController` (page + "start your own page" create), fundraiser self-serve dashboard via magic link (reuse the recurring-portal magic-link pattern), leaderboard queries (page + team totals via `withSum`), attribution on `donate()` (set `p2p_page_id` from the public page context). Parent campaign `raisedAmount()` already sums donations → P2P gifts roll up automatically.
**Frontend:** hosted P2P page (`public/p2p.tsx`), "Start your own page" flow, fundraiser dashboard (`public/p2p-portal.tsx`), leaderboards on the campaign page + a tenant-admin P2P overview.
**Deps:** Campaign, Donation, Donor, magic-link tokens.
**Risks:** slug collisions across pages/campaigns; a P2P page owner may be a non-account donor (magic-link, no login).

### 2.4 Marketing Automation — **XL** — *retention/revenue* — ✅ SHIPPED
**Current:** transactional email only (`EmailTemplate`, `TenantNotificationMail`).
**Data (tenant DB):**
- `email_campaigns` (name, subject, body, segment_id nullable, status draft/scheduled/sending/sent, scheduled_at, stats json).
- `automations` (name, trigger key, conditions json, steps json, enabled).
- `automation_runs` (automation_id, donor_id, step_index, next_run_at, status) — the queue state machine.
- `messages` (donor_id, channel, template, status, sent_at) — per-message log for analytics + unsubscribe.
- Consent/unsubscribe: `donors.email_opt_out` (+ token) — respect on every send.
**Backend:** an `Automation` engine (trigger → condition → action) driven by a scheduled command + queue; channel adapters (email now; WhatsApp/SMS/push behind an interface, provider-gated); pre-built recipes (abandoned-donation recovery, thank-you, lapsed-recurring win-back, birthday). Reuse `SendTenantNotification`.
**Frontend:** campaign composer (segment picker + branded body + preview + schedule), **visual automation builder** (trigger → steps canvas — start with a linear step list, not full drag-canvas), template library, per-message analytics.
**Deps:** DonorSegment (exists), EmailTemplate, queue/scheduler.
**Risks / infra:** SMS/WhatsApp/push need real providers (Twilio/Meta) + credentials — **email-only for the first slice**, others behind adapters + feature flags. Sending caps/throttling. Consent compliance is mandatory.

### 2.7 Advanced Widgets — **M** — ✅ SHIPPED
**Current:** button / inline form / floating button + `/embed.js` + builder.
**Add:** campaign card, **goal thermometer**, **recent-donors** ticker, QR code, popup/modal. Live updates via lightweight polling of a tiny JSON endpoint (`/embed/c/{slug}/stats`). Extend the builder with all types + theming; keep async-loaded + brand-aware.
**Deps:** EmbedController, WidgetController, Campaign stats.
**Risks:** cross-origin polling (CORS headers already set on embed routes); websocket is out of scope — poll instead.

### 2.6 Integrations & API + Webhooks (tenant-scoped) — **L** — ✅ SHIPPED
**Current:** platform-level ApiKey/Webhook exist (super-admin). Tenant scope: none.
**Data (tenant DB):** `api_keys` (name, hashed key, scopes json, last_used_at), `webhook_endpoints` (url, secret, events json, active), `webhook_deliveries` (endpoint_id, event, payload, status, attempts, response) — mirror the platform models.
**Backend:** a **public REST API** under `/api/v1/*` on the tenant host, authenticated by per-org API key (middleware), scoped, rate-limited, versioned — expose campaigns, donations, donors (read + create donation). **Outbound webhooks** (donation.created, subscription.*, donor.created) signed (HMAC) + retried (queue, backoff) + delivery log with replay. Zapier/Make = generic webhook + REST. WordPress plugin = a separate deliverable (see brief note: named callbacks, doc comments, PHPCS-clean).
**Frontend:** Integrations gallery (connector cards), API keys page, webhook manager (endpoints + delivery log + replay).
**Deps:** the platform ApiKey/Webhook code as a template.
**Risks:** API auth on tenant subdomains (the global tenancy middleware must run before API auth); rate limiting per key; never expose secrets after creation.

### 2.2 Events & Ticketing — **L** — ✅ SHIPPED
**Current:** none.
**Data (tenant DB):** `events` (title, slug, description, starts_at, ends_at, venue, capacity, image), `ticket_types` (event_id, name, price cents, quantity, sold), `tickets` (ticket_type_id, donor_id, code unique, qr, checked_in_at), event donations reuse `donations`.
**Backend:** public event page + ticket checkout (reuse the donation/payment pipeline for paid tickets), QR code generation, a **check-in** endpoint (staff scans QR → mark checked_in). Capacity/sold-out logic.
**Frontend:** public event page + ticket checkout, admin event editor, **mobile-web QR check-in scanner** (camera via `getUserMedia` + a JS QR lib — needs an approved dependency).
**Deps:** payment pipeline, PDF (for tickets), a QR library (new dep — approval needed).
**Risks:** camera access (HTTPS + permissions), offline-tolerant check-in (local queue), a QR-scanning JS dependency.

### 2.3 Volunteer Management — **M** — ✅ SHIPPED
**Current:** none.
**Data (tenant DB):** `volunteers` (name, email, phone, skills json, availability json, status), `volunteer_shifts` + `volunteer_hours` (volunteer_id, hours, date, note).
**Backend:** public signup form, admin roster with skill/availability filters, hours logging, certificate PDF (reuse dompdf), bulk communication (reuse automation/email).
**Frontend:** public signup, admin roster + filters, hours tracking, certificate download.
**Deps:** dompdf (exists), email.
**Risks:** low — mostly CRUD + PDF.

### 2.5 Advanced Analytics & Reports — **L** — ✅ SHIPPED
**Current:** basic analytics (KPIs, trend, top campaigns, channels, UTM sources).
**Add:** conversion **funnel** (visit → form-start → donation), **retention cohorts** (first-gift month × subsequent months), traffic-source & country breakdowns (we log referrer/UTM on visits), **revenue forecast** (simple trend/linear projection — no ClickHouse; roll-ups in the tenant DB), scheduled report emails, shareable read-only dashboard link.
**Backend:** roll-up queries/materialized summary tables; a scheduled "email me this report" job; a signed public read-only dashboard route.
**Frontend:** funnel view, cohort heatmap, forecast chart, breakdowns.
**Deps:** campaign_visits, donations, AreaChart.
**Risks:** ClickHouse (brief's suggestion) is **out of scope** — SQLite/MySQL roll-ups are fine at this scale; note it as a future optimization.
**Shipped:** funnel + cohort heatmap + linear forecast + source breakdown (live roll-ups, no new tables), shareable read-only public dashboard via per-tenant token. **Deferred (non-blocking):** scheduled report-email job, country/geo breakdown (no geo-IP logged), materialized summaries.

---

## 2. Recommended build order (value + dependency aware) — ✅ all shipped in this order

1. ✅ **2.1 Peer-to-Peer** — biggest growth lever, self-contained, reuses the core loop.
2. ✅ **2.4 Marketing Automation (email-only first)** — retention/revenue; abandoned-donation recovery is the killer default.
3. ✅ **2.7 Advanced Widgets** — cheap, high-visibility, extends existing embed.
4. ✅ **2.6 Tenant API + Webhooks** — unlocks the ecosystem + powers live widgets; reuse the platform pattern.
5. ✅ **2.2 Events & Ticketing** — new vertical (needs a QR dep).
6. ✅ **2.3 Volunteer Management** — new vertical, mostly CRUD + PDF.
7. ✅ **2.5 Advanced Analytics** — deepens insight once there's more data to analyze.

> Do them **one module at a time**, each as a complete slice (backend + frontend +
> tests + browser verify + memory), the same cadence as Phase 1. Several modules
> are multi-slice (see effort). Do **not** attempt all of Phase 2 in one pass.

---

## 3. Detailed task breakdown

Each task = one reviewable unit with acceptance criteria (AC).

### 2.1 Peer-to-Peer — ✅ shipped
1. **Data + models** — tenant migration `p2p_pages`, `p2p_teams`, `donations.p2p_page_id`; `P2PPage`/`P2PTeam` models + factories. **AC:** `tenants:migrate` runs; relations resolve.
2. **Attribution** — `PublicCampaignController::donate()` sets `p2p_page_id` when the gift originates on a P2P page. **AC:** a gift on a P2P page is attributed; parent campaign total includes it.
3. **Public P2P page** — `public/p2p.tsx` (hero, personal thermometer, story, donate). **AC:** renders branded, donate flow works, gift attributes to the page.
4. **"Start your own page"** — CTA on the campaign page → create form → magic-link to the fundraiser dashboard. **AC:** a supporter creates a page without an account.
5. **Fundraiser dashboard** — magic-link portal: their total, their donors, share tools, edit story/goal. **AC:** owner-only via token.
6. **Leaderboards** — individuals + teams, live totals; on the campaign page + admin overview. **AC:** correct ordering, team pages aggregate child totals.
7. **Admin P2P overview** — tenant-admin list of P2P pages/teams per campaign. **AC:** counts + totals match.
8. **Tests + verify + memory.**

### 2.4 Marketing Automation (email-first) — ✅ shipped
1. **Data + models** — `email_campaigns`, `automations`, `automation_runs`, `messages`; `donors.email_opt_out` + token.
2. **Sending core** — extend `SendTenantNotification`/queue for bulk sends with throttling + consent check + per-message log. **AC:** opt-out donors never receive; sends are logged.
3. **Email campaign composer** — segment picker (reuse DonorSegment), branded body, preview, send/schedule. **AC:** a campaign sends to a segment; stats recorded.
4. **Automation engine** — scheduled command + queue running trigger→condition→action; `automation_runs` state machine. **AC:** an enabled automation fires on its trigger.
5. **Pre-built recipes** — abandoned-donation recovery, thank-you, lapsed-recurring win-back. **AC:** abandoned-donation reminder sends after N hours.
6. **Automation builder UI** — linear step list (trigger + ordered steps) with enable toggle. **AC:** create/edit/enable an automation.
7. **Channel adapters (interface only + email impl)** — WhatsApp/SMS/push behind an interface, feature-flagged off. **AC:** interface exists; email is the working adapter.
8. **Unsubscribe** — public one-click unsubscribe page (signed token). **AC:** sets opt-out.
9. **Tests + verify + memory.**

### 2.7 Advanced Widgets — ✅ shipped
1. **Stats endpoint** — `/embed/c/{slug}/stats` JSON (raised, goal, donors, recent) CORS-safe. **AC:** returns live numbers.
2. **New widget types** — thermometer, recent-donors ticker, campaign card, QR, popup — in the embed blade/JS. **AC:** each renders standalone + brand-aware.
3. **Live updates** — lightweight polling for thermometer + recent-donors. **AC:** updates without reload.
4. **Builder UI** — extend `WidgetController`/page with all types + theming + snippet + preview. **AC:** copyable snippet per type.
5. **Tests + verify + memory.**

### 2.6 Tenant API + Webhooks — ✅ shipped
1. **Data + models** — tenant `api_keys`, `webhook_endpoints`, `webhook_deliveries` (mirror platform).
2. **API key auth middleware** — resolve org from key, scope check, rate limit. **AC:** valid key → access; invalid/over-limit → 401/429.
3. **REST API v1** — `/api/v1` on the tenant host: campaigns (read), donors (read/create), donations (read/create). Versioned, Eloquent Resources. **AC:** documented endpoints return scoped data.
4. **Outbound webhooks** — dispatch signed (HMAC) events (donation.created, subscription.*, donor.created) via queue with retry/backoff + delivery log. **AC:** endpoint receives a signed, verifiable payload; failures retry.
5. **Admin UI** — API keys page (create/reveal-once/revoke), webhook manager (endpoints + delivery log + replay). **AC:** replay re-sends a delivery.
6. **Connectors** — Zapier/Make work via generic REST + webhook (document); Slack/Discord = a webhook target preset. **AC:** a Slack incoming webhook receives donation events.
7. **Tests + verify + memory.**

*(2.2 Events, 2.3 Volunteers, 2.5 Advanced Analytics — ✅ all shipped. Their
delivered scope is captured in the module sections above and in the shipped
status table at the top of this document.)*

---

## 4. Cross-cutting for Phase 2

- **New dependencies needing approval:** a QR-code generator (events/widgets) and a
  JS QR **scanner** (events check-in). SMS/WhatsApp/push providers (Twilio/Meta) for
  automation channels. Get sign-off before adding (CLAUDE.md rule).
- **Feature-gate** heavy/vertical modules (P2P, Events, Volunteers, Automation) via
  the existing plan-feature flags so they're sellable per tier.
- **Consent & compliance** (automation): opt-out, unsubscribe, GDPR export/delete —
  mandatory, not optional.
- **Money correctness + idempotency** on any new charge path (ticket checkout).
- **Design system:** every new screen ships the four states + responsive + dark mode.

---

## 5. Implementation prompt (reuse per slice)

> Paste this (with the specific slice) when building each Phase 2 module.

**Prompt:**

> You are extending a **Laravel 13 + Inertia v3 + React 19 + stancl/tenancy**
> multi-tenant fundraising SaaS. Phase 1 is complete; implement the Phase 2 slice:
> **{module + specific tasks}** per `docs/phase-2-plan.md`.
>
> Follow the codebase conventions exactly:
> - **Tenant data** lives in per-tenant databases. New tables → a migration in
>   `database/migrations/tenant/` (next `2024_01_01_0000NN_*`), run via
>   `php artisan tenants:migrate`. Non-schema settings → the tenant `data` JSON
>   (no migration). Money in **integer cents**, currency-aware.
> - **Backend:** Form Requests for validation; spatie permissions (add new ones to
>   `RolesAndPermissions` + seed per tenant); Eloquent with `withSum`/`withCount`
>   for roll-ups; **queue jobs** for anything slow (sends, webhooks, exports);
>   reuse `SendTenantNotification` / `TenantNotificationMail` for email.
> - **Public/hosted** surfaces use the `public/*` Inertia pages + `public-ui.tsx`
>   components (PublicNav, CampaignCard, Progress, CountUp, Reveal), branded via
>   `tenant()->branding()`; magic-link portals follow the recurring-donation portal
>   pattern (signed/token routes, no login).
> - **Frontend:** Inertia pages under `resources/js/pages/tenant/…`; generate typed
>   routes with `php artisan wayfinder:generate --with-form`; ship the four UI
>   states (loading skeletons / illustrated empty + primary action / recoverable
>   error / success), responsive, dark-mode, subtle motion. Add a sidebar entry in
>   `tenant-sidebar.tsx` where relevant.
> - **Quality gates (must pass):** `vendor/bin/pint`, `php -d memory_limit=1G
>   vendor/bin/phpstan analyse` (level 7, zero errors), `php artisan test`
>   (write feature tests covering happy + failure + permission paths), and
>   `npm run build`. Then **verify in the browser** and record the slice in the
>   memory file `saas-boilerplate-architecture.md`.
> - **Do not** add dependencies, change money to floats, or expose secrets after
>   creation. Feature-gate vertical modules via plan flags.
>
> Build the slice end-to-end (backend + frontend + tests + verify), then stop and
> report. Do one slice per turn.
