---
name: eco-and-calm-theme
description: Apply the Eco & Calm design theme (deep forest sidebar, soft cream canvas, pure white cards, emerald buttons, dark charcoal text, semantic status tokens, anti-generic layout rules, balanced spacing, and logical element placement) to UI components, dashboards, and web apps. Use when building, styling, or refactoring front-end interfaces, Tailwind classes, CSS variables, or design tokens for the Eco & Calm system.
---

# eco-and-calm-theme

Apply a trustworthy, organic, and calm visual system with intentional, non-generic layout craft, balanced spacing, and logical element placement across front-end components and layouts.

## When to Use

Use this skill when:

- Creating or styling dashboards, forms, tables, sidebars, or cards in the Eco & Calm aesthetic
- Refactoring existing UI components to match Option 3 (Eco & Calm)
- Generating Tailwind CSS utility classes, CSS custom properties, or component style guides for the system

## Steps

1. Establish the surface hierarchy so navigation feels grounded while content stays light and legible:
   - Sidebar / Navigation rail: `bg-emerald-950` with light text (`text-emerald-50` or `text-white`) and subtle emerald hover/active states (`hover:bg-emerald-900`, `bg-emerald-800/80`)
   - Main application canvas: `bg-neutral-50`
   - Cards, panels, and modals: `bg-white` with a soft border (`border-neutral-200` or `border-emerald-900/10`) and gentle elevation

2. Apply typography and interactive accents consistently:
   - Primary body and heading text on light surfaces: `text-neutral-800` for high-contrast, calm readability, paired with `text-neutral-600` or `text-neutral-500` for secondary metadata
   - Primary action buttons: `bg-emerald-600 hover:bg-emerald-700 text-white` with accessible focus rings (`focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2`)

3. Map semantic status indicators so states are immediately scannable without harsh neon glare:
   - Overdue / Critical: `text-red-700` (with soft `bg-red-50` and `border-red-200` when rendering status badges or pills)
   - Needs Attention / Warning: `text-yellow-600` (with soft `bg-yellow-50` and `border-yellow-200` when rendering status badges or pills)
   - Available / Healthy / Complete: `text-green-600` (with soft `bg-green-50` and `border-green-200` when rendering status badges or pills)

4. Avoid generic AI/SaaS dashboard templates by shaping layout and density intentionally:
   - Break out of uniform four-card metric rows and boxy center-aligned hero banners. Use asymmetric grids, quiet header bars, and domain-specific workspaces (such as a compact filter rail above a high-readability record list or a split detail drawer).
   - Give primary data tables, queues, or records room to breathe with generous row padding, clear scannable columns, and inline status badges rather than cramming multi-line widgets into every cell.
   - Pair editorial or domain headings with crisp tabular numerals (`tabular-nums`) for counts, dates, and balances so columns align cleanly without looking like a generic SaaS template.
   - Keep decorative chrome minimal: avoid stacked drop shadows, gradient glow cards, pulsing status dots everywhere, or repetitive icon boxes around every label.

5. Balance spacing and place UI elements where users naturally expect them:
   - Eliminate awkward dead zones and half-empty void columns by letting primary work surfaces (tables, queues, active records, or editors) expand across available width or pair naturally with contextual inspector panels.
   - Keep breathing room generous without feeling cramped: use consistent section gaps (`gap-5` or `gap-6`), comfortable card padding (`p-5` or `p-6`), clear cell spacing, and clean separation between controls and data.
   - Place global search, primary actions, and view toggles in the top workspace header; keep filters close to the list or table they control; place row-level actions or item details adjacent to the selected record rather than floating far away.

6. Verify contrast and visual restraint:
   - Keep backgrounds calm (`bg-neutral-50` and `bg-white`) and reserve saturated emerald for primary calls to action and deep forest for navigation anchors.
   - Ensure text and badges meet readability contrast against their respective card or pill backgrounds.

## Gotchas

- Avoid putting dark forest (`bg-emerald-950`) across entire page canvases; keep it focused on the sidebar or navigation chrome so the main workspace remains airy and calm.
- Avoid mixing status palettes from other themes (such as rose, amber, indigo, or teal) unless explicitly requested.
- Avoid defaulting to generic "SaaS starter" layouts (cookie-cutter KPI strips, heavy card borders around every tiny element, or unrequested marketing sidebars).
- Avoid leaving large empty side panels or bottom voids when no secondary content exists, and avoid packing dense text, badges, and buttons tightly together in small containers.
- When using `text-yellow-600` on light surfaces, pair it with a light tinted pill (`bg-yellow-50`) or bold label weight if small text needs extra legibility.