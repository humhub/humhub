# Nav Overflow

> Used by: the main menu of the [Top Bar](top-bar.md), [Pill Tabs](tabs.md), the
> [Section Menu](master-detail.md#section-menu) and the space and profile menus below `lg`
> · Core: `humhub\widgets\menu\MoreMenu`, `humhub.ui.navOverflow` (`humhub.ui.navOverflow.js`)
> · Technology: **PHP** with a small JS module

A horizontal menu never wraps and never sticks out of its box. With a mouse, the entries that
don't fit move, from the end, into a **"more" menu** at the end of the row, in their order; the
active entry always stays in the row, so the current page stays visible (with Groups active: Users,
Invitations, Groups, ☰). On a touch screen the row scrolls sideways instead. It is one mechanism
for every horizontal menu, at every width.

## Behaviour

- The row is laid out again when its box changes size, once the web fonts are loaded, when the
  pointer changes and when the active entry changes without a new page (the top bar keeps its
  place through a pjax navigation, `ui.navigation` asks for it). Rows loaded later (pjax, dialogs)
  work the same.
- A menu that is a column (the section, space and profile menus from `lg` up) keeps all its entries
  and the "more" menu stays hidden, even when a long label is wider than a narrow column: only a
  list whose `flex-direction` is a row moves entries. The script knows no breakpoint.
- Only an entry that is a single link moves. Another entry (a dropdown such as the space chooser, a
  widget) stays in the row.
- **Touch screens scroll:** where the pointer is a finger (`(hover: none), (pointer: coarse)`) the
  row scrolls sideways when it is dragged, with a hidden scrollbar, and the "more" menu stays
  hidden: a finger drags a row, a mouse has no sideways wheel. The active entry is scrolled into
  view. When the pointer changes (a tablet's keyboard with a trackpad), the row switches. The
  modifier `.nav-overflow-no-scroll` keeps the "more" menu on a touch screen too; no core menu sets
  it.
- **Edge fades:** a row that scrolls fades out over 2rem at each edge that has entries behind it
  (at its start only the end edge, in the middle both, at its end only the start edge), so the
  user sees that more follows and that the row can be swiped. The script sets them on scroll and
  on every layout. While a menu of one of its entries is open the row does not fade.
- **Before the script has run** the row already keeps to its box: what doesn't fit is cut off at
  its end (`overflow-x: clip`), the page never scrolls sideways. The script then only moves entries
  into the "more" menu, nothing below the row shifts.

## Accessibility

- The "more" menu is a Bootstrap dropdown. Its toggle is a `<button>` with `aria-haspopup="menu"`
  and `aria-expanded`, named "More" by its label, or, when only the icon shows, by `aria-label` and
  the native `title` of an icon-only toggle ([Context Menu](context-menu.md)).
- Enter, Space or ArrowDown opens it, the arrows move between the entries (a moved entry is a
  `.dropdown-item`), Escape closes it and returns the focus to the toggle
  ([Keyboard](keyboard.md#popups-and-escape)). The menu's entries are out of the tab order while it
  is closed.
- A moved entry keeps its link, icon, dot and attributes, `aria-current="page"` included; the
  active entry never moves. A focused entry that moves on a resize hands the focus to the toggle.
- Each menu keeps its own `<nav>` and its name. Labels in the menu wrap (reflow at 320px), in the
  row they stay on one line.
- The menu is placed in the viewport (Popper's `fixed` strategy), so no card, dialog or scrolling
  row cuts it off. An entry's own menu (the space chooser in the top bar) is fixed below its entry
  for the same reason.
- The row cuts off what sticks out sideways, so the keyboard focus ring of an entry is drawn inside
  it. Badges and dots stay inside the entry; tooltips are placed on the page.
- The edge fades are decorative (no ARIA). A partly faded entry is not a contrast issue: it is
  reached in full by scrolling, and an entry scrolled into view (the active one, a focused one)
  stops clear of the fades (`scroll-padding-inline`). In forced colours the mask still applies.

## Markup and styles

The menu is Bootstrap's **`.nav`** with the class `.nav-overflow`; its last item is the "more"
menu, rendered by `MoreMenu`:

```html
<nav aria-label="People">
    <ul class="nav nav-pills nav-overflow">
        <li class="nav-item"><a class="active nav-link" aria-current="page" href="…">Users</a></li>
        <li class="nav-item"><a class="nav-link" href="…">Groups</a></li>
        <!-- MoreMenu::widget(): shown by humhub.ui.navOverflow when entries don't fit; they move in as li > a.dropdown-item -->
        <li class="nav-item nav-overflow-more dropdown" hidden>
            <button type="button" class="nav-link" title="More" aria-haspopup="menu" aria-expanded="false"
                    data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-label="More">
                <i class="ti ti-menu-2" aria-hidden="true"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end"></ul>
        </li>
    </ul>
</nav>
```

| Class | Element |
|---|---|
| `.nav-overflow` | On the `ul.nav`: one row that never wraps, its labels on one line; what `humhub.ui.navOverflow` lays out |
| `.nav-overflow-no-scroll` | Modifier: the "more" menu on a touch screen too, instead of scrolling |
| `.nav-overflow-more` | The last item: the "more" menu (`hidden` until entries move into it), pinned to the end |
| `.has-start-fade`, `.has-end-fade` | Set by the script on a row that scrolls, while entries are hidden behind its start or end edge: that edge fades out |

- **File:** `_nav.scss`, behind `$prev-nav`. The look of the toggle is the `.nav-link` of its menu.
- **Sass variable:** `$nav-overflow-fade-width` (2rem), the width of an edge fade.
- The fade is a `mask-image` gradient on the list (`-webkit-mask-image` too, for Chrome before
  120), so the entries themselves become transparent over any background, light or dark. A mask
  also cuts off what the list's entries show outside it, even `position: fixed`, so the mask is
  dropped while an entry's menu is open (`:has(.show)`). Right to left the gradient turns
  (`:dir(rtl)`; Chrome before 120 lacks it).
- The list is measured against its box (its parent element), which is what the script observes.
  A list that is a flex item gets `min-width: 0`; one that has to fill a row (the top bar's) gets
  its room from its menu's styles (`flex: 1 1 0`).
- `overflow-x: clip` cuts off sideways only: the menus that hang below the entries still show. On a
  touch screen the list is `overflow-x: auto`, which cuts off below too; the "more" menu (Popper,
  `fixed`) and the top bar's entry menus (fixed by `_nav.scss`, no Popper in a `.navbar`) leave the
  list. An entry with its own menu in another list sets
  `data-bs-popper-config='{"strategy":"fixed"}'` on its toggle.

## Implementation in core

- **`humhub\widgets\menu\MoreMenu`** renders the item: `label` (the toggle's name, "More" by
  default), `icon` (`menu-2`), `showLabel` (the label below the icon, as in the top bar; otherwise
  only the icon shows).
- **`humhub.ui.navOverflow`** (in `CoreApiAsset`) finds `.nav-overflow` as a UI addition and
  watches the list's box with a `ResizeObserver`. Its `layout(list)` lays one list out again.
- Who uses it: `TopMenu` (`widgets/views/topNavigation.php`, `showLabel`; the list
  `#top-menu-nav.nav-overflow` is in the layout), `PillTabs` (`pill-tabs.php`), `SectionMenu` and
  `LeftNavigation` (`section-menu.php`).
- A theme overriding one of these views keeps the class on the `ul.nav` and ends it with
  `MoreMenu::widget()`. Without the item the row is left alone and overflows. A module that writes
  pill tabs by hand does the same (snippet in `docs/develop/module-migrate-1.20.md`); without the
  class its pills wrap. Only entries that are a single link move: tab buttons
  (`data-bs-toggle="tab"`) stay, so a strip of them is better left to wrap. A section menu
  rendered with a view of its own is named by `aria-label` (its title), since that view may not
  show the heading `aria-labelledby` would point at.
