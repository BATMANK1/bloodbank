# Accessibility checklist (SPEC §9)

Audit done in Phase 8 (2026-12-02), in English and Arabic (RTL), on desktop and at 375px wide.
Rows marked "test" are checked automatically on every `php artisan test` run:

- `tests/Feature/AccessibilityTest.php`
- `tests/Feature/LocalizationTest.php`

## Rules checked on every page

| Rule | How it is met | Checked by |
|---|---|---|
| Every input has a label | `x-form.input/select/textarea` always render `<label for>`; raw filter fields have their own `<label for>` | test |
| Errors are linked to fields | form components set `aria-invalid="true"` and `aria-describedby="…-error"` (and `…-help`) | components |
| Tables have a caption and header scopes | `x-data-table` requires a caption; every `<th>` has `scope="col"` or `scope="row"` | test |
| Icons are decorative | every `<i class="bi …">` has `aria-hidden="true"`; icon-only buttons have visually hidden text or `aria-label` | test |
| Images have alt text | there are no content images; the rule is still enforced | test |
| Status is never colour alone | `x-status-badge` = colour + icon + text; low stock = icon + "(low)" text; eligibility = icon + text | components |
| Charts have a text alternative | `role="img"` + `aria-label` summary, a `<figcaption>` and a "View as table" toggle (`aria-expanded`, `aria-controls`) | test (DashboardTest) |
| Keyboard focus is visible | `:focus-visible` outline in `theme.css`; a thicker yellow/black ring in high-contrast mode | manual |
| Skip link | "Skip to main content" → `#main-content` (focusable `<main>`) on every layout | test |
| Flash messages are announced | `aria-live="polite"` region; errors use `role="alert"` | partial |
| No hard-coded English | Blade scan for text and `aria-label/title/alt/placeholder` outside `__()` | test |
| Same keys in English and Arabic | `lang/en` vs `lang/ar` (PHP and JSON), and no Arabic value left in English | test |

## Layout fixes made in Phase 8

**All pages (layouts)**

- **Language switcher**:
  - Each language is a small POST form. The active language has `aria-current` and a check icon.
  - Each option carries its own `lang` attribute, so screen readers pronounce "العربية" correctly.
- **Accessibility menu**:
  - "Larger text" and "High contrast" are real checkboxes with `role="switch"` and labels.
  - The choice is saved in `localStorage` and applied as a class on `<html>` before the page is drawn, so the page does not flash.
- **Navbar dropdowns** (language, accessibility, user menu) are `<button>` elements instead of `<a href="#" role="button">`, so Enter and Space both work.
- **Navbar order** follows SPEC §9: app name, language, accessibility, notifications, user.
- **Guest pages** (login, register, password reset) now have a navbar with the language switcher and the accessibility menu, inside a labelled `<nav>`.
- **Arabic**:
  - `<html lang="ar" dir="rtl">` and the RTL Bootstrap build.
  - Spacing uses `ms-/me-` only, so it flips automatically.
  - Arrow icons that point in a reading direction (log in, log out, issue units) get `bi-flip-rtl`.
- **Blood type codes** are wrapped in `<bdi>` (and end with `&lrm;` inside `<option>`), so "A+" is not shown as "+A" in RTL.
- **Phones (375px)**:
  - The sidebar is an offcanvas opened by the ☰ button.
  - The app name collapses to its icon, with the name kept for screen readers.
  - Small buttons get a 40px minimum height, so they are easy to tap.
  - Tables scroll sideways inside `.table-responsive`, and form columns stack.

## Page by page

| Page | Checked / fixed |
|---|---|
| Login, register, forgot/reset password | Labels and error links (components); language + accessibility menus added; login icon mirrored in RTL |
| Dashboard (admin, technician, donor, basic) | Stat cards: icon hidden, the label is the link text; charts: `role="img"`, summary, table toggle; canvas kept `dir="ltr"` so codes read correctly, axes mirrored in RTL; low-stock banner is `role="status"` with an icon + text; request codes don't wrap |
| Reports | Date fields labelled; every table has a caption with the period, `th scope`, a `<tfoot>` total row; values in `<bdi>`; CSV buttons have hidden text naming the table; print hides navigation and filters |
| Users, roles, hospitals, blood drives (lists and forms) | Filter fields labelled; role permission checkboxes have labels and "select all" per module; confirm dialogs have a title and description (`aria-labelledby`, `aria-describedby`) and return focus |
| Donors (list, show, create, edit), deferral dialog | Fields labelled with help text linked; eligibility shown with an icon + text; blood type in `<bdi>` |
| Appointments (staff list), my appointments, book | Status badges with icon + text; the action buttons name the donor/date in hidden text |
| Donations (record, list, show), screening | Refusal reasons in an alert list; marker checkboxes and processing radios in a `fieldset` with a `legend` |
| Inventory list, unit page, stock summary | Low cells say "(low)" in text next to the warning icon; cell links have hidden text "See the units, A+ Red cells"; discard dialog reopens with its error |
| Hospital requests (list, create, show, issue preview, slip) | Progress as text ("2 of 3 units issued") next to the bar; the issue icon is mirrored in RTL; the printable slip has a Print button and no menus |
| Notifications | The bell has hidden text "Notifications: 2 unread"; the badge number is `aria-hidden`; "Open" is a real button (POST) |
| My profile, my donor profile, my eligibility, my donations | Fields labelled; staff-only fields are shown as text, not disabled inputs |

## Still to check by a person

- A real screen reader (NVDA on Windows) on the dashboard charts and the confirm dialogs, in both languages.
- Keyboard only: open each dropdown and dialog, Tab through, and press Esc to close.
- Browser zoom at 200% together with "Larger text".
- Colour contrast of the warning badge and the chart colours in "High contrast" mode.
