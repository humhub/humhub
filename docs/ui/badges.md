# Badges & Status

> Found in the design: Admin › People (status, group and source badges; menu counts; tab dots),
> Admin › Communication (CORE / CALENDAR badges), Admin › Modules, Tasks (priority), top bar
> (unread dots), directory cards (tags), Marketplace (module badges)
> · Core: `humhub\widgets\bootstrap\Badge`; card tags, filter count and marketplace badges in Vue
> · Technology: **Both**. The same small markers are needed in PHP views and in Vue islands.

Small, non-interactive markers that state something about an item. There are five families,
each with **one job**. Choosing the family by its job, not by its look, keeps colours
meaningful across 100 pages.

![Badges and status overview](images/badges-overview.svg)

## Families

| Family | Job | Look | Examples |
|---|---|---|---|
| **1 Badge** | A **state** or a **fact** about the item, always as a word | Uppercase, small, semibold, fully rounded. Toned for states, neutral for facts. | ENABLED, PENDING, FAILED · SALES, OKTA, CORE |
| **2 Priority / Tag** | A rank (priority), or a keyword that groups items (tag) | Like badges. Priority uses three tones, tags are always neutral. | LOW, MID, HIGH · LEADERSHIP, TEAM |
| **3 Count badge** | **How many** items are waiting for action | A pale red badge with the number, fully rounded; on the top bar's buttons solid red | People ⑦, Modules ③, 9+ |
| **4 Dot** | **That** something is there, without a number | 6–8px circle. Red = waiting / unread, accent = unsaved. | Invitations •, 🔔•, Notification Kinds • |
| **5 Marketplace badge** | A module's type, featured state or available update | Outlined pill in the type's brand colour, star, ↑ version | OFFICIAL, PARTNER, ★, ↑ 1.4.2 |

## Rules

### Badge tones are a closed set

| Tone | PHP | Means | Examples |
|---|---|---|---|
| **neutral** | `Badge::neutral()` | a fact, or a state that was **chosen** | Disabled, Archived, Inactive, SALES, CORE |
| **success** | `Badge::success()` | healthy, active, done | Enabled, Active, Connected, Completed |
| **info** | `Badge::info()` | information worth noticing | Update available, Beta, Public, In progress |
| **warning** | `Badge::warning()` | needs attention or action | Pending, Expires soon, Draft, Scheduled |
| **danger** | `Badge::danger()` | an error or a failure | Failed, Rejected, Deleted, Overdue |

- **"Off" is not an error.** A disabled user or an archived space is a deliberate choice, so it
  gets the neutral tone, not danger.
- No other colours. A module that needs a new meaning maps it to one of these five. Accent is no tone: it only marks
  a selection (see Count badges). Primary, secondary, light and dark are no badge colours either. Only the
  Marketplace's badges have colours of their own (see Open questions).
- A tone is a pale fill with strong text of the same colour, never a solid fill: a solid badge would shout
  louder than everything around it. The one exception are the unread counts in the top bar (see Count badges).
- Badges are real text. The uppercase comes from CSS, so screen readers read normal case.
- One component for every badge: `.badge` with a tone. An icon beside the text is centred on it; an
  icon alone is `.badge.badge-icon-only`, a circle as high as a badge with text (the Marketplace's
  featured star). Modules never size or shape a badge themselves.

### A badge after a title

A badge that qualifies a title ("Comments CORE", "Links MOBILE APP") sits **on the title's line**,
directly after it. It wraps with the title and never gets a line of its own.

### Badges as filter buttons

In a [Data Table](data-table.md) or [Entity Browser](entity-browser.md), a category badge or tag can
be a button that filters the list by its value. It then gets a hover edge, a pointer cursor and the
tooltip "Filter by Marketing". Elsewhere badges are not interactive.

A badge's tooltip is the shared [Tooltip](tooltip.md) (`data-bs-toggle="tooltip"` with `data-bs-title`),
never the native `title`, also in Vue.

### Count badges: one number per place

![Count on the menu entry, dots on the tabs](images/badges-count-vs-dot.svg)

- The **menu entry** that leads into a section shows the **sum** of what waits inside it
  (People ⑦ = 4 invitations + 3 approvals).
- **Inside** the section, the pages only show a **dot**. The same number is never shown twice.
- **Never 0:** without anything waiting, the badge is not rendered.
- Large numbers shorten to "9+" (or "99+" where there is room).
- A count is a pale `danger` badge, except the unread counts on the top bar's buttons (notifications,
  messages): the one solid badge, red with white text, so that what waits stands out.
- A count of a **selection** (e.g. the filter toggle's "Filters 2") is not a waiting count. It
  uses the accent colour, not red.

### Dots

| Dot | Colour | Where |
|---|---|---|
| Waiting | red | Tabs and pages that contain something to handle |
| Unread | red, with a white ring | Icon buttons in the top bar (messages, notifications) |
| Unsaved | accent | Accordion groups, role tabs, any section with unsaved changes |

Every dot carries visually hidden text ("4 waiting", "unread messages", "unsaved changes").
Colour is never the only signal. In the dark mode and in high contrast a dot takes its colour as text
(`--hh-danger-fg`, `--hh-accent-fg`): the fill is made readable for white text, which leaves it
below 3:1 on a dark surface (WCAG 1.4.11).

## Mobile

- No breakpoints. Badges truncate with an ellipsis inside narrow table columns.
- With larger text settings, filter badges grow to at least 24px height, so they stay easy to tap.

## Accessibility

- Badges and tags: plain text. As filter buttons: `<button>` with "Filter by …".
- Count badges: the number plus hidden context ("7 waiting"), or included in the link's
  accessible name ("People, 7 waiting").
- Dots: hidden text, as above. Dots that appear later (new unread) fade and scale in. Reduced
  motion shows them at once.
- Contrast: toned badges use a strong text colour on a light fill of the same tone, at least 4.5:1 for every theme
  colour an administrator sets, 7:1 in high contrast.

## Markup and styles

All families are Bootstrap's **`.badge`**. A plain `.badge` is **neutral**; a tone is one
modifier `.badge-<tone>`, generated in a loop over `$badge-tones` from the theme's subtle colours,
so custom brand colours work. Its text reaches 4.5:1 on the fill for every colour (`hh-readable()` in `maps.scss`),
7:1 in high contrast (`_root.scss`). The look never depends on utilities such as `.text-bg-*`. Class names and SCSS follow [Styling with Bootstrap 5](bootstrap.md).

| Family | Classes | Notes |
|---|---|---|
| Status badge, fact badge | `.badge` (neutral) or `.badge.badge-<tone>` (`success`, `info`, `warning`, `danger`) | Subtle fill and text from `--bs-<colour>-bg-subtle` / `--bs-<colour>-text-emphasis`; neutral from `--bs-secondary-bg` / `--hh-secondary-fg` (`$badge-color`) |
| Priority | `.badge.badge-<tone>` | low → info, mid → warning, high → danger |
| Tag | `.badge` (neutral) | Clickable tags are `<a>` or `<button>`: an edge in their colour on hover, the focus ring on focus |
| Count | Planned: `.badge.badge-count`, a pale danger pill (with `.badge-accent` for a selection); today `.badge.badge-danger` | Never rendered for 0. In the top bar's buttons solid red (`_topbar.scss`) |
| Dot | `.badge-dot.badge-dot-waiting` (red) / `.badge-dot-unsaved` (accent) | Empty element with visually hidden text inside; the dot is `position: relative`, so that text stays with it in a strip that scrolls sideways |

```html
<span class="badge badge-success">Enabled</span>
<span class="badge">Sales</span>
<span class="badge badge-danger">7<span class="visually-hidden"> waiting</span></span>
<span class="badge-dot badge-dot-waiting"><span class="visually-hidden">3 waiting</span></span>
```

- **File:** `_badge.scss`, behind `$prev-badge`. Implemented so far: the dots (`.badge-dot`, red;
  `.badge-dot-unsaved`, accent; `$badge-dot-size`; first user: the unsaved groups of
  `ActiveForm::beginCollapsibleFields()`), the neutral plain `.badge`
  (`$badge-color` and the background), the tones `.badge-<tone>` for the colours in
  `$badge-tones` (`accent`, `success`, `info`, `warning`, `danger`; `accent` only to mark a selection) and clickable
  badges. There is no `.badge-light` / `-dark` / `-primary` / `-secondary` / `-neutral`. A badge with only a background
  utility (`badge bg-success`) or Bootstrap's `.text-bg-*` gets the theme's contrast colour as text;
  core no longer renders either. The unread counts of the top bar are solid in `_topbar.scss`.
- **Sass variables:** Bootstrap's `$badge-font-size`, `$badge-font-weight`, `$badge-padding-x/y`,
  `$badge-border-radius` (HumHub: 600 and fully rounded, [Bootstrap overrides](bootstrap.md)); plus
  `$badge-dot-size`.

## Implementation in core

**PHP:** `humhub\widgets\bootstrap\Badge` is the one badge of the PHP views. Its methods are named after what a
badge means, the tones above: `neutral()`, `success()`, `info()`, `warning()`, `danger()`. A tone renders
`.badge-<tone>`, `neutral()` the plain `.badge`, never Bootstrap's solid `.text-bg-*`.

```php
Badge::neutral(Yii::t('AdminModule.user', 'Default'));     // <span class="badge">
Badge::success(Yii::t('UserModule.base', 'Enabled'));      // <span class="badge badge-success">
Badge::warning(Yii::t('ContentModule.base', 'Draft'));     // <span class="badge badge-warning">
```

- `Badge::instance($label, $color)` takes the tone as a string, e.g. from a module's map of states; `neutral` and any
  other colour render the plain `.badge`.
- `Badge::none()` is a badge without a colour whose look the caller sets itself, e.g. `TopicBadge`.
- Bootstrap's colours are no badges: `primary()`, `secondary()`, `accent()`, `light()` and `dark()` are deprecated
  (`DeprecatedBadgeColorsTrait`) and render like `neutral()`.
- `Button::asBadge()` (a clickable badge) takes the same tones.

**Vue:** the same classes. A column of type `badge` of a [Data Table](data-table.md) renders them from
its cells (`{text, tone}`, the tone `neutral` or none the plain `.badge`), the [Entity Card](entity-card.md) its tags.

Uses whose job is still open:

| Today | Job | Becomes |
|---|---|---|
| `ContentActiveRecord` labels: `Badge::danger('Pinned')`, `Badge::warning('Archived')`, `Badge::info('Public')`, `Badge::neutral($contentName)` | Facts about content | Pale tones for now; Pinned and Archived get other tones later. See Open questions. |
| Marketplace `Events`: `Badge::neutral($count)` in a menu label | Waiting count | **Count badge** on the menu entry, **dot** on tabs (see [Pill Tabs](tabs.md)); `AdminMenu` and `UserMenu` already show the dot (`MenuLink::$count`) |
| `topic\widgets\TopicBadge` | Topic | Stays a topic badge (own spec for the stream) |

**Proposal for what is still open:**

- **PHP:** `Badge` stays the widget of every badge. A count and a dot get small widgets of their own:

```php
CountBadge::widget(['count' => 7, 'label' => Yii::t('base', '{n} waiting')]);  // renders nothing for 0
Dot::waiting(Yii::t('base', '{n} waiting', ['n' => 4]));
Dot::unsaved();
```

- **Menus:** `MenuLink` gets a `badge` (count) and an `indicator` (dot) instead of badge HTML
  concatenated into the label. See the open question in [Pill Tabs](tabs.md).
- **Vue:** small `CountBadge` and `Dot` components with the same classes.

## Open questions

1. **Content labels on wall entries:** Pinned, Archived, Public, content type and Draft are pale
   badges. Which tones do Pinned and Archived get in the new stream design?
2. **"9+" or "99+":** where is the cutoff?
3. **Priority "none":** should tasks without a priority show nothing, or a neutral badge?
4. **Marketplace badges:** the one place with colours of their own (official accent, PRO warning,
   partner success, update info, featured star danger, others neutral). Keep it so, or turn types into
   neutral badges with a brand-coloured edge?
