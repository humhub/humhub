# Data Table

> Found in the design: Admin › People (Users), Admin › Spaces, Admin › Modules, component demo page (Users / Spaces / Invites)
> · Core: `DataTable.vue` (since 1.20) with `humhub\components\table\DataTable`; first page:
> Administration › Users
> · Technology: **Vue only**. It is mounted from PHP through a `VueWidget`.

One component for every table of records: users, spaces, modules, invitations, groups, log
entries. Rows always have the same shape: a main column (image, name, subtitle), a few typed
columns and row actions. Search, filters, sorting and paging run on the server and update the
table in place without a page reload.

Use it for any paginated, sortable or filterable list of records that share the same fields.
Don't use it for:

- **Card directories** (People, Spaces, Marketplace): use `EntityBrowser`.
- **Short lists without columns** (settings lists, a handful of entries): use plain list rows.
- **File and folder browsing:** use the item browser kit (`TileGrid`, `PathBar`).

![Data table anatomy](images/data-table-anatomy.svg)

## Anatomy

| # | Part | Notes |
|---|---|---|
| 1 | **Header** | Title and up to three icon buttons, in the order defined in [Page Header](page-header.md#actions): columns chooser, the one primary action (accent, e.g. "Add user"), overflow ⋮. When the table is the page's main content (admin), the host card can show the title, and the table then has no header of its own. |
| 2 | **Filter bar** | The core [Filter Bar](filter-bar.md), with search first. |
| 3 | **Column header** | Sticky. Sortable columns show ⇕, and the sorted column shows ↑ or ↓ in black. |
| 4 | **Select-all checkbox** | Only for tables with bulk actions. Covers the current page and has three states: none, some, all. |
| – | **Chevron** | After the checkboxes: checkbox · chevron · main column · … · ⋮. In a table with [row details](#row-detail) always there; in the others once a column has folded ([Mobile](#mobile)). It is the only control that expands a row. |
| 5 | **Main column** | Image (or, without one, the initials on the record's colour), name (link to the record) and a subtitle (e-mail, job title, description). Always visible. |
| 6–7 | **Typed columns** | See [Column types](#column-types). |
| 8 | **Row actions** | ⋮ when a row has an action (a single one too), nothing when it has none. |
| 9 | **Selection menu** | While rows are selected, the overflow ⋮ becomes a button showing the count ("2 ⋮"). It opens the bulk actions. |
| 10 | **Footer** | Count ("1–25 of 35 users"), pager, rows per page. |

Rows have no dividers. A row is set apart by its hover fill, and selected rows get a light
accent fill. Nothing ever scrolls sideways (see [Mobile](#mobile)).

**A click on a row's background does nothing**, in every table: it neither opens the record nor
expands the row. The record opens by its name (the link in the main cell) and by the row
actions (⋮); only the chevron expands and collapses a row. A click on a link, a button or a
field inside the row works as usual, and a click beside a checkbox, in its cell, selects the
row. The hover fill stays as a reading aid, without a pointer cursor.

The checkbox column comes first, then the chevron column. The header's "select all" checkbox sits
in the checkbox column too, so it stays above the rows' checkboxes, at the card's edge in every
table, whether the chevron column is there or not.

## Column types

![Column types](images/data-table-columns.svg)

| Type | Shows | Sortable | Filter | Typical mobile priority |
|---|---|---|---|---|
| **Main** | Image (avatar, space image), icon (e.g. an app's, on its colour) or initials, linked name, subtitle | yes | search | always visible |
| **Badge · status** | Uppercase badge whose tone comes with the value: success (Enabled), warning (Pending), danger (Blocked), info (Update available), neutral (Disabled) | yes | select | 1 |
| **Badge · category** | Neutral badge (group, source, type). When its column has a select filter, the badge is a button that sets that filter, and pressing it again clears it. | yes | select | 2–3 |
| **Number** | Tabular figures. A number may open a dialog, e.g. a space's member count opens the member list. | yes | — | 1–3 |
| **Date** | Date in the user's locale and format setting, with the full date and time on hover | yes | date | 3 |
| **Text** | One line with ellipsis (version, publisher, branch) | yes | text | 3 |
| **Person / Space** | Linked name with hover card, no image (owner, inviter, space) | yes | picker | 2–3 |
| **Selection** | Checkbox. Only present when the table has bulk actions, and always first. | — | — | always |
| **Actions** | One icon button or ⋮ | — | — | always |

The main column's name and subtitle and a text cell are cut off on one line with an ellipsis; while
cut off, their full text shows in the [tooltip](tooltip.md) (`data-tooltip="overflow"`). A text
cell with a `title` other than its text (e.g. a username) shows that title instead. A number or
text cell may carry a `tooltip` of its own, e.g. the first three managers behind a group's
manager count ("Sara Schuster, Max Mustermann, Anna Becker and 2 more"): core's tooltip, on a tab
stop of its own so that keyboard users get it, its text also visually hidden in the cell. It only
repeats what the record's page shows (tooltips don't exist on touch).

Each column declares a **priority** (1 = most important), which is used when space runs out. It
also declares whether it is **visible by default** or only on request via the columns chooser.

Not in the design yet: boolean (✓) columns, relative time ("3 days ago"), progress bars and
inline editing. See Open questions.

## Behaviour

### Sorting

- One column at a time. Clicking a sortable header cycles **ascending → descending → default
  order**.
- Empty values sort last in both directions.
- A sort change keeps the filters and returns to page 1.

### Search and filters

- Search and filters come from the [Filter Bar](filter-bar.md) and apply immediately. Any change
  returns to page 1, and the state is reflected in the URL.
- **Badges as filters:** a category badge whose column has a select filter sets that filter when
  pressed. The tooltip reads "Filter by Marketing".
- **Filters follow the columns:** a filter that belongs to a column (the column's `filter`) is
  shown only while its column is chosen; filters of no column (the search) always. A hidden
  filter is not applied, even with a value left in the URL; hiding a column with a set filter
  reloads the list without it.

### Columns chooser

![Columns chooser and bulk selection](images/data-table-selection.svg)

- The ▦ button opens a dialog with one switch per optional column, plus "Bulk select" when the
  table has bulk actions.
- **Column limit:** "Choose up to N columns" keeps rows readable. At the limit, the switches that
  are off are locked.
- A chosen column that has currently folded away because of the width is marked "Hidden at this
  width".
- **Reset** (back to the default columns, disabled while they are chosen) and **Save** (applies
  the choice); the × closes without saving.
- The choice is remembered per table and user.
- Only with something to choose: bulk actions, a column hidden by default, or more columns than
  the limit. Otherwise there is no ▦ and the table shows its default columns (e.g. the groups
  and modules tables).

### Selection and bulk actions

- The checkbox column appears only for tables with bulk actions, and only while "Bulk select" is
  on in the columns chooser (off by default; it counts towards the column limit).
- **Shift-click** selects a range.
- The header checkbox selects the current page. **"Select all 35"** in the selection menu selects
  every row that matches the current filters, across all pages.
- While rows are selected, the header's ⋮ becomes the **selection menu** with the count. It lists:
  - the bulk actions, with the number of rows each applies to ("Disable 2 users")
  - "Select all"
  - "Clear selection"
  - destructive actions last, in red
- A bulk action only applies to the selected rows that allow it.
- Rows that disappear because of a filter change are deselected.
- A screen reader announces the selection size.

### Row actions

- Each row only offers the actions allowed **for that row**. For example, "Disable" only on an
  enabled user, and no "Delete" on yourself.
- A row with actions shows ⋮, also for a single one, so the place and the look of the menu
  never change. The menu groups related actions with separators and puts destructive actions
  last in red.
- Offering is not authorising: the server lists only the actions it would allow, and the target
  of each action (its web route or endpoint) checks again when it is called. There is no
  generic row action endpoint.
- **Action kinds:**
  - link: open the record or an edit page
  - modal: open a form in a dialog
  - request: POST, then update or remove the row in place
- **Destructive flow:**
  1. A confirm dialog opens.
  2. The row shows a red outline ring while the request runs.
  3. On success the row collapses and slides out.
  4. On failure the ring disappears, and the server's message is shown as a toast.
- **Long-running actions** (e.g. updating a module) show a travelling accent arc around the row
  until the request is done.
- **Hide, don't disable:** a primary action that can't act on any row (e.g. "Update all" with no
  updates) is hidden.

### Paging

- Rows per page is fixed to **25 / 50 / 100**. The viewer's choice is remembered. It is hidden
  while there are no more than 25 rows, where it would change nothing.
- The pager shows at most 5 slots: `1 2 3 … 12`, `1 … 6 … 12` or `1 … 10 11 12`. Previous and
  next keep their place even when they can't act, so the numbers never jump. The pager is hidden
  when there is only one page. The current page is filled and in semibold: the light fill alone
  doesn't set it apart enough (WCAG 1.4.11).
- Count text: "1–25 of 35 users". When everything fits on one page it reads "8 users", and an
  empty table shows no count.
- A page change fades the rows (about 140ms) and scrolls the table's top into view.

### Row detail

A table shows a few columns. What a record has beyond them — an order's items, totals, payment,
shipping and notes — is its **row detail**: the row expands in place and shows it, without
opening the record.

- A table with row details has the chevron column at **every width** and on every page, the
  empty one and the loading skeleton included: the columns do not move from page to page. A row
  with a detail has the chevron in it; a row without one has none (unless columns are folded).
- The detail is loaded when the row is first expanded and kept: collapsing and expanding again
  asks nothing. The request carries the keys of the columns the row shows (`columns=name,groups,…`,
  folded ones included), so the detail leaves out what the row already shows; another choice of
  columns loads the open detail again.
- **It opens and closes as an accordion**, in CSS alone: the body of the details is a grid whose
  one row runs from `0fr` to `1fr` (its content's height) in the classes of Vue's
  `<Transition name="data-table-row-details">` (`.data-table-row-details-enter-from`, `-leave-to`),
  in the time and easing of Bootstrap's collapse (`$data-table-details-duration`, `-easing`, from
  `$transition-collapse`), the row fading meanwhile (Vue reads the duration on the row); the
  chevron turns (`$accordion-icon-transform`, `$accordion-icon-transition`). An open row closing
  because another one opens closes at once.
- **Another list collapses the rows:** a filter, sort, page or page size change.
- **The same list again keeps them open** and loads their details again, so the user stays
  where they were working: a refresh (`humhub:data-table:refresh`, e.g. after a dialog opened
  from a detail saved something), `reload()`, a bulk action, a row action. Only a row that is
  no longer in the list closes. This holds for the folded columns of every table too.
- While it loads, the row shows placeholder lines; when it failed, a message with "Retry".
- With folded columns, their label / value pairs come first, the detail below.
- **One row is open at a time:** expanding a row collapses the one that was open. The row the
  user expands keeps its place on the screen when the open row above it closes, so its chevron
  stays under the pointer.
- **Only the chevron expands a row** (and collapses it again), for the pointer and the
  keyboard. A click on the row's background does nothing; the record opens by its name, the
  link in the main cell. The row itself is no control.
- The chevron is an icon button as large as the row menu's ⋮ (`btn btn-ghost btn-icon-only`),
  and stands off the row's edge by the cell's padding (its column: `$data-table-details-column-width`). At rest it
  is the icon alone; hovered or pressed, no fill (the row's own hover fill shows through) but a bevel,
  `$data-table-details-toggle-hover-shadow`: a light top edge and a dark bottom one. The
  keyboard focus shows the focus ring.
- **An expanded row and its details are one block:** the row keeps the look of a hovered row
  (the light accent fill and the accent outline), its bottom corners and the details' top
  corners are square, and the outline goes on around the details, with nothing between them.
  The details keep their own, neutral background (`$data-table-details-bg`): the row is the
  block's coloured head, and what a module renders below sits on the surface it was made for.
  The same holds for a row expanded for its folded columns. A selected row keeps its
  selection fill while expanded.
- Content wider than the row scrolls sideways inside the detail. A Bootstrap `.row` inside a
  detail therefore uses a horizontal gutter no wider than the detail's padding (`gx-2` or
  smaller): with a wider one its negative margins stick out and a horizontal scrollbar appears.
  Do not wrap it in `overflow-hidden`: that clips the focus rings of the controls at the
  detail's edge.
- Use it for what reads as part of the record. A form, or content needing the page's width,
  belongs on the record's page or in a dialog.

#### A record's detail: `DataTableRecordDetail`

For the tables of records (users, Spaces, registrations…) core renders the detail with
`humhub\widgets\DataTableRecordDetail`: a quick preview of what an administrator needs most of
the time, not a detail page. A subclass per table fills it (core: `admin\widgets\UserDetail`,
`ApprovalDetail`, `SpaceDetail`, `GroupDetail`, `space\modules\manage\widgets\ApplicantDetail`)
in `init()` before calling `parent::init()`, which triggers `EVENT_INIT`, and the table's
`rowDetailUrl()` points to an action rendering it.

- **Read-only.** Actions stay in the ⋮ menu. The only links: to the record, to the items of a
  list, and "Show all N".
- **It complements the row, never repeats it.** Neither the main cell's name and subtitle (an
  e-mail address, a description: cut off there, its tooltip shows it in full) nor any column
  the row shows, folded ones included (they are above the detail): a fact or list whose
  `column` (by default its key) is one of the columns the table sends (`$columns`, from the
  request's `columns`) is left out, e.g. the groups of a user while the Groups column is shown,
  or a list of names while a column counts them. A section left empty goes.
- **Sections** (`$sections`, keyed by name, e.g. `['profile' => 'Profile', 'account' =>
  'Account']`): the facts grouped under titles; without sections, one titled "Details". A
  section inside another one (`'account' => ['title' => 'Account', 'in' => 'profile']`) goes in
  its box, below its facts, under an `<h5>` of the same look. Each list is a section of its
  own, after them.
- **Facts** (`$facts`, keyed by name, e.g. `'username'`): label / value pairs, in order —
  `label` (empty: a plain text under the section's title alone, e.g. a Space's About, cut off
  after five lines, `.data-table-record-text`; without a text, the section shows its title
  alone), and `value` (plain text) or `badge` (as a badge cell of the table: `text`, `tone`, and
  with the table's `filter` and its `value` a button setting that filter, "Filter by …"); `url` makes the value
  a link (a route or a URL you built, never user input); `wide` gives it the section's whole
  width (a message); `section` (the key of its section; without one, the section of the fact
  before it, so a fact inserted after `'username'` joins "Account"); `column` (the key of the
  column showing the same, when it differs from the fact's). A fact without a value is left
  out. A pair is never split.
- **Lists** (`$lists`, keyed by name, e.g. `'groups'`): each a section of its own, a
  `<section>` with an `<h4>` title — `title`, `help` (optional: what the list means, in the
  tooltip of an info icon after the title, a tab stop of its own named by that text), `items`
  (each `label`, `url`, `image` as HTML, `badge`: a chip such as "Manager", `value`: plain text at
  the end of the line such as "2 × 19.00 €", never wrapped, the name is cut first; the item shape
  of the dialog, whose `meta` and `icon` the list ignores), `total` (by default the number of `items`),
  `showAllUrl`, `empty` (the text of an empty list), `column` (as a fact's). The widget shows at most
  `LIST_LIMIT` (5) items: a subclass passes
  all items, or the first ones and their `total` when it limits a query. With more,
  "Show all N" (a small light button) opens `showAllUrl` in a dialog; a list without
  `showAllUrl` says how many more there are ("and 3 more").
- **Images** are rendered at the dialog's size (32px, e.g. `Image::widget(['width' => 32])`), so
  one item serves list and dialog; the list shows them at 1.5rem through
  `--hh-content-container-image-width` / `-height`.
- **Layout:** the sections side by side, each a box (`$data-table-record-section-bg`, a border,
  the radius) with its title: as many as fit, each at least `$data-table-record-section-width`
  (16rem) wide, but **at most three per line**; more go to the next line. Fewer share the width:
  two boxes half and half, one the whole width. In a section, the
  facts in two columns, the label above its value, each column as wide as its content while
  both fit, so a short one leaves its room to a long value. A subclass may change `LIST_LIMIT`.
- **One text size** (14px) for the values; the section titles in Meta's size at 600, in capitals; the labels in Meta's size and the secondary colour. **Long texts are cut off, not
  wrapped:** a value and a list item's name stay on one line with an ellipsis, a `wide` value
  on three lines; the full text stays in the DOM and shows in the
  [tooltip](tooltip.md) while it is cut off (`data-tooltip="overflow"`). A badge is not
  cut off.
- **Narrow** (the detail below `$data-table-record-narrow-width`, 30rem): only the sections of
  facts, one below the other, their facts in one column, then the link to the record (`$recordUrl`, `$recordLabel`, e.g.
  "Open account"). No lists.
- **"Show all" dialog:** the action of a list's `showAllUrl` renders a
  [List Modal](list-modal.md) (`humhub\widgets\modal\ListModal`) with `renderAjaxContent()`,
  its `entries` in the item shape of the lists.
- **Modules change sections, facts or lists on `EVENT_INIT`**: append with `[]`, insert after a
  key with `DataTableRecordDetail::insertAfter()` (at the end when the key is missing; a key
  that exists already keeps its entry), replace or remove by key (each detail's class names its
  keys). A fact after the username, in the "Account" part of the user's detail:

  ```php
  Event::on(UserDetail::class, UserDetail::EVENT_INIT, static function ($event): void {
      $event->sender->facts = DataTableRecordDetail::insertAfter($event->sender->facts, 'username', [
          'twofa' => ['label' => '2FA', 'badge' => ['text' => Yii::t('TwofaModule.base', 'On'), 'tone' => 'success']],
      ]);
  });
  ```

### Empty, loading and error states

- **Loading:** skeleton rows (image square and text lines with a shimmer) are rendered on the
  server as the island's placeholder, so the page doesn't jump when the table mounts.
- **Empty:** one line: "No results found." When filters are set, it adds a "Clear filters" link.
  A table can say what an empty list means instead (`DataTable::emptyText()`, e.g. "So far, no
  one has answered"): only while no filter is set; with filters, nothing matched them, and it is
  "No results found." with "Clear filters".
- **Error:** a failed page load replaces the rows with a message and "Retry". A failed row action
  shows a toast and leaves the row unchanged.

### Motion

When search, filter or sort changes the rows, they change in place:

- leaving rows collapse and slide 8px to the side
- new rows drop in 4px
- rows that stay move to their new position

An expanded row opens and closes as an accordion (see [Row detail](#row-detail)).

Reduced motion turns all of this into instant changes.

## Mobile

![Data table on a phone](images/data-table-mobile.svg)

- **Columns fold by priority.** The table measures its **own width**, not the viewport. When the
  columns no longer fit, the column with the lowest priority (highest number) leaves first. The
  main column, the checkbox and the actions never leave. A column comes back only when there is
  clearly enough room, so columns don't flicker at the threshold.
- **Expandable rows.** As soon as a column has folded away, every row gets a chevron (after
  the checkbox) that toggles its details. An expanded row shows the hidden columns as **label /
  value pairs**, rendered the same way as in the table (badges stay badges, links stay links). A
  [row detail](#row-detail) follows them, over the whole row, so it reflows at 320px like the
  rest; a record's detail then shows only its facts and the link to the record.
- **Nothing scrolls sideways.**
- **Filter bar:** folds behind the filter button ([Filter Bar](filter-bar.md)).
- **Footer:** count and rows per page share the first line, and the pager moves to its own line
  below. On very narrow widths the page numbers are replaced by "1 of 2" between the arrows.
- **Header actions** stay visible.

## Accessibility

- Table semantics: `role="table"`, rows, column headers and cells. The main cell is a
  `rowheader`.
- Sortable header: a button inside the column header. `aria-sort` is set on the sorted column,
  and the label states the next action ("Name, sort descending").
- Visually hidden headers for the checkbox ("Select all on this page"), chevron ("Details") and
  actions ("Actions") columns.
- Chevron: `aria-expanded` and `aria-controls`, labelled "Details for Emma Williams". Collapsed
  details are removed from the tab order. It is the accessible cue of the expanded state, and
  the only control, for the pointer and the keyboard alike: the look of an expanded row (fill,
  outline, the chevron turned up) only repeats it (no `tabindex`, no role, no click on the
  `<tr>`).
- The record is opened by its name: a link in the main cell, in the Tab order after the
  chevron.
- A record's detail (`DataTableRecordDetail`): each section a `<section aria-labelledby>` with
  an `<h4>`, its facts in a `<dl>`, chips as text. A text cut off keeps its full text in the DOM
  for assistive technology, and shows in its [tooltip](tooltip.md) on hover. "Show all N" is named "Show all N: Groups"; its dialog gives the focus back to it.
- Row detail: a `group` named by the row's main cell (`aria-labelledby`; in a table without a
  main column by `aria-label`, "Details for …"), right after its row
  in the reading and Tab order. Not a `region`: several open rows would fill the page's
  landmarks. Expanding leaves the focus on the chevron; Escape on the chevron
  collapses the row. `aria-busy` while the detail loads (with a visually hidden "Loading..."); a
  failed load is an `alert` with "Retry", which moves the focus back to the chevron. When a
  refresh renders an open detail again, the focus inside it moves to the row's chevron, and a
  dialog opened from it gives the focus back to that chevron when it closes
  (`humhub.ui.focus.handOver()`); the focus anywhere else is left alone, as is a dialog opened
  from elsewhere. The module
  that renders the detail is responsible for what is inside: headings below the page's levels
  (`h4` and deeper, or none), named controls, no fixed widths. Content wider than the row
  scrolls sideways inside the detail instead of being cut off.
- Row controls include the record's name: "Select Emma Williams", "More actions for Emma
  Williams", "Disable Emma Williams".
- Pager: `<nav aria-label="Users pages">`, "Previous page", "Next page", "Page 2" with
  `aria-current="page"`. "Previous page" and "Next page" hide on the first and last page; the
  focus on one goes to the current page.
- Live region for "2 selected" and for result counts after filtering.
- After an action the focus never falls to `<body>` ([Moving the focus](keyboard.md#moving-the-focus)),
  also when a dialog reloads the table. A row's action: the row's ⋮ menu (its first link or button
  without one), else the ⋮ of the row in its place or of the last row. A bulk action or "Clear
  selection": the checkbox of the page. Else the table's title, or the table. A focus the user
  moved on meanwhile stays. The footer's live region reads the new count.
- Focus rings are drawn inside the row so they are never clipped.

## Markup and styles

The table sits in a content card: Bootstrap's **`.card`** with **`.table`** inside. Class names and SCSS follow [Styling with Bootstrap 5](bootstrap.md).

```html
<section class="card content-card data-table">
    <div class="card-header">
        <div class="card-header-actions">…</div>      <!-- + · ⋮ (CardHeaderActions, DropdownMenu) -->
    </div>
    <div class="card-body">
        <div class="filter-bar">…</div>
        <div class="data-table-wrap">
            <table class="table table-hover" aria-label="Users">
                <thead><tr><th scope="col" aria-sort="ascending"><button class="data-table-sort active">Name …</button></th>…</tr></thead>
                <tbody>
                    <tr data-id="7">
                        <th scope="row" class="data-table-col-main"><div class="data-table-main">…</div></th>
                        <td class="data-table-col-badge"><button class="badge">Users</button></td>
                        <td class="data-table-col-date"><time datetime="…" title="…">Oct 25, 2026</time></td>
                        <td class="data-table-col-actions">…</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer data-table-footer">
        <span class="data-table-count">1–25 of 35 users</span>
        <label class="data-table-page-size">Rows per page <select class="form-select form-select-sm">…</select></label>
        <nav class="data-table-pager"><ul class="pagination pagination-sm">…</ul></nav>
    </div>
</section>
```

| Class | Element |
|---|---|
| `.card.content-card.data-table`, `.card-header`, `.card-header-actions`, `.card-body`, `.card-footer` | The [Content Card](card.md) |
| `.table.table-hover` | The table; rows without dividers, a hover fill |
| `.data-table-col-<type>` | A column's cells (`main`, `badge`, `date`, `number`, `text`, `details`, `actions`); all but the main column as narrow as their content |
| `.data-table-main`, `-main-image`, `-main-icon`, `-main-initials`, `-main-text`, `-main-name`, `-main-subtitle` (both `data-tooltip="overflow"`), `.data-table-text` (a text cell's text, cut off, `data-tooltip="overflow"`) | The main cell and a text cell (the row's header, `th scope="row"`); without an image, an icon (a Tabler name, e.g. an app's) or the initials |
| `.data-table-sort` (`.active`) | A sortable column's header button; `aria-sort` on the `<th>` |
| `.data-table-badges` | The badges of a badge cell (a plain `.badge`, a tone as `.badge-<tone>`); with a column filter each is a `<button>` |
| `tr.is-expanded` | An expanded row: the hover look, one block with its `.data-table-row-details` |
| `.data-table-details-toggle`, `.data-table-row-details`, `-row-details-body`, `-row-details-content` | With folded columns or a row detail: the chevron and the details row (a `<dl>` of the folded columns); the body whose height opens and closes (`.data-table-row-details-enter-*` / `-leave-*` on the row meanwhile), its padded content |
| `.data-table-row-detail`, `-row-detail-loading`, `-row-detail-error`, `-row-detail-content` | A row's own detail in the details row (`role="group"`): its placeholder, its error with "Retry", the server's HTML |
| `.data-table-record-detail`, `-record-sections`, `-record-section` (`.is-list`), `-record-section-title`, `-record-facts` (`.is-wide`), `-record-value` (`.is-badge`: a badge, not cut off), `-record-item-name`, `-record-item-value`, `-record-list-more`, `-record-link` | A record's detail (`DataTableRecordDetail`): the grid of sections (at most three per line), a section (`<section>`, a list's with `.is-list`), a title with its help icon, the facts (`<dl>`), a value cut off, an item's name and value, "and 3 more", the link to the record at the narrow width |
| `.data-table-skeleton`, `.data-table-message`, `.data-table-error` | Skeleton rows (`.placeholder-glow`), the empty or error row, a failed later page (`.alert`) |
| `.data-table-footer`, `-count`, `-page-size`, `-pager` | The footer; the pager is Bootstrap's `.pagination` |
| `tr.is-busy` | A row whose action is running |
| `.data-table-col-select`, `tr.table-active` | The checkboxes; a selected row (Bootstrap's `.table-active`, accent subtle) |
| `.data-table-bulk`, `.data-table-bulk-toggle` | The selection menu ("2 ⋮") in place of the header's ⋮ |

- **File:** `_data-table.scss`, behind `$prev-data-table`.
- **Sass variables:** `$data-table-gap`, `$data-table-main-image-size`, `$data-table-main-initials-bg|color|font-size`, `$data-table-main-icon-bg|color|font-size`,
  `$data-table-hover-bg`, `$data-table-details-bg`, `$data-table-detail-gap`, `$data-table-record-section-width`, `$data-table-record-section-gap`, `$data-table-record-section-padding`, `$data-table-record-section-bg`, `$data-table-record-section-border-color`, `$data-table-record-narrow-width`, `$data-table-details-toggle-hover-shadow`; the column headers are every table's (Meta's size at 600, [Typography](typography.md#special-cases-of-components)); the rest is Bootstrap's `.table`,
  `.pagination` and `.form-select`.

## Implementation in core

**Exists (1.20):**

- **Vue:** `DataTable` (`protected/humhub/vue/DataTable.vue`, cells in the internal
  `vue/table/TableCell.vue`, the details row of an expanded row in `vue/table/TableRowDetail.vue`).
  Props: `tableId`, `label`, `title`, `url`, `columns`, `actions`,
  `filters`, `headerActions`, `headerMenu`, `labels` (`{one, other, range}` count texts),
  `syncUrl` (never in a dialog: an island inside a `.modal` neither reads its filters from the
  page address nor writes them to it; a table inside a Vue `UiModal` of an island, which is
  teleported to the `<body>`, sets `syncUrl: false`), `rowDetail` (the table has row details:
  the chevron column at every width), `emptyText` (from `DataTable::emptyText()`, shown while no filter is set), and for the columns
  chooser `columnChoice`, `columnsUrl`, `maxColumns`. It reuses `FilterBar`, `HeaderActions` and `DropdownMenu` (the row menu's
  `menuId` is `<tableId>.row`, so modules can also register entries client-side).
- **Client-side row entries:** a module registers an entry for a table's row menu with
  `registerMenuEntry('<tableId>.row', {id, label, icon, sortOrder, condition, onClick})`;
  `condition` and `onClick` receive `{row}` (the row as the endpoint answered it). The row gets
  ⋮ as soon as an entry applies, also without server actions. Such an entry knows only what the
  row carries, so its endpoint checks the permission itself; actions the server decides on per
  row are `RowAction`s (`EVENT_INIT`).
- **PHP:** `humhub\components\table\DataTable` — the table's list (a `FilterableList`), its
  columns (`ColumnDefinition`: `key`, `type`, `label`, `priority`, `sort`, `filter`, and `value`
  for a column a module adds), its row actions (`RowAction`: `id`, `label`, `kind`, `url` per
  row, `icon`, `confirm`, `destructive`, `visible` per row) and `row($model)`:
  `{id, cells: {<column>: cell}, actions: [{id, url}]}`, with `detailUrl` for a record with a
  row detail. `definitions()` gives the component's
  `columns`, `actions` and `filters`. Modules change columns and actions on `EVENT_INIT`.
- **Row detail:** a table overrides `rowDetailUrl($model)` (a route or a local URL, `null` for a
  row without a detail). Its `definitions()` then carry `rowDetail: true` (the component's
  `rowDetail` prop: the chevron column belongs to the table, whatever the rows of a page; decided
  by `hasRowDetail()`, by default whether the class overrides `rowDetailUrl()`, so a base table
  overriding it for some of its subclasses only overrides `hasRowDetail()` too), each
  such row carries `detailUrl`, and the component loads it when the row is first expanded:

  ```php
  class OrderTable extends DataTable
  {
      protected function rowDetailUrl($model): array|string|null
      {
          return $model->canView() ? ['/shop/order/detail', 'id' => $model->id] : null;
      }
  }

  // The route: a view fragment without layout, and its own permission check
  public function actionDetail(int $id)
  {
      $order = $this->findOrder($id); // 404 / 403 as the record's page

      return $this->renderPartial('_detail', ['order' => $order]);
  }
  ```

  The component requests it with `GET` (`dataType: 'html'`), inserts the answer as it is and
  applies the UI additions to it (`v-additions`, as for every server-rendered fragment), so
  `data-action-*`, `data-ui-widget`, modal links and tooltips work inside. Its `<script>` tags
  do not run and assets a view registers are not loaded: behaviour belongs to modules and
  widgets the page already loads. A detail fragment must not contain Vue islands
  (`VueWidget`s): the additions are not torn down when the row collapses or its detail is
  rendered again, so an island would never be unmounted. The view escapes its output as any
  view does. The detail is
  kept per row until the rows load again; a `request` action replacing the row drops it (one
  removing the row closes it). An
  action inside the detail that changes the record (e.g. a form in a dialog) asks the table to
  load again with `humhub:data-table:refresh` and `{tableId}`: the row stays expanded and its
  detail is requested again.
- **Row action kinds:** `link` (opens the URL), `modal` (the global modal), `post` (a form POST
  to a web route, e.g. one answering with a redirect), `request` (an API call answering the new
  `row`, or `removed: true`; with neither — e.g. an action of another endpoint — the table
  reloads its page). `confirm` asks first. When the last row of a page goes, or a reload finds
  the page empty while other pages have rows, the table shows the page before.
- **After a row action:** once a `request` action succeeded, the table's root element
  dispatches the bubbling DOM event `humhub:data-table:row-action` with
  `detail: {tableId, actionId, rowId, response}` (`response`: the endpoint's answer). A page
  whose other blocks show what the row changed (e.g. the totals of an order) listens on an
  element containing the table and loads them again:

  ```js
  document.getElementById('order').addEventListener('humhub:data-table:row-action', (event) => {
      if (event.detail.actionId === 'delete') {
          // load the totals again
      }
  });
  ```

  It is not on HumHub's event bus (`humhub.event.on()` does not receive it). No event follows a
  cancelled confirmation, a failed request, a bulk action or the other kinds (`link` and `post`
  leave the page, a `modal` form reloads the table with `humhub:data-table:refresh`).
- **Page and endpoint:** `humhub\widgets\DataTableWidget` (the island, its skeleton placeholder
  and the columns choice; a table implements `createTable()`, `getUrl()`, `getLabel()` and
  optionally `getCountLabels()`, `getHeaderActions()`, `getHeaderMenu()`) and
  `humhub\components\api\DataTableController` (`GET` index: one page of rows, `page` /
  `pageSize` up to 100; `403` unless `DataTable::canAccess()`). Both create the table, so a
  module replacing it through the DI container changes page and endpoint alike.
- **Sorting:** sort keys of the list, offered by no select (`addSort($key, null)`): `sort=<key>`,
  descending `sort=-<key>`.
- **First consumer:** Administration › Users — `admin\widgets\UserTable` (the island and its
  skeleton placeholder, card title "Overview"), `admin\components\UserTable` (columns: name,
  source for administrators, status — a badge in the status's tone —, last login, and on request
  username, groups, registered; source and status sort and their badges set their filter; the
  status filter is optional — without it the enabled and deactivated accounts, the deleted ones
  only on request;
  actions with icons: edit, enable / disable, impersonate, view profile, delete), `admin\components\AdminUserList` and `GET /api/v2/admin/user`,
  `POST /api/v2/admin/user/<id>/enable|disable`.
- **Further consumers:** Administration › Groups (`admin\components\GroupTable`,
  `AdminGroupList`, `GET /api/v2/admin/group`: name with description, members, managers, type
  badges with Default / Protected; a group manager sees the groups they manage), Spaces
  (`SpaceTable`, `AdminSpaceList`, `GET /api/v2/admin/space`: name, members, visibility, status,
  and on request owner and created; modules add columns and filters on `EVENT_INIT`, e.g. the
  Enterprise Theme's category) and Modules (`ModuleTable`, `AdminModuleList` over the installed
  modules, `GET /api/v2/admin/module`: name, version, status; a row's id is the module id;
  enable is a `request` to `POST /api/v2/module/<id>/enable`). The module table asks the
  marketplace nothing: available updates are a hint above it (`AvailableModuleUpdatesInfo`, the
  count the hourly cron stores) linking to the marketplace.

- **API Access:** the OAuth clients and the grants of all users (Administration › Users ›
  Settings › Apps & API Access, `oauth\components\table\AdminClientTable`, `AdminGrantTable`,
  `GET /api/v2/admin/oauth-client|oauth-grant`) are embedded tables below the section's tabs; the
  grants are filtered by user, client, scope (full access counting for each) and type, and
  revoking all grants of the list (`all`) needs a filter.
- **Embedded:** inside another card, e.g. below a record's tabs (`DataTableWidget::$embedded`,
  the component's `embedded`): no card of its own, an `h3` title, on the outer card's padding.
  Only where the outer card has its own title and tabs (a record's card); below a page header
  the table is the card itself (as Users), so its title and tools share one header.
  The members of a group (Administration › Groups › Members, `admin\components\GroupMemberTable`,
  `GET /api/v2/admin/group/<id>/member`: name, role, member since; make / unmake group manager,
  remove, also in bulk; "Add members" opens a dialog) are an embedded table; those of a space
  (Space › Settings › Members, `space\modules\manage\components\SpaceMemberTable`,
  `GET /api/v2/space/<id>/member`: name, role, member since, last visit; another role, remove,
  also in bulk) are the card below the members' page header.
  The topics (Administration › Settings › Topics, a space's and the account's topic settings,
  `topic\components\TopicTable`, `GET /api/v2/admin/topic`, `/space/<id>/topic`,
  `/user/<id>/topic`: name, contents, sort order; edit, show contents, delete) are one embedded
  table, the container its property (none for the global topics).
  A table bound to a record takes it as a property (`group`, `space`, `container`) and its
  endpoint reads the record from the route.

- **Pending lists:** the pending registrations (Administration › Users › Pending registrations,
  a sub-page with a back arrow, `PendingRegistrationTable`, `GET /api/v2/admin/invite`: e-mail,
  invited by, source, created; resend, delete; exports in the ⋮ menu), the registrations
  awaiting approval (Users › Pending approvals, `ApprovalTable`, `GET /api/v2/admin/approval`:
  name, groups, registered, on request invited by, messages sent and each registration profile
  field; approve, message, decline in a dialog with the mail's text, in bulk too), and a
  space's open invitations and membership requests (`SpaceInvitationTable`,
  `SpaceApplicantTable`, `GET /api/v2/space/<id>/invitation|applicant`: cancel; accept,
  decline). These lists are mostly worked through in bulk: their checkboxes show by default
  (`DataTableWidget::$selectByDefault`).
- **Back arrow:** a table that is a sub-page shows the back arrow before its title
  (`DataTableWidget::$backUrl`, `$backLabel`), as a content card does.
- **Bulk endpoints:** `DataTableController::bulkAction($actionId, $findByIds, $apply, $message)`
  applies a row action with a `bulkUrl` to `ids` or `all` (the list's filters), skipping the rows
  that do not offer it, and answers `{done, skipped, message}`.
- **Errors:** a failed action shows the first message of its `422 {errors}` answer.
- **Bulk dialogs:** a bulk action that needs input first (e.g. the message to the selected
  registrations) is a `RowAction` with `bulkModal: true`: its `bulkUrl` is loaded into the global
  modal with `ids[]` (or `all` and the filters) in the query. After saving, the dialog asks the
  table to load its rows again: the event `humhub:data-table:refresh` with `{tableId}` (e.g. as
  `ModalClose`'s `script`).

- **Columns chooser:** ▦ in the header opens a dialog with a switch per optional column (a
  column's `visible` is its default) and "Bulk select" (key `_select`), as a list group with the
  switch at the end of each row; at most `maxColumns` (the others then locked; defaults beyond it
  are not shown), "Hidden at this width" for a chosen column folded away; Reset (disabled at the
  defaults) and Save.
  The choice is saved per user (`humhub\components\table\TableSettings`, a user setting,
  `PUT /api/v2/account/table/<tableId>`) and handed back by the page as `columnChoice`. The
  administration's user table shows source, status and last login by default and offers
  username, groups and registration on request, at most 3.

- **Selection and bulk actions:** for tables with a bulk action (a `RowAction` with a
  `bulkUrl`): a checkbox per row (Shift-click for a range), the page's checkbox (none, some,
  all), and while rows are selected the header's ⋮ becomes the selection menu ("2 ⋮") with each
  bulk action and the number of selected rows it applies to, "Select all 35" (every row of the
  filters, across pages) and "Clear selection". A bulk action is confirmed, POSTs `ids` (or `all`
  with the filters in the query) to its `bulkUrl`, which applies it to every selected row
  offering it and answers `{done, skipped, message}`; the table then reloads. A filter or sort
  change clears the selection, a page change keeps it. The administration's user table offers
  Enable and Disable in bulk (`POST /api/v2/admin/user/bulk/enable|disable`).

**Not yet (see Behaviour):** further bulk actions (deliberately: enable and disable only for
now), the row motion, the red ring of a destructive action in progress, "1 of 2" on very narrow
pagers.

- **Footer:** a grid: the count at the start, the pager in the middle, the rows per page at the
  end — the filter bar's `FilterSelect` (`.select-menu`) without clear X (`clearable: false`),
  opening upwards (`dropUp`), named "Rows per page" by `aria-label` and tooltip; on phones the
  pager below.
- **Hover:** a light accent fill (`--bs-accent-bg-subtle`) with a 1px accent outline and rounded
  ends (`$data-table-hover-bg`, `$data-table-hover-border-color`, `$data-table-hover-transition`;
  the outline joins Bootstrap's inset cell fill). The pager is Bootstrap's `.pagination` as square ghost buttons (`--bs-pagination-*`,
  `$data-table-pager-size`, `$data-table-pager-gap`), the current page filled; ‹ / › are hidden
  (`.invisible`, keeping their place) on the first / last page.
- **Island element:** `<data-table>` is a block (`display: block`, not behind `$prev-data-table`;
  a custom element is inline by default), so it takes a width given from outside: below a
  [page header](page-header.md) the table's card is as wide as the header, also where the
  container is no flex column.
- **Layout:** `table-layout: fixed` with a `<colgroup>`: checkbox and details 2rem, actions
  3.5rem, a narrow column (`ColumnDefinition::$narrow`, short values like a version)
  `$data-table-narrow-column-width` (7rem); of what these fixed columns leave, the main column
  gets twice as much as each other column (computed in pixels from the measured table and the
  `--hh-data-table-*-column-width` variables, as a table column ignores a `calc()` with
  percentages; with only narrow columns, the main column takes the rest); cells have `.5rem`
  padding (1rem between columns, none beside the checkbox), cut long text with
  "…", and a hovered or selected row has rounded ends. The main column's name is a link only as
  wide as its text, coloured when the pointer is on it. Variables: `$data-table-cell-padding-x/y`, `$data-table-side-column-width`, `$data-table-details-column-width`,
  `$data-table-actions-column-width`, `$data-table-row-border-radius`.
- **Switches:** Bootstrap's `.form-switch` (restored in `_form.scss` over HumHub's checkbox look,
  on in the accent colour) — for every switch, not only the chooser's.

**Replaces:** `humhub\widgets\GridView` on the pages that move to the table; the user list's
`UserActionColumn` and the space list's `SpaceSearch`, `SpaceGridView` and space grid columns
are deprecated, the module list's `InstalledModuleList` is removed. `GridView` stays for everything else until those pages are
migrated.

## Decisions

- **Column choice storage:** per user, the simplest way (a user setting, it follows the user
  across devices).
- **Rows per page:** fixed 25 / 50 / 100; the admin setting "Default pagination size" does not
  apply.
- **Number alignment:** every column, numbers included, is aligned to the start.
- **Density:** no compact density, one row height.
- **Export:** over all records for now (not the table's filters or chosen columns).
- **Row click (1.20, #8858):** a click on a row's background does nothing, in every table. The
  record opens by its name and the row actions; only the chevron, after the checkbox, expands a
  row. Consistent, predictable behaviour across all tables, whether a row
  holds other interactive elements or not: a row that sometimes opens a page and sometimes
  expands would be a guess.
- **Record detail:** titled sections, at most three per line, as in the design system (DSv2):
  grouped facts read better than facts flowing in columns, and three columns leave each value
  room. It complements the row: nothing the row shows is repeated, the columns the user chose
  included (the table sends them). Long texts cut off with the full text in the tooltip.
- **Motion of an expanded row:** the accordion's (Bootstrap's collapse and its turning chevron),
  so an expanding row looks like every other disclosure in HumHub.
- **Expanded look:** the hover look, kept — no new colour — with the outline around row and
  details as one block; the details stay on their neutral background.
- **Row detail:** HTML rendered by the server, not typed cells: what a record has beyond its
  columns differs per table (an order's items, an invoice link, notes), and the module already
  has that view. One URL per row, decided by the table class (`rowDetailUrl()`), loaded on
  demand so the list's request stays as small as before. Whether the table has the chevron
  column is the table's own property (its class overrides `rowDetailUrl()`), not that of the
  rows on the page, so the layout and the folding are the same on every page. Core reads the
  override itself (reflection, the default of `hasRowDetail()`): one method to override, no
  second switch to keep in sync.
- **Expanded rows:** the same list loaded again (refresh, `reload()`, after a bulk or row
  action) keeps them open; another list (filter, sort, page, page size) collapses them.

## Open questions

1. **Missing column types:** do we need boolean, relative time or progress columns for the first
   tables? Relative time is used elsewhere in HumHub.
