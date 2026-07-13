# Phase 3 — Differentiation (AI, Enterprise, Mobile): Analysis, Tasks & Prompt

> Companion to `fundraising-platform-implementation-brief.md` §PHASE 3 and to
> `docs/phase-2-plan.md`. Maps the brief's Phase 3 onto the **actual stack** and
> breaks it into buildable slices. **Phase 1 & Phase 2 are complete** (33 harness
> tasks, 449 tests, PHPStan L7 clean).

## 0. Context & reality check

The brief's Phase 3 assumes **Claude API + WorkOS (SSO) + Vercel + Expo/React
Native**. This project is **Laravel 13 · PHP 8.4 · Inertia v3 + React 19 ·
stancl/tenancy (DB-per-tenant) · Cashier · queue + scheduler · SQLite→MySQL**.
Substitutions:

| Brief says | We use |
|---|---|
| Anthropic Claude API (Node SDK) | **Anthropic Messages API via Laravel `Http`** — no new composer dep |
| WorkOS SSO | **Generic OIDC** (Google/Azure/Okta) via the OAuth2 code flow with `Http` — no dep — *or* a SAML dep if required (approval) |
| Upstash Redis / BullMQ | Laravel **queue + scheduler** (`AiJob` runs as a queued job) |
| Expo / React Native native app | **PWA** (installable, offline shell, web-push) + reuse the tenant **REST API v1** (built in 2.6). A true native app is a **separate repo** — out of scope here |
| Vercel on-demand TLS | Existing custom-domain support (Phase 1) |

### What already exists that Phase 3 reuses

| Phase 3 need | Existing foundation |
|---|---|
| 3.1 AI grounding | `AnalyticsController` / `InsightsReport` (real metrics), `Campaign` story/FAQ, `Donor` LTV/segments |
| 3.1 job pattern | Queue + `DeliverWebhook` job pattern; `SendTenantNotification` |
| 3.2 white-label | Branding studio, custom domains, `tenant.data` JSON, `TenantNotificationMail` |
| 3.2 permissions | `spatie/permission` per tenant + `RolesAndPermissions` |
| 3.2 audit | Platform `AuditLog` + `Audit` helper (replicate at tenant scope) |
| 3.2 org-of-orgs | Central `Tenant` model + platform admin console |
| 3.2 plan gating | `PlanFeatures` flags + `EnsurePlanAllowsFeature` middleware |
| 3.3 QR scanning | `jsqr` (2.2 check-in) + `Qr` helper (bacon-qr-code) |
| 3.3 REST API | Tenant REST API v1 + scoped API keys (2.6) |
| 3.3 biometric | Fortify passkeys/WebAuthn support |

### Conventions (unchanged from Phase 2)
Tenant tables → `database/migrations/tenant/2024_01_01_0000NN_*`; money in cents;
Form Requests; queue jobs for slow work; Wayfinder `--with-form`; the four UI
states; `pint` + `phpstan` L7 + `php artisan test` + `npm run build` must pass;
record each slice in `saas-boilerplate-architecture.md`.

---

## 1. Feature analysis

### 3.1 AI Assistant — **XL** — *the key differentiator*
**Add:** an AI "coach" surfaced inside relevant screens (not a silo). Each call is
an `AiJob` grounding the model in the org's **real** data; every output is an
**editable draft**.
**Backend:** tenant `ai_jobs` (type, input json, output, status, tokens,
created_by). `App\Support\Ai\AiClient` → Anthropic Messages API via `Http`
(model + key from super-admin Global Settings; optional per-tenant BYO key).
Grounded context builders per capability; a system prompt that forbids inventing
numbers. Cache + per-tenant rate-limit. Runs inline (small) or queued (long).
Feature-gated (`PlanFeatures::AI_ASSISTANT`).
**Capabilities:** (a) **Campaign writer** — story/headline/ask amounts from a
short prompt; (b) **Fundraising coach** — health score (0-100 gauge) + ranked,
concrete fixes grounded in campaign metrics; (c) **Copy generators** — email /
thank-you / social, on-brand; (d) **Grant proposal draft**; (e) **Donor
insights** — likely-lapse / likely-upgrade segmentation (heuristic scoring + an
AI narrative).
**Frontend:** an AI drawer/panel in the campaign editor, email composer, and
donor profile. Draft → edit → regenerate → accept. "AI-generated — review before
sending" everywhere. Health score as a gauge with ranked fixes.
**Deps:** an Anthropic API key (env/Global Settings). **No composer dep** (Http).
**Risks:** external paid API + **org data egress** (send aggregate metrics +
campaign copy, **no donor PII** by default) → needs explicit enablement; degrade
gracefully when no key; `Http::fake` in tests; keep prompts grounded.

### 3.2 Enterprise — **XL**
**Add:** white-label, granular permissions, tenant audit trail, org-of-orgs, SSO.
**Backend + UI, sliced by value:**
- **White-label** (S) — `PlanFeatures::WHITE_LABEL` → hide "Powered by" on hosted
  pages/widgets/emails, custom email from-name, remove platform branding. Mostly
  settings + gating.
- **Granular permissions** (M) — a role→permission **matrix editor** (spatie) so
  an owner can tune what each role can do; custom roles.
- **Tenant audit log** (M) — replicate the platform `AuditLog`/`Audit` pattern at
  tenant scope; record sensitive actions (member/role/billing/gateway/API-key
  changes); admin viewer with filters.
- **Org-of-orgs** (L) — a central `EnterpriseAccount` grouping multiple tenants;
  an **enterprise console** (aggregate raised/donors across child orgs, member
  management, one bill). Reuses the platform admin patterns.
- **SSO** (L) — per-tenant **OIDC connection** (issuer, client id/secret) + a
  login route doing the OAuth2 code flow via `Http` (Google Workspace / Azure AD
  / Okta). SAML = a dep (approval). JIT-provision members on first login.
**Deps:** SSO transport (generic OIDC = no dep; SAML = dep). **Risks:** SSO
security (state/nonce/PKCE), tenant isolation on the enterprise console, never
expose secrets after save.

### 3.3 Mobile — **L** (PWA path; native app is a separate deliverable)
**Add:** an installable, offline-tolerant **PWA** + real-time donation push + QR.
**Backend:** web-push subscriptions table + a send-on-donation notification;
reuse REST API v1.
**Frontend:** `manifest.webmanifest` + a **service worker** (offline app shell,
installable, "Add to Home Screen"); **web-push** donation alerts (VAPID);
**QR donation scanning** (reuse `jsqr`) — scan a campaign QR → open its donate
page; mobile admin polish (bottom nav, larger touch targets); **passkey /
biometric login** via Fortify.
**Deps:** web-push needs VAPID keys + either a small dep (`minishlink/web-push`,
approval) or a manual VAPID signer. PWA + QR + passkeys need **no dep**.
**Risks:** service-worker caching correctness (don't cache authed API), iOS
web-push limitations, HTTPS required. **A native iOS/Android app (Expo/RN) is a
separate codebase — explicitly out of scope for this repo; the REST API + PWA are
the in-repo mobile story.**

---

## 2. Recommended build order

1. **3.1 AI Assistant** — the differentiator; highest perceived value. Build the
   infra + one capability first, then add capabilities slice by slice.
2. **3.2 Enterprise — white-label → permissions matrix → tenant audit** — cheap,
   high-trust, no new deps. Then **org-of-orgs** and **SSO** (heavier).
3. **3.3 Mobile — PWA shell + QR donate → web-push → passkeys** — leverages 2.6
   API + 2.2 QR.

---

## 3. Detailed task lists

### 3.1 AI Assistant
1. **AI infra** — `ai_jobs` migration + model; `AiClient` (Http → Anthropic
   Messages, key/model from Global Settings, graceful no-key degrade); super-admin
   config (key, model, enable); `PlanFeatures::AI_ASSISTANT` gate. **AC:**
   `Http::fake` test proves a grounded call + stored `AiJob`; disabled/no-key →
   clean "unavailable" state.
2. **Campaign writer** — AI drawer in the campaign editor: prompt → draft
   story/headline/asks → edit → accept into the form. **AC:** draft returns and
   fills fields; nothing sent to the model but the prompt + org name.
3. **Fundraising coach** — health score (0-100) + ranked fixes grounded in the
   campaign's real metrics (raised, conversion, updates, recency). **AC:** score
   + fixes render; grounded numbers match the DB.
4. **Copy generators** — email / thank-you / social from context, in the email
   composer + donor profile. **AC:** on-brand draft, editable, one-click insert.
5. **Grant draft + donor insights** — grant proposal draft; likely-lapse /
   likely-upgrade segmentation (heuristic score + AI narrative). **AC:** segments
   computed from real gifts; narrative grounded.
6. **Tests + verify + memory.**

### 3.2 Enterprise
1. **White-label** — plan flag + "hide platform branding" everywhere + custom
   email from-name. **AC:** on the flag, hosted pages/widgets/emails show no
   "Powered by".
2. **Permissions matrix** — role→permission editor + custom roles. **AC:** an
   owner toggles a permission and it takes effect.
3. **Tenant audit log** — record + viewer with filters. **AC:** sensitive actions
   are logged and listed.
4. **Org-of-orgs** — `EnterpriseAccount` + enterprise console (aggregate metrics,
   child-org management). **AC:** a parent sees combined raised/donors.
5. **SSO (OIDC)** — per-tenant connection + code-flow login + JIT provisioning.
   **AC:** a configured OIDC login authenticates and provisions a member.
6. **Tests + verify + memory.**

### 3.3 Mobile
1. **PWA shell** — manifest + service worker (installable, offline app shell,
   icons). **AC:** Lighthouse "installable"; offline shows a cached shell.
2. **QR donate** — scan a campaign QR (jsqr) → open its donate page; a printable
   campaign QR from the admin. **AC:** scanning a campaign QR opens the right
   donate page.
3. **Web-push** — subscription + "you received a donation" push (VAPID). **AC:**
   a test push is delivered to a subscribed browser.
4. **Passkey / biometric login** + mobile admin polish. **AC:** a passkey can be
   registered and used to sign in.
5. **Tests + verify + memory.**

---

## 4. Dependencies & approvals needed (CLAUDE.md rule: get sign-off first)

- **3.1 AI:** an **Anthropic API key** + **sending org data (aggregate metrics +
  campaign copy, no donor PII) to Anthropic**. No composer dep. → *needs
  enablement + a key.*
- **3.2 SSO:** **generic OIDC via Http = no dep** (recommended); **SAML = a new
  composer dep** (only if required). → *decision.*
- **3.3 web-push:** VAPID + either **`minishlink/web-push` (new composer dep)** or
  a manual VAPID signer. → *decision.* PWA, QR, passkeys need no dep.

---

## 5. Implementation prompt (reuse per slice)

> You are extending a **Laravel 13 + Inertia v3 + React 19 + stancl/tenancy**
> multi-tenant fundraising SaaS. Phases 1 & 2 are complete. Implement the Phase 3
> slice: **{module + specific tasks}** per `docs/phase-3-plan.md`.
>
> - **AI:** call the Anthropic Messages API with Laravel `Http` (no SDK dep);
>   key + model from super-admin Global Settings (optional per-tenant BYO). Every
>   AI feature is an `AiJob` grounded in the org's real data; a system prompt
>   forbids inventing numbers; outputs are **editable drafts**; gate on
>   `PlanFeatures::AI_ASSISTANT`; `Http::fake` in tests; degrade cleanly with no
>   key. Never send donor PII by default.
> - **Tenant data** → per-tenant DB migrations; money in cents; Form Requests;
>   spatie permissions (new perms → `RolesAndPermissions` + seed); queue jobs for
>   slow work; reuse `TenantNotificationMail`.
> - **Frontend** → Inertia pages under `resources/js/pages/tenant/…`; Wayfinder
>   `--with-form`; the four UI states; responsive + dark mode; sidebar entry where
>   relevant.
> - **Quality gates (must pass):** `vendor/bin/pint`, `phpstan analyse` (L7, 0),
>   `php artisan test` (happy + failure + permission paths), `npm run build`. Then
>   verify and record the slice in `saas-boilerplate-architecture.md`.
> - **Do not** add composer/npm dependencies without approval, change money to
>   floats, or expose secrets after creation.
>
> Build one slice end-to-end (backend + frontend + tests + verify), then stop and
> report.
