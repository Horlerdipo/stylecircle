# UI / design system

Style Circle uses a cream + violet editorial palette borrowed from Clothsy
(`#faf7f3` canvas, `#5b21e8` primary, `#e14d4d` “no”, `#e6c34a` sparks),
Playfair Display for display type and Inter for UI.

## Tokens

Defined in `tailwind.config.js`:

- colors: `cream`, `cream-2`, `paper`, `ink`, `ink-2`, `muted`, `muted-2`,
  `violet`, `violet-2`, `violet-deep`, `navy`, `lav-1/2/3`, `line`, `line-2`,
  `coral`, `gold`
- radii: `rounded-card` (28px), `rounded-panel` (18px), `rounded-pill`
- shadows: `shadow-card`, `shadow-float`, `shadow-glow`
- fonts: `font-sans` (Inter), `font-display` (Playfair Display)
- animations: `animate-floaty`, `animate-pop`, `animate-shimmer`, `animate-confetti`

## Components

`resources/js/Components/ui/`

| Component | Use |
| --- | --- |
| `Button` | primary / dark / soft / ghost / coral / quiet variants |
| `Card` | white surface with the shared radius and shadow |
| `Chip` | violet, solid, gold, coral, cream, ink, green labels |
| `Avatar` | initials with a deterministic palette, optional online ring |
| `Meter` | yes/no verdict bar |
| `Skeleton` | shimmer placeholder |
| `EmptyState` | friendly empty state with an action |
| `Confetti` | CSS-only celebration, respects reduced motion |
| `Logo` | sparkle mark + wordmark |

Legacy Breeze components (`PrimaryButton`, `TextInput`, `InputLabel`,
`InputError`, `Checkbox`) are restyled to the same tokens so auth and profile
screens stay consistent.

## Principles

1. Mobile first: base classes are the phone layout; `sm`/`lg` add density.
2. Cream canvas, lavender surfaces, violet actions; coral only for “no” or
   errors; gold for sparks/verdicts.
3. One playful moment per screen (float, confetti, count-up), never two.
4. Touch targets at least 44px; visible focus rings; `aria-live` for live
   tallies and comments.
5. Copy is warm and specific (“Ask the circle”, “Your turn”) — never
   “Submit”/“Confirm”.
