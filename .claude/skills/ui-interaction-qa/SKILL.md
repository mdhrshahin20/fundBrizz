---
name: ui-interaction-qa
description: The project's UX/QA standards for interactive UI — surface consistency (cards on paper, never mixed transparent/white panels), text readability/contrast, click affordances (cursor states), motion, and disabled/loading states — plus a QA checklist to verify them. Use whenever building or reviewing any admin/dashboard screen, forms, tables, buttons, or panels; whenever the user reports things like "some backgrounds are white and some transparent", "which is clickable?", "hard to read", "add animation", "make it consistent"; and before shipping any UI change. Pairs with mint-olive-sidebar (shell + palette) — this skill governs how the content inside that shell behaves and reads.
---

# UI interaction & QA standards

House rules for anything a user reads or clicks, and how to test them. The goal: every screen feels like the same product — predictable surfaces, unambiguous affordances, readable text, quiet motion. Apply these while building; run the **QA checklist** before calling a UI change done.

## 1. Surfaces — one treatment, in sequence

The app background is `--paper` (a soft off-white). **Every content panel is a card on that paper**: `bg-card` + `border border-border` + `rounded-2xl` + `shadow-sm`. The failure mode this fixes: a page where stat cards are solid white but the table/list beside them is a *bare bordered box* (paper showing through) — the eye reads two different materials and the page looks half-finished.

- A bordered container that holds content is a **card** — it gets `bg-card`. Tables, lists, panels, forms: all `bg-card`.
- The **only** intentionally-transparent bordered box is a **dashed empty-state** (`border-dashed`, no fill) — that's a placeholder, not a panel.
- Keep radius and elevation in sequence: panels `rounded-2xl shadow-sm`; nested chips/inputs `rounded-md`/`rounded-lg`. Don't mix `rounded-xl` and `rounded-2xl` for the same kind of panel on one screen.
- Grep smell test: `grep -rn 'rounded-2xl border border-border"' pages | grep -v 'bg-card' | grep -v dashed` — every hit is a transparent panel to convert to a card.

## 2. Readability — contrast that never strains

- **Body / essential text** uses `text-foreground`. **Secondary** (labels, hints, timestamps) uses `text-muted-foreground`. Never put information a user must read (values, statuses, form answers) in muted — muted is for the caption, not the content.
- Text on a colored fill (primary buttons, the active olive pill, badges) uses that token's `*-foreground` — never guess a hex. Aim for WCAG AA (≥4.5:1 for body, ≥3:1 for large/UI text).
- Placeholders are hints, not labels — every field still has a real `<Label>`.
- This holds in **both light and dark**; check both.

## 3. Affordance — clickable looks clickable

- Anything clickable shows `cursor: pointer` (buttons, `[role=button]`, tabs, switches, summary, links, checkbox labels). Anything disabled shows `cursor: not-allowed`. A clickable element with the default arrow cursor makes users doubt it works — this is enforced globally in `app.css @layer base`; don't undo it per-component.
- Every interactive element has a visible **hover** and a **focus-visible** ring (keyboard users). Disabled controls drop to `opacity-60` and stop responding.
- Destructive actions (delete, suspend, regenerate) confirm first and read in the danger color.

## 4. Motion — quiet, consistent, optional

- Interactive controls transition color/background/border/shadow over ~150ms with an ease curve (global in `app.css`). Content areas get a subtle fade/slide-in on navigation (layout keys its frame by URL).
- Motion is **decoration, never information** — nothing important should depend on an animation the user might not see.
- Always honor `@media (prefers-reduced-motion: reduce)` (globally handled) — never add a component animation that ignores it.

## 5. States — every control has all four

Design **default, hover, focus, disabled** for every control, plus **loading** and **empty** for every data view:
- **Loading:** a spinner or pulsing skeleton, never a dead blank.
- **Empty:** a dashed card with an icon + one line of guidance (what to do next).
- **Error:** an inline, colored, human message — not a raw exception.
- **Disabled with reason:** if a button is disabled by a gate/limit, say why (tooltip or helper text), don't just grey it out.

## 6. Settings must stay in sync

A feature that a **platform setting** or a **plan entitlement** controls must reflect that state **everywhere it appears** — the nav item, the page, the button, and the actual capability. If AI is off in platform settings, the tenant AI buttons hide/disable *and* the endpoint refuses. Never let the UI offer something the backend will reject, or hide something the backend still allows. When you add a gated feature, trace it end to end: setting → shared prop/entitlement → page gate → control state → server guard.

## QA checklist (run before shipping any UI change)

Drive the real screens (light **and** dark), and check:

1. **Surfaces:** no bare transparent panel next to a white card; radii/shadows in sequence.
2. **Cursors:** hover every button, row action, tab, toggle → pointer. Every disabled control → not-allowed.
3. **Focus:** tab through the page → visible focus ring on every stop; logical order.
4. **Contrast:** no essential text in muted; text on fills is legible in both themes.
5. **States:** trigger loading, empty, and error for each data view; disabled controls explain themselves.
6. **Motion:** transitions feel calm; set OS "reduce motion" and confirm animations stop.
7. **Sync:** toggle the governing platform/plan setting and confirm the nav, page, control, and endpoint all agree.
8. **Responsive:** at mobile width nothing overflows the frame; the sidebar collapses to the slide-over.

Report findings as concrete, reproducible items (screen → element → expected vs. actual), most-severe first — like a QA engineer, not a vibe check.
