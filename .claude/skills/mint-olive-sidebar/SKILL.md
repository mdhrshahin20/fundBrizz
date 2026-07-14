---
name: mint-olive-sidebar
description: The house style for this project's admin sidebar/side-navigation and its mint + olive color scheme. Use whenever building, restyling, or extending an admin sidebar, side menu, nav rail, or dashboard shell in this project — and whenever applying the project's palette/colors to any UI. Trigger even when the user just says "add a sidebar", "style the nav", "make the admin menu", "use our colors", or "match our theme", without naming this skill. Keeps navigation short (pinned links + collapsible groups + icon rail) and colors consistent.
---

# Mint + Olive sidebar

The project's admin navigation and color scheme. Two jobs: (1) a sidebar that stays short no matter how many destinations exist, and (2) a mint + olive palette applied consistently. Apply both together — a sidebar in the wrong colors, or the right colors on a 23-item flat menu, both miss the point.

## Files

- `assets/palette.css` — the color tokens as CSS custom properties. Copy onto `:root`; reference everything by `var(--token)`. Never hard-code hex in components.
- `assets/sidebar.html` — a standalone, working sidebar (collapsible groups + icon rail + mobile slide-over). Copy from here rather than rebuilding from memory.

Read `assets/sidebar.html` before writing sidebar markup, and `assets/palette.css` before writing any colors.

## The palette

Two families with clear jobs. Olive carries structure and text; mint carries accents and anything positive. Don't add new accent hues — if you need emphasis, it's mint; if you need a surface or a line, it's olive/sage.

| Token | Hex | Use for |
|---|---|---|
| `--paper` | `#F4F5EF` | app background |
| `--surface` | `#FFFFFF` | sidebar, cards, panels |
| `--surface-2` | `#FBFCF8` | hover / raised fills, inputs |
| `--olive-900` | `#2A311C` | headings, brand mark |
| `--olive-700` | `#3A4526` | **active nav pill**, dark buttons |
| `--olive-500` | `#5C6B3C` | mid olive |
| `--sage` | `#8A9A6B` | group icons, secondary strokes |
| `--mint` | `#3FB983` | **primary accent** — links, progress, charts |
| `--mint-600` | `#2FA773` | mint text / pressed |
| `--mint-tint` | `#E3F3EA` | badges, avatars, highlight fills |
| `--olive-tint` | `#ECEFE2` | nav-item hover fill, chips |
| `--border` | `#E5E8DC` | 1px borders |
| `--text` / `--text-2` / `--text-3` | `#2A2E22` / `#6C7361` / `#9AA089` | body / secondary / muted |

Rules that keep it coherent:
- The **active** nav item is a solid `--olive-700` pill with light text — this is the one high-contrast moment; don't also make hovers dark.
- **Hover** on nav items is `--olive-tint` (a quiet wash), never mint.
- Reserve **mint** for meaning: positive deltas, progress fills, links, unread badges. It loses its signal if it's decorative.
- Keep one accent. Blues/purples/etc. from the reference are illustrative avatar colors only — don't introduce them as UI accents.

## Sidebar structure

The rule that keeps it short: **2–3 pinned top-level links, everything else inside collapsible groups.** A flat list of 15+ links is the failure mode this replaces. Aim for no more than ~6 groups; each group holds the destinations that belong together.

```
┌──────────────────────┐
│ ● Brand   name / url  │
│ [ search  ⌘K ]        │
│                       │
│ ▣ Dashboard   (active)│  ← pinned links (no group header)
│ ▣ Getting started     │
│                       │
│ ⌄ RAISE               │  ← group header (uppercase, sage icon, chevron)
│    · Campaigns        │
│    · Fundraisers      │
│ ⌄ MONEY               │
│    · Donations   [12] │  ← optional mint badge
│ › PEOPLE              │  ← collapsed group (chevron points right)
│ › WORKSPACE           │
│                       │
│ [DO] Dave Owner  ⇕    │  ← footer: user + switcher
└──────────────────────┘
```

Required behaviors (all present in `assets/sidebar.html`):
- **Collapsible groups.** Header toggles `.open`; body animates via `grid-template-rows: 0fr → 1fr` (smooth height without magic pixel values). Open the 1–2 most-used groups by default, collapse the rest.
- **Icon rail.** A toggle adds `.rail` to the shell, shrinking the sidebar to ~74px, icons only (labels/search/badges hidden). Lets the sidebar get out of the way without losing navigation.
- **Mobile slide-over.** Under 760px the sidebar is fixed and off-canvas; `.nav-open` on the shell slides it in.
- **Active state** is a single `.active` item — the olive pill above.

Build the nav from a small data model (see the `NAV` array), not hand-written repeated markup — it keeps grouping obvious and makes reordering trivial.

## Writing conventions (this project)

- Prefer named functions with a one-line doc comment over inline anonymous handlers — e.g. `renderNav()`, `initRail()` in the reference, each prefaced by a short `/* ... */` describing what it does. Wire events to those named functions.
- Group labels are short nouns for what the user does there (Raise, Money, People), not system terms. Item labels are what the user recognizes. Sentence case everywhere except the uppercase group headers.

## Adapting to a framework

The reference is plain HTML/CSS/JS so it drops into anything. Porting notes:
- **React/Vue/etc.**: keep the `NAV` model as data, map it to components, and keep the CSS tokens + class names as-is.
- **WordPress admin**: register the menu via `add_menu_page` / `add_submenu_page` hooks (named callback functions with doc comments — no closures in the hook), then enqueue `palette.css` and a stylesheet carrying these rules with `admin_enqueue_scripts`. The collapsible-group + rail markup can live in a custom admin page template.

Whatever the framework: colors come from `palette.css`, and the "pinned links + collapsible groups + rail" structure stays intact.
