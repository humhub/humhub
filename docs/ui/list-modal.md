# List Modal

> Found in the design: "Show all" of a list in a table's row detail (a user's groups and Spaces, a
> group's members, an order's products), the members of a Space
> · Core: `humhub\widgets\modal\ListModal` (PHP, since 1.20)
> · Technology: **PHP**

A [Dialog](dialog.md) that **lists entries**: people, Spaces, groups, products. Each entry is one
row with its picture, its name and a sub line, and leads to its record. It answers "who / what is
in there?" without leaving the page, e.g. the "Show all" of a list in a
[Data Table](data-table.md)'s row detail.

Don't use it for:

- **Many records to search, sort or act on:** use a page with a [Data Table](data-table.md), and
  link it from the dialog (`more`).
- **Choosing entries:** use [Select & Pickers](select-pickers.md).

## Anatomy

| # | Part | Notes |
|---|---|---|
| 1 | **Title** | Says what is listed and of what: "**Groups** of Sample Alpha". |
| 2 | **Row** | Core's list row (`.hh-list`): the accent bar and background on hover, a line between rows. |
| 3 | **Picture** | The record's image (a user's or Space's picture), or an icon on a neutral square (a circle when the entry has neither). |
| 4 | **Name and sub line** | The name in bold, a sub line in the meta style (e.g. "Member since May 2026", a SKU). |
| 5 | **Chip** | Optional: a role or state ("Manager", "Owner"). |
| 6 | **Value** | Optional: plain text at the end of the row ("2 × 19.00 €"), never wrapped. |
| 7 | **More** | When not all entries are listed: a link to the page listing all ("All members"), or "and 5 more". |
| 8 | **Footer** | "Close". |

## Behaviour

- The list scrolls inside the dialog (`.modal-dialog-scrollable`).
- At most `ListModal::LIMIT` (100) entries. The action queries no more and gives the `total`;
  the rest is reached by `more` (`label`, `url`), or counted ("and N more") when there is no such
  page. There is no paging inside the dialog.
- A row with a `url` is a link that closes the dialog (`data-modal-close`) and opens the record;
  a row without one is text, without the hover.
- Long names wrap; the value keeps its line and the name gives way.

## Mobile

The dialog takes the full width minus a small margin, like every dialog. Rows keep their layout;
the name and sub line wrap.

## Accessibility

- The dialog is named by its title, and the focus returns to the control that opened it (e.g.
  "Show all 6: Groups") when it closes ([Dialog](dialog.md#accessibility)).
- The entries are a list (`<ul role="list">`): screen readers announce "list, 6 items".
- Each linked row is one link, named by its text: the name, the sub line, the chip and the value,
  in this order. The picture or icon is decorative (`aria-hidden`).
- Keyboard: Tab goes from row to row and to "Close"; Enter opens the record.
- Colours come from Bootstrap's tokens (`--bs-emphasis-color`, `--bs-secondary-color`,
  `--bs-secondary-bg`), so the rows have enough contrast in light, dark and high contrast.
- At 320px the rows reflow: the name and sub line wrap, nothing scrolls sideways.

## Markup and styles

The rows are core's list style: `.hh-list > ul > li > a` (`_list.scss`), so they look like the
other lists of people and Spaces (`UserListBox`, a Space's member list). Only what `.hh-list` does
not give has its own classes:

| Class | Element |
|---|---|
| `.hh-list.list-modal` | The list (`ul`, its markers and indent removed) |
| `.list-modal-entry` | A row: the link, or a `div` for an entry without a link (the row without the hover) |
| `.list-modal-image`, `.list-modal-icon` | The picture, or the icon on a neutral square |
| `.list-modal-text`, `.list-modal-name`, `.list-modal-sub` | The name and the sub line (the `meta` text style) |
| `.badge.badge-accent` | The chip |
| `.list-modal-value` | The value at the end of the row |
| `.list-modal-more` | The link to all entries, or "and N more" |

- **File:** `_list.scss`, behind `$prev-list`.

## Implementation in core

**PHP:** `humhub\widgets\modal\ListModal`, rendered by an action with `renderAjaxContent()` and
loaded into the global modal (a link with `data-action-click="ui.modal.load"`, or a list's
`showAllUrl` in a `DataTableRecordDetail`):

```php
$query = GroupDetail::managerQuery($group);
return $this->renderAjaxContent(ListModal::widget([
    // HTML: a translated string, its parameters encoded
    'title' => Yii::t('AdminModule.user', '<strong>Group managers</strong> of {name}', ['name' => Html::encode($group->name)]),
    'entries' => array_map(static fn(User $user): array => [
        'label' => $user->displayName,
        'url' => $user->getUrl(),
        'image' => Image::widget(['user' => $user, 'width' => 32, 'link' => false]),
        'meta' => $user->displayNameSub,
    ], (clone $query)->limit(ListModal::LIMIT)->all()),
    'total' => (int)$query->count(),
]));
```

| Property | Notes |
|---|---|
| `title` | HTML: a translated string with its first word bold, whose parameters the caller encodes |
| `entries` | Each `label`, and optionally `url`, `image` (HTML), `icon` (an icon name, without an image; `circle` without either), `meta` (the sub line), `badge` (the chip), `value` (plain text at the end) |
| `total` | All entries, when only the first `LIMIT` are given; by default the count of `entries` |
| `more` | `label` and `url` of the page listing all entries, linked when the list is cut |

Core uses it for the "Show all" dialogs of the administration's tables (a user's groups and
Spaces, a group's managers, subgroups and default Spaces, a Space's members, with a link to its
member administration when there are more).

**Related:** `user\widgets\UserListBox` and `space\widgets\ListBox` list users or Spaces of a
query with an AJAX pager, in the same `.hh-list` rows; the Vue `UserList` loads users page by page.
`ListModal` lists entries of any kind that the action already has.
