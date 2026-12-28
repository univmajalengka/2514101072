# DESIGN.md: Portal PPDB SMK Coding

## Design Read

Reading this as: vocational school admissions web application (PPDB SMK Coding) for prospective students and admissions staff, in a warm modern editorial-academic style, dial **ENERGY 2 / RHYTHM 2 / MOTION 1**.

- **Dial:** `ENERGY 2 / RHYTHM 2 / MOTION 1`
- **Brand Mark:** Typographic wordmark `SMK Coding` (Fraunces serif) paired with subtitle `Portal PPDB`.
- **Identity Motif:** Crisp 2px deep-ink top editorial rule paired with 1px warm stone hairline dividers and sequential section index markers (`01`, `02`, `03`).

## Color Tokens (WCAG AA Verified)

Active core palette: Deep Ink Navy (`#132030` / `#1B365D`) + Warm Paper Ground (`#F7F4EE`) + Terracotta Accent (`#B8431F` light / `#E5734E` dark).

| Token | Light Mode | Dark Mode | Purpose |
| :--- | :--- | :--- | :--- |
| `--bg-canvas` | `#F7F4EE` | `#0F1620` | Warm paper / deep night page ground to reduce eye fatigue during form entry |
| `--bg-surface` | `#FFFFFF` | `#172130` | Primary active reading and form surface |
| `--bg-subtle` | `#EFEAE0` | `#1F2B3D` | Table headers, code frames, and contextual callouts |
| `--ink-primary` | `#132030` | `#F2EFE9` | Primary body copy and headings (14.98:1 light / 15.83:1 dark) |
| `--ink-secondary` | `#465362` | `#B3BDC9` | Metadata, helper text, and table captions (7.15:1 light / 8.51:1 dark) |
| `--brand-navy` | `#1B365D` | `#93B4E2` | Structural editorial rules and active navigation emphasis |
| `--accent` | `#B8431F` | `#E5734E` | Single deliberate accent reserved for primary submit CTAs and active tab markers |
| `--accent-ink` | `#FFFFFF` | `#110B09` | Text on primary accent buttons (5.44:1 light / 6.41:1 dark) |
| `--accent-text` | `#A83A18` | `#F08C6A` | Accent links and section index numerals on canvas/surface (5.83:1+ light / 6.68:1+ dark) |
| `--border-subtle` | `#D8D1C4` | `#2D3B4F` | Structural hairline dividers between rows and sections |
| `--border-strong` | `#766E61` | `#7C8EA6` | Form input and button edges meeting 3:1+ non-text contrast (5.03:1 light / 4.84:1 dark) |

## Decision Log (R-31)

- **Color:** Warm ivory ground with deep ink navy and terracotta accent evokes an institutional academic prospectus rather than generic SaaS blue-purple templates.
- **Typography:** `Fraunces` (optical serif) gives headings institutional authority; `Plus Jakarta Sans` keeps Indonesian form labels and tables crisp; `IBM Plex Mono` is restricted strictly to PHP/SQL code and error messages.
- **Layout:** Asymmetric two-column split on the registration form pairs the active input sheet with reference rules; the admissions ledger uses a full-width ruled table that reflows into stacked cards on phones; the error report uses a filtered diagnostic list with side-by-side code comparisons.
- **Radius:** Restrained 4px on form controls/code blocks and 8px on primary buttons/sheets preserves structural clarity instead of uniform pills.
- **Elevation & Motion:** Flat surfaces grounded by hairline rules, reserving one shadow solely for the modal dialog and mobile menu sheet; motion is limited to 150ms hover/focus/state transitions and suppressed under `prefers-reduced-motion: reduce`.
