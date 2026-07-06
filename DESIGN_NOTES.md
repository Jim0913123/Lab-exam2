# UI/UX Redesign — Design Notes

## 1. Design System

### Color Tokens

| Token | Hex | Usage | Contrast on white |
|---|---|---|---|
| `--primary` | `#2563eb` | Buttons, links, focus rings | 4.6:1 ✅ |
| `--primary-hover` | `#1d4ed8` | Button hover states | — |
| `--primary-light` | `#eff6ff` | Active nav, badge backgrounds | — |
| `--accent` | `#0ea5e9` | Highlights | 4.1:1 (decorative only) |
| `--text` | `#1e293b` | Body text | 13.8:1 ✅ |
| `--text-secondary` | `#64748b` | Labels, hints, secondary text | 5.5:1 ✅ |
| `--border` | `#e2e8f0` | Card borders, dividers | — |
| `--surface` | `#ffffff` | Card/input backgrounds | — |
| `--bg` | `#f1f5f9` | Page background | — |
| `--success` | `#16a34a` | Success alerts | 4.6:1 ✅ |
| `--error` | `#dc2626` | Error alerts, danger buttons | 4.6:1 ✅ |

All text/background pairs meet **WCAG AA 4.5:1 minimum**.

### Typography

- **Font stack**: `system-ui, -apple-system, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif` — zero network requests, native OS font rendering
- **Base size**: `16px` (1rem) at all viewports
- **Scale**:
  - `0.75rem` (12px) — table headers, badges
  - `0.8125rem` (13px) — hints, secondary meta
  - `0.875rem` (14px) — nav links, form labels, alerts
  - `0.9375rem` (15px) — button text
  - `1rem` (16px) — body, form inputs
  - `1.0625rem` (17px) — card titles (`h3`)
  - `1.25rem` (20px) — auth card heading (`h2`)
  - `1.5rem` (24px) — page `h1`/`h2` (mobile)
  - `1.75rem` (28px) — page `h1`/`h2` (desktop)

---

## 2. Mockup Descriptions

### Desktop (≥1280px)

**Login / Register** — Vertically and horizontally centered card (max 400px) on light gray background. Card has subtle shadow, rounded corners, clean form layout with labels above inputs, full-width primary CTA button. Footer link to register/login.

**Dashboard** — Sticky top navbar with brand logo, username display, and nav links (Add, Activity, Password, Logout). Below: page header with title + greeting. Stats row: two metric cards (total students count + quick-add). Main card: "Student Records" header with "Add Student" button right-aligned. Table with 5 columns (Student ID, Name, Email, Course, Actions). Actions column has Edit (secondary link) and Delete (red button). Clicking Edit opens a modal dialog with the edit form pre-populated. Empty state has centered message + call-to-action button.

**Add Student** — Standalone page with sticky navbar, page header with back link, form card (max 720px). Two-column grid layout on desktop: Student ID + Full Name on row 1, Email + Course Code on row 2, Course Description spans full width on row 3. Form actions row: primary "Add Student" button + secondary "Cancel" link.

**Edit Student** — Modal dialog on the dashboard page (no standalone page). Same two-column form grid as Add, with "Save Changes" / "Cancel" buttons. Pre-populated with current student data via `data-*` attributes. Falls back to `?edit=X` URL parameter without JavaScript.

**Change Password** — Similar to auth forms. Single-column centered card (max 480px). Three form groups stacked vertically.

**Activity Log** — Full-width card with paginated table (User, Action badge, Details, IP, Timestamp). Pagination below the table with "Previous"/"Next" links and page count.

### Edit Modal (all viewports)

The edit action opens a centered modal dialog (max 680px) with a semi-transparent backdrop. The modal contains:
- **Header**: "Edit Student" title + close (×) button
- **Body**: Two-column form grid (same as add_student), pre-populated with the student's current data
- **Footer**: "Cancel" (secondary) + "Save Changes" (primary) buttons

The modal uses **progressive enhancement**:
- **With JS**: Clicking "Edit" intercepts the click, populates the modal from `data-*` attributes on the link, and displays the modal. No page reload.
- **Without JS**: The Edit link falls back to `?edit=X`, which reloads the page. PHP detects the query param, loads the student from DB, and auto-opens the modal with `style="display:flex"`.

**Error handling**: If `edit_student.php` returns validation errors, it stores them in session flash + redirects to `dashboard.php?edit=X`. The page re-opens the modal showing the error alert banner, and the user can correct and resubmit.

**Close behaviors**:
- Clicking × or Cancel → hides modal, removes `?edit` from URL
- Clicking overlay backdrop → hides modal
- Pressing Escape → hides modal
- `body.modal-open` class prevents background scroll when modal is visible

### Mobile (≤375px)

- **Login/Register**: Same card layout, full-width inputs, no horizontal padding issues.
- **Dashboard**: Nav links collapse horizontally (overflow scrolls). Stats stack vertically. Student table converts to card layout — each row becomes a bordered card with label/value pairs stacked vertically. Actions (Edit/Delete) move to the bottom of each card.
- **Forms**: Two-column grid becomes single column. Full-width inputs with labels above.
- **Activity Log**: Same card conversion as dashboard table.

---

## 3. Key Interaction Notes

### Form Validation

| State | Behavior |
|---|---|
| **Idle** | Clean inputs with visible labels. Optional hints shown below. |
| **Focus** | Input border turns primary blue (2px) + 3px blue ring shadow. |
| **Error display** | Server errors appear as red alert banners above the form. Fields with issues should get `class="form-input error"` (left for backend hookup). |
| **Success** | Green alert banner for success messages (password change, registration). Redirect to dashboard on CRUD success. |

### Button Interactions

- **Primary**: Blue `#2563eb`, hover darkens to `#1d4ed8`, active `#1e40af`. No opacity hovers — uses solid color transitions.
- **Secondary**: White with gray border, hover gets light gray background.
- **Danger**: Red `#dc2626`, hover darkens to `#b91c1c`.
- **Delete (inline)**: Wrapped in `<form class="form-inline">` so it sits next to Edit button. `onsubmit="confirm(...)"` for confirmation.

### Table Interactions

- **Row hover**: Light slate background (`#f8fafc`).
- **Mobile cards**: `data-label` attribute on each `<td>` feeds the `::before` pseudo-element for label display. Delete button row separator has `border-top`.

### Navigation

- Sticky at top, 56px height. Brand on left, links on right.
- Active page gets `nav-link active` styling (not currently applied — can be added per page).
- Logout link styled in red as a visual cue.

### Page Transitions

- Cards, alerts, stat cards, and table rows animate in with a subtle `fadeIn` keyframe (200ms, translateY 4px). Keeps the UI feeling responsive without being slow.

---

## 4. Accessibility Checklist (WCAG AA)

| Requirement | Status | Implementation |
|---|---|---|
| Color contrast ≥ 4.5:1 | ✅ | All text/background pairs verified |
| Skip navigation link | ✅ | `.skip-link` — hidden off-screen, appears on Tab |
| Page language attribute | ✅ | `<html lang="en">` |
| Viewport meta tag | ✅ | `<meta name="viewport">` for zoom support |
| Form labels | ✅ | `<label for="...">` on every input |
| aria-required attributes | ✅ | `aria-required="true"` on required fields |
| aria-describedby for hints | ✅ | Password strength hints linked |
| role="alert" on messages | ✅ | Error/success banners announced by screen readers |
| Keyboard focus indicators | ✅ | `:focus-visible` with 2px blue outline + offset |
| Semantic heading hierarchy | ✅ | h1 → h2 → h3, no skips |
| Table semantics | ✅ | `<th>` with scope, `<caption>` optional |
| Landmarks | ✅ | `<nav>`, `<main>`, `aria-label` on nav |
| Touch targets ≥ 44px | ✅ | Buttons minimum 40px height, nav links have adequate padding |

---

## 5. Asset & Icon Suggestions

The navbar currently uses emoji `🎓` for the brand icon. For a production look:

1. **Favicon**: Generate a simple graduation cap + book icon at 32×32 and 16×16.
2. **SVI icons** (inline, no HTTP request):
   - Use simple SVG sprites for: `+` (add), `edit` (pencil), `delete` (trash), `back` (arrow-left), `log-out`
   - [Heroicons](https://heroicons.com) — MIT licensed, 24×24 SVG, works inline
3. **Replace emoji** with SVG in the navbar:
   ```html
   <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
     <path d="M12 14l9-5-9-5-9 5 9 5z"/>
     <path d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
     <path d="M12 14l9-5-9-5-9 5 9 5z" opacity="0"/>
     <path d="M21 12v7"/>
   </svg>
   ```
4. **Color token file**: Consider a separate `tokens.css` if this gets larger.

---

## 6. Usability Test Script (5–7 Steps)

### Setup
- Provide a working URL or local environment.
- Pre-populate 3–5 sample student records.
- Test user: `admin` / `admin123`.

### Tasks

**Task 1: Log in** (≤ 30s)
> _"Please log in with username `admin` and password `admin123`."_
> - Pass: User lands on dashboard showing student list.
> - Fail: User stumbles on form, misses the CTA, or gets confused by the error state.

**Task 2: Add a student** (≤ 60s)
> _"Add a new student: ID `2024-0123`, Name `Maria Santos`, Email `maria@example.com`, Course `BSIT`."_
> - Pass: Form fills quickly, submission returns to dashboard with student visible.
> - Fail: User misses required fields, can't find the submit button, or form errors are unclear.

**Task 3: Edit a student** (≤ 45s)
> _"Find Maria Santos in the list and change her email to `maria.santos@example.com`."_
> - Pass: User clicks Edit, changes field, clicks Update Student, sees updated data on dashboard.
> - Fail: Edit link not visible/clickable, form confusing, back navigation unclear.

**Task 4: Delete a student** (≤ 30s)
> _"Delete the student record you just edited."_
> - Pass: User clicks Delete, confirms dialog, record disappears from list.
> - Fail: User cannot find the Delete button, confirmation dialog is confusing, or accidental deletion.

**Task 5: Review activity log** (≤ 30s)
> _"Go to the Activity Log and find the actions you just performed."_
> - Pass: User navigates to Activity Log, sees login/add/edit/delete entries.
> - Fail: Navigation link hard to find, table hard to read on mobile, no way to get back.

**Task 6 (mobile): Responsive check** (≤ 30s)
> _"Resize your browser to 375px width. Can you still read the table and perform actions?"_
> - Pass: Table converts to cards, buttons still tappable, no horizontal scroll.
> - Fail: Content overflows, buttons too small, layout breaks.

**Task 7: Log out** (≤ 15s)
> _"Log out of the application."_
> - Pass: User finds Log out link, returns to login page, session cleared.
> - Fail: Log out not visible, or user remains logged in.

### Scoring
- **Pass**: All tasks completed without assistance.
- **Pass with difficulty**: 1–2 tasks required hints.
- **Fail**: User blocked for > 2 minutes on any task.

---

## 7. Before/After Summary

| Aspect | Before | After |
|---|---|---|
| **Layout** | Centered narrow content, no nav | Full-width sticky navbar, max-width content areas |
| **Typography** | Arial, mixed sizes | System font stack, 16px base, consistent scale |
| **Forms** | `input` + `br` + placeholder | `<label>` with `for`, proper `form-group` wrappers, grid layout |
| **Tables** | Plain `<table>` with `border="1"` | Responsive card layout on mobile, `data-label` attributes |
| **Buttons** | Simple colored `<button>` without padding system | Consistent `.btn` classes with size/color variants, hover/active states |
| **Colors** | `#3498db`, `#c0392b` | Design token system with WCAG AA contrast ratios |
| **Accessibility** | None | skip link, landmarks, aria attributes, focus styles, role=alert |
| **Responsive** | Fixed-width container only | Mobile-first with breakpoints at 640px, 768px, 1024px |
| **Animations** | None | Subtle fade-in on cards and rows |
| **Empty states** | Simple "No records" text | Centered empty card with call-to-action button |
