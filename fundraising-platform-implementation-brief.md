# Fundraising Platform — Implementation Brief

**Positioning:** *"Launch a professional fundraising campaign in under 5 minutes. Accept donations worldwide, manage donors like a CRM, automate communication, and use AI to raise more — all from one platform."*

This is a **multi-tenant SaaS**, not a WordPress plugin. WordPress is one integration among many; the core product must run standalone and embed into *any* website.

> **⚙️ Implementation reality (read first).** The stack in §1 was the *original
> proposal*. The product is actually **built on Laravel 13 · PHP 8.4 · Inertia v3 +
> React 19 · stancl/tenancy (database-per-tenant) · Cashier (Stripe + Paddle)** —
> see the table note in §1. **Phase 1 (MVP, 1.1–1.10) is COMPLETE** in this stack,
> plus extras (branding studio, custom domains, onboarding, email notifications,
> SEO/AEO, public tenant site, super-admin platform). **Phase 2 is next** — its
> analysis, tasks, build order, and the implementation prompt live in
> [`docs/phase-2-plan.md`](docs/phase-2-plan.md).

---

## 1. Recommended Tech Stack

| Layer | Choice | Why |
|---|---|---|
| Frontend | Next.js (App Router) + React + TypeScript | SSR for SEO on hosted pages, one codebase for admin + public |
| Styling | Tailwind CSS + shadcn/ui | Consistent, themeable, fast to polish |
| Server state | TanStack Query | Caching, optimistic updates |
| Backend | Node.js — Next.js route handlers for MVP, split to a dedicated API (NestJS/Fastify) when scale demands | Matches your existing Node expertise |
| Database | PostgreSQL + Prisma ORM | Relational fits donations/donors; Row-Level Security enforces tenant isolation |
| Jobs/queue | BullMQ + Redis | Receipts, recurring charges, retries, email sends |
| Payments | Stripe (primary + Connect) behind a gateway abstraction | One interface, many providers |
| Email | Resend or Postmark | Transactional + campaigns |
| Files | S3-compatible (Cloudflare R2 / S3) | Images, PDF receipts, exports |
| PDF | Server-side renderer (e.g. Puppeteer or `@react-pdf`) | Tax receipts |
| AI | Anthropic Claude API | Powers the entire AI Assistant module |
| Hosting | Vercel + managed Postgres (Neon/Supabase) + Upstash Redis | Low ops overhead |

> **As actually built:** Laravel 13 / PHP 8.4 backend · Inertia v3 + React 19 +
> TypeScript + Vite + Tailwind v4 (one codebase, admin + public) · **stancl/tenancy
> database-per-tenant** (stronger isolation than Postgres RLS — see §2) · Cashier
> (Stripe + Paddle) · Laravel queue + scheduler (BullMQ/Redis role) · dompdf for
> receipts · SQLite in dev, MySQL/Postgres in prod. Docker + GitHub Actions CI/CD
> included. Substitute these for the Node/Prisma stack throughout.

---

## 2. Multi-Tenancy Architecture (build this first — everything depends on it)

- **Tenant = Organization.** Users join organizations through `Membership` records that carry a role.
- **Isolation:** every table carries `org_id`. Enforce with **Postgres Row-Level Security** so a query can never leak across tenants even if application code has a bug.
- **Tenant resolution order:** custom domain → subdomain (`org.platform.com`) → path. Resolve once per request into a tenant context.
- **Custom domains:** CNAME to the platform + on-demand TLS (Vercel domains / Caddy).
- **Never trust the client for `org_id`.** Derive it server-side from the authenticated session or the resolved public host.

**Core data model (MVP entities):**
`Organization` · `Workspace` · `User` · `Membership(role)` · `Campaign` · `DonationForm` · `Donation` · `Donor` · `Subscription` · `PaymentGatewayConfig` · `Payout` · `Receipt` · `MediaAsset` · `AuditLog` · `Webhook`

Phase 2/3 add: `P2PPage` · `Team` · `Event` · `Ticket` · `Volunteer` · `EmailCampaign` · `Automation` · `Integration` · `AiJob`.

---

## 3. Design System & UI Foundations (set up once, reuse everywhere)

Fundraising UIs must feel **trustworthy, warm, and effortless**. Donors abandon anything that looks unsafe or slow.

- **Two surfaces, two moods:**
  - **Admin dashboard** — dense, efficient, sidebar layout, data-first.
  - **Hosted donor pages** — spacious, emotional, single-column, one clear call to action.
- **Theme tokens:** primary brand color is **tenant-customizable**; neutrals for structure; semantic colors (success green = money received, amber = pending, red = failed).
- **Typography:** one clean sans (Inter) — large, confident numbers for amounts and totals.
- **Every screen ships four states:** *loading (skeletons, never spinners on full pages)*, *empty (illustrated + primary action)*, *error (recoverable, with retry)*, *success*.
- **Motion:** subtle — progress bars ease in, donation counters count up, confetti on successful gift. Nothing that delays interaction.
- **Responsive-first + dark mode** on all donor pages.
- **Accessibility:** WCAG AA — focus rings, labelled inputs, keyboard-navigable donation flow.

> Reuse this design system for every module below. When a module says "UI," assume these foundations already apply.

---

# PHASE 1 — MVP (Launchable Product) — ✅ COMPLETE

Goal: an organization can sign up, create a campaign, publish a hosted page, take one-time and recurring donations, see donors in a CRM, and issue receipts.

> **Status: all of 1.1–1.10 are built** on the Laravel stack (see the reality
> callout at the top). The sections below are the original spec, kept for
> reference; the shipped implementation additionally includes a full branding
> studio, custom-domain connect, onboarding wizard + tour, editable email
> notifications, advanced SEO/AEO, a public tenant home/campaign site, and a
> super-admin platform panel.

### 1.1 Organization Management
**Does:** account creation, org profile, team, roles, branding, regional settings.
**Backend:** `Organization`, `Membership` with roles (`owner`, `admin`, `editor`, `viewer`), `AuditLog` for every sensitive action. Timezone, currency, and tax settings stored per org.
**UI:**
- Onboarding wizard (3 steps: org name → branding → currency/timezone). Show a live preview of their donor page as they type.
- **Settings** with tabbed sub-pages: *Profile · Team · Branding · Domains · Billing · Tax*.
- Team page: invite by email, role dropdown per member, pending-invite chips.
- Branding: logo upload, primary color picker, live preview panel that updates instantly.
**Polish:** empty team state shows "Invite your first teammate." Role changes confirm inline. Audit log is filterable and human-readable ("Reyad changed the goal on *Winter Appeal*").

### 1.2 Campaign Management
**Does:** create/edit campaigns with story, media, goal, deadline, updates, FAQ.
**Backend:** `Campaign` (status: draft/scheduled/live/ended), rich-text stored as portable JSON (not raw HTML), scheduled publishing via queued job, cloning duplicates records with new IDs.
**UI:**
- **Campaign list** — cards with thumbnail, live progress bar, raised/goal, status badge. Filter + search.
- **Campaign editor** — left: form (title, category, goal, deadline, story editor, gallery, video URL, milestones, FAQ). Right: **live preview of the hosted page**.
- Story editor: block-based rich text (headings, images, quotes, embeds).
- Duplicate/clone from the card menu; "Save as template" for reuse.
**Polish:** progress bar animates to its value on load. Deadline shows a countdown. Draft campaigns get a subtle "Draft" ribbon. Autosave with a "Saved" indicator.

### 1.3 Donation Forms
**Does:** the form donors actually fill in — one-time + recurring, preset/custom amounts, fee cover, anonymity, tributes.
**Backend:** `DonationForm` config attached to a campaign (or standalone). Amount presets, allowed frequencies, "cover processing fee" toggle, optional tip line, required fields config.
**UI:**
- **Multi-step, minimal checkout:** ① amount + frequency → ② donor details → ③ payment.
- Frequency toggle (One-time / Monthly) as a prominent segmented control.
- Preset amount buttons + a "Custom" field; suggested amount highlighted.
- Checkboxes for *Cover fees*, *Donate anonymously*, *Dedicate this gift* (reveals tribute name/message fields).
- Express checkout row (Apple Pay / Google Pay) above the form when available.
**Polish:** recalculate the total live as fee-cover/tip toggles change. Inline validation, no full-page reloads. A sticky summary bar on mobile shows the running total. Never more than ~5 fields visible at once.

### 1.4 Hosted Fundraising Pages
**Does:** the public, SEO-friendly campaign page donors land on.
**Backend:** server-rendered per campaign, cached, served on org's custom domain with SSL. Structured data + OG tags for social sharing.
**UI:**
- Hero: campaign image/video, title, org branding, big animated progress + raised/goal + donor count.
- Sticky **Donate** button (and floating button on scroll).
- Sections: story, gallery, updates timeline, FAQ accordion, recent donors, share buttons.
- Custom CSS hook for advanced orgs; dark-mode aware.
**Polish:** sub-second load (image optimization, lazy media). Recent-donor list updates live. Share buttons produce a rich preview card. Mobile: donate CTA always reachable.

### 1.5 Donor CRM
**Does:** every donor becomes a profile with full history — no more spreadsheets.
**Backend:** `Donor` deduped by email within an org; `Donation` links donor↔campaign; computed lifetime value; tags + segments; import/export.
**UI:**
- **Donor list** — searchable table: name, email, total given, last gift, tags. Bulk actions (tag, export).
- **Donor profile** — header (name, LTV, recurring badge), activity timeline (gifts, emails, notes), notes field, tags, communication history.
- Import wizard (CSV → column mapping → preview → confirm) with error reporting.
- Segments: saved filters ("gave >$100 this year", "lapsed recurring").
**Polish:** major-donor and active-recurring donors flagged automatically. Timeline groups by month. Export runs as a background job and notifies when ready.

### 1.6 Payments
**Does:** move money, safely, across many providers and regions.
**Backend:**
- **Abstract every gateway behind one `PaymentGateway` interface** (`createIntent`, `confirm`, `refund`, `handleWebhook`, `createSubscription`). Each provider is an adapter.
- MVP adapters: **Stripe** (global, Connect for payouts) + **PayPal**, plus at least one local rail for your region — **SSLCommerz / bKash / Nagad** (Bangladesh) — and **offline/bank transfer** with manual confirmation.
- All webhooks verified and idempotent. Store `PaymentGatewayConfig` per org (their own keys → they own the funds).
**UI:**
- Settings → Payments: connect-provider cards (Connected / Not connected), test-mode toggle, per-provider setup.
- Offline donations: manual "Record a donation" form.
**Polish:** show which currencies/methods each provider supports. Failed connection states are explicit and recoverable. Never expose secret keys after saving.

### 1.7 Recurring Donations
**Does:** monthly/weekly/yearly gifts that renew automatically.
**Backend:** `Subscription` (active/paused/cancelled), scheduled charge jobs, **dunning** (retry failed payments with backoff), upgrade/downgrade amount, pause/resume/cancel.
**UI:**
- Donor-facing self-service portal (magic-link, no password): view active recurring gifts, change amount, pause, cancel, update card.
- Admin recurring dashboard: MRR, active/paused/churned counts, failed-payment queue.
**Polish:** proactive "card expiring" emails. Cancel flow offers pause + downgrade first. Show recovered revenue from retries.

### 1.8 Analytics (basic)
**Does:** the numbers that matter, on a dashboard.
**Backend:** roll-up tables/materialized views for total raised, donor growth, average gift, conversion rate, per-campaign performance. Track traffic source, device, country on hosted pages.
**UI:** dashboard home — headline stat cards (raised, donors, avg gift, recurring MRR) with trend arrows; a raised-over-time chart; top campaigns; recent activity feed.
**Polish:** date-range picker, comparison vs previous period, empty state before first donation guides them to publish a campaign.

### 1.9 Reports & Receipts (basic)
**Does:** donation + tax reports, and **automatic PDF tax receipts** — a top pain point.
**Backend:** `Receipt` generated on successful donation per org's tax config; PDF rendered and stored; CSV/Excel export as background jobs.
**UI:** Reports page with report-type selector, date range, preview, and export buttons. Receipt template editor (org logo, tax ID, statement).
**Polish:** receipts email automatically on gift. Year-end consolidated receipts. Exports notify on completion.

### 1.10 Basic Widgets (embed)
**Does:** one-line embed so donations work on any site.
**Backend:** a lightweight embeddable script + iframe; signed config; CORS-safe.
**UI:** widget builder in admin — pick type (button / inline form / floating button), style it, copy the one-line snippet with live preview.
**Polish:** widget inherits org branding, loads async (never blocks host page), works without the host site touching WordPress or code.

---

# PHASE 2 — Growth (Reach, Automation, Ecosystem) — ▶ NEXT

> **Plan:** full feature analysis (mapped to the Laravel stack), detailed task
> breakdown, and the reusable implementation prompt are in
> [`docs/phase-2-plan.md`](docs/phase-2-plan.md).
> **Recommended build order:** 2.1 Peer-to-Peer → 2.4 Marketing Automation
> (email-first) → 2.7 Advanced Widgets → 2.6 Tenant API + Webhooks → 2.2 Events →
> 2.3 Volunteers → 2.5 Advanced Analytics. Build **one module (slice) at a time**.
> Foundations already in place to reuse: UTM attribution (→ P2P), `EmailTemplate` +
> queue (→ automation), the platform `ApiKey`/`Webhook` pattern (→ tenant API),
> `EmbedController` (→ widgets), `AnalyticsController` + `campaign_visits`
> (→ advanced analytics).

### 2.1 Peer-to-Peer Fundraising
**Does:** supporters raise money on a campaign's behalf.
**Backend:** `P2PPage` (owned by a donor/fundraiser) and `Team` roll up into the parent campaign; referral + attribution tracking on every gift.
**UI:** "Start your own page" CTA on hosted pages; fundraiser dashboard (their total, their donors, share tools); **leaderboards** for individuals and teams; invite-friends flow.
**Polish:** personal thermometer + milestone nudges; referral links attribute correctly; team pages aggregate child totals live.

### 2.2 Events
**Does:** charity events with ticketing, event donations, check-in.
**Backend:** `Event`, `Ticket` (types, quantities, pricing), QR codes, volunteer registration link.
**UI:** event page (schedule, tickets, donate); checkout for tickets; **QR check-in scanner** (mobile web) for staff.
**Polish:** capacity limits, sold-out states, offline-tolerant check-in, add-to-calendar.

### 2.3 Volunteer Management
**Does:** recruit and track volunteers.
**Backend:** `Volunteer` with skills, availability, hours logged; certificate generation.
**UI:** public signup form; admin roster with skill/availability filters; hours tracking; bulk communication.
**Polish:** auto-generated certificates (PDF), shift reminders, thank-you automation.

### 2.4 Marketing Automation
**Does:** email / WhatsApp / SMS / push, drip and trigger campaigns.
**Backend:** `EmailCampaign` + `Automation` engine (trigger → condition → action), channel adapters, abandoned-donation recovery, birthday/anniversary/follow-up sends. Respect consent + unsubscribe.
**UI:** campaign composer with segment picker; **visual automation builder** (trigger → steps on a canvas); template library; send/schedule; per-message analytics.
**Polish:** abandoned-donation reminder is a killer default recipe (pre-built). Preview per channel. Sending caps + throttling. Clear opt-out compliance.

### 2.5 Advanced Analytics & Reports
**Does:** deeper insight — revenue forecast, cohort/retention, source ROI.
**Backend:** dedicated analytics store (ClickHouse) when volume grows; forecast model on historical trends.
**UI:** funnel view, retention cohorts, traffic-source and country breakdowns, revenue forecast chart, scheduled report emails.
**Polish:** exportable, shareable read-only dashboard links.

### 2.6 Integrations & API
**Does:** connect to the wider stack.
**Backend:** public **REST API** (per-org keys, scoped), **webhooks** (subscribe to donation/subscription/donor events, signed + retried), OAuth for third parties.
**Connectors:** WordPress plugin, Shopify app, Zapier/Make, Google Analytics, Meta Pixel, Slack, Discord, Mailchimp/Brevo/HubSpot/Salesforce.
**UI:** Integrations gallery (connect/configure cards), API keys page, webhook manager with delivery logs + replay.

> **WordPress plugin note (your coding standards):** in the plugin, register hooks against **named callback functions** — no closures/inline anonymous functions on `add_action`/`add_filter` — and give **every function a short doc comment**. This keeps it PHPCS-clean and maintainable.

**Polish:** webhook delivery log with status + one-click replay; test-mode for each integration.

### 2.7 Advanced Widgets
**Does:** the full widget set — campaign card, progress bar, recent donors, goal thermometer, QR code, popup, floating button.
**UI:** extend the widget builder with all types + theming; every widget async-loaded and brand-aware.
**Polish:** thermometer and recent-donor widgets update live via lightweight polling/websocket.

---

# PHASE 3 — Differentiation (AI, Enterprise, Mobile)

### 3.1 AI Assistant *(your key differentiator — invest here)*
**Does:** turns the platform from a form builder into a fundraising *coach*.
**Backend:** each capability is an `AiJob` calling the **Claude API** with the org's own data as grounded context (never hallucinated numbers). Cache + rate-limit; store outputs as editable drafts.
**Capabilities:**
- **Campaign writer** — draft story, headline, ask amounts from a short prompt.
- **Fundraising coach** — reviews a live campaign, gives a **health score** + concrete improvement suggestions.
- **Email / thank-you / social generators** — on-brand copy in one click.
- **Grant proposal drafts.**
- **Donation prediction & donor segmentation** — surface likely lapse / likely upgrade.
**UI:** an "AI" panel inside relevant screens (not a separate silo). Every AI output is a **draft you edit before it ships** — regenerate, tweak tone, accept. Health score shown as a gauge with ranked fixes.
**Polish:** stream responses; always show "AI-generated — review before sending"; ground every claim in the org's real metrics.

### 3.2 Enterprise
**Does:** white-label, SSO, multi-org, SLA.
**Backend:** SSO (SAML/OIDC via WorkOS), white-label theming + custom domain, org-of-orgs hierarchy, audit + data-residency options.
**UI:** enterprise admin console (manage many orgs), white-label settings (remove platform branding, custom email domains), SSO config.
**Polish:** dedicated-support surface, SLA status page, granular permissions.

### 3.3 Mobile App
**Does:** iOS + Android for admins and donors.
**Backend:** reuse the REST API; push notifications; offline queue.
**UI:** native (or Expo/React Native to reuse skills) — dashboard glance, donation notifications, **QR donation scanning**, offline mode.
**Polish:** real-time "you received a donation" push; biometric login.

---

## 4. Cross-Cutting Concerns (apply in every phase)

- **Security:** RLS everywhere, verified idempotent webhooks, secrets encrypted at rest, PCI handled by gateways (never store raw card data), rate limiting, full audit log.
- **Money correctness:** store amounts in minor units (integers), currency-aware, never float math. Idempotency keys on all charge operations.
- **i18n/currency:** multi-currency + localized formatting from day one (you serve global + Bangladesh markets).
- **Performance:** hosted pages must be fast — cache aggressively, optimize images, defer non-critical JS.
- **Compliance:** consent tracking, unsubscribe, GDPR-style data export/delete, region-specific tax rules (Gift Aid UK, etc.).
- **Observability:** structured logs, error tracking, payment + job dashboards.

---

## 5. Suggested Build Order (dependency-aware)

1. **Auth + multi-tenancy + RLS** (nothing works without tenant isolation)
2. **Org management + branding + settings**
3. **Payment gateway abstraction + Stripe** (prove one rail end-to-end)
4. **Campaigns → Donation forms → Hosted pages** (the core loop)
5. **Donations recording + Donor CRM**
6. **Recurring donations + dunning**
7. **Receipts + basic analytics + reports**
8. **Basic embed widget** → *ship MVP*
9. Phase 2: P2P → automation → API/webhooks → integrations
10. Phase 3: AI Assistant → enterprise → mobile

**Definition of "MVP done":** a real org can self-serve sign up, publish a branded campaign on their own domain, take a one-time *and* a recurring donation through a live gateway, see the donor in the CRM, and the donor automatically receives a PDF receipt — with zero developer involvement.

---

*Every module above assumes the shared design-system foundations in §3 (four states, responsive, dark mode, accessibility, subtle motion). "Polished" = those foundations honored consistently, not decoration added later.*
