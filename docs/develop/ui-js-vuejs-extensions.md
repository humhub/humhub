# Extending Vue.js Islands

> Part of the [Vue.js integration](ui-js-vuejs.md) documentation. This chapter covers how a module extends another module's island from the outside: loading its bundle where the area is shown, extension slots, menu entries, filter types, module data served by a module's own endpoint, domain events on the bus, and component overrides. For motivation, goals, constraints and the overall architecture, see the [overview](ui-js-vuejs.md).

## Loading the bundle: `VueExtensions`

A module's slot entries and menu entries are registered by its bundle, which must be on every page that shows what they extend: the server decides whether a module extends an area, per page and user (a component, a filter type, a picker source or image needs no such care: the runtime loads its bundle when it is used, see [Components: loading and bundling](ui-js-vuejs-components.md#loading-and-bundling)). The page says once which areas of islands it shows, `humhub\components\VueExtensions::register($view, $area)`, and every module that extends an area hooks in by its name: it subscribes to `VueExtensions::EVENT_REGISTER` in its `config.php` and registers its bundle (and its config) on the event's view. The event (`humhub\events\VueExtensionsEvent`: `view`, `area`, `is($area)`) is triggered once per view and area.

| Area | Registered by | Extended through |
|---|---|---|
| `VueExtensions::USER_CARD` (`user.card`) | every page with `UserCard`s — the People directory, a module's own island | `user.card-subtitle`, `user.card-actions` |
| `VueExtensions::SPACE_CARD` (`space.card`) | every page with `SpaceCard`s — the spaces directory, a module's own island | `space.card-subtitle`, `space.card-actions` |
| `VueExtensions::COMMENT` (`comment`) | the comment section (`comment\widgets\Comments`) and the comment popup | `comment.links`, `comment.addons`, `comment.controls` |
| `<module-id>.<name>` | a module's own page area, e.g. `lms.course` cards | the module's own slots |
| `VueExtensions::PAGE` (`page`) | every page (the layout, `LayoutAddons`) | anything — for a module that simply loads its bundle everywhere |

```php
// the mail module's config.php
[VueExtensions::class, VueExtensions::EVENT_REGISTER, [Events::class, 'onVueExtensionsRegister']],

// its Events.php
public static function onVueExtensionsRegister(VueExtensionsEvent $event): void
{
    if ($event->is(VueExtensions::USER_CARD) && RecipientStateService::canStartConversation()) {
        MailVueAsset::register($event->view);
    }
}
```

Hook into the area, not into a widget that happens to show it (`PeopleBrowser::EVENT_INIT`, `WallEntryControls::EVENT_INIT`): the same cards and comments appear on other pages too, and a widget's event goes away when the widget does. A page of a module that shows an area calls `register()` itself, e.g. in its `VueWidget`'s `run()`.

A module that does not want to pick areas loads its bundle on `VueExtensions::PAGE`: it is then on every page, wherever its entries show up — at the cost of loading it also where nothing of it is shown. Prefer the areas for a bundle of any size.

## Extension slots

The Vue analog of PHP widget stacks: a host component renders a named extension point via `<ExtensionSlot>`, and other modules hook into it by name without forking the host's template — the same relationship `\humhub\widgets\BaseStack` subclasses have to the widgets they stack, translated to islands.

```html
<!-- inside CommentEntry.vue -->
<ExtensionSlot name="comment.links" :context="{ comment }" />
```

```js
// another module's own vue/index.js (see "Module file layout" in the components chapter)
import { register, registerSlotComponent } from '@humhub/vue';
import ReactionLink from './ReactionLink.vue';

register('ReactionLink', ReactionLink);
registerSlotComponent('comment.links', 'ReactionLink', { id: 'reaction', sortOrder: 150 });
```

`ExtensionSlot` renders every component registered for its name (via `registerSlotComponent(slotName, componentName, {sortOrder, id})`), passing `context` down as props to each (spread with `v-bind`, so a component declares the keys it uses as props; one that does not use them all sets `inheritAttrs: false`, or the rest become attributes of its root element). The context is handed down read-only (`readonly()`): an extension reads the host's objects but cannot change them behind its back; it reports what it wants changed with an event, as the card actions do (`follow-change`). Entries render in `sortOrder` order (default `100`), then registration order for ties. Slot names follow the same `<module>.<region>` convention already used elsewhere: `comment.links`, appended after the core Reply/Like links in `.wall-entry-controls`; `comment.addons`, below a comment's text and attached files, not while the comment is edited (`CommentEntry.vue`, context `{ comment }` — the counterpart of a wall entry's `WallEntryAddons`: what a module shows with the comment, e.g. media it keeps itself, read from its own endpoint by `comment.id` or `comment.recordId`, see [Module data](#module-data)); `space.card-subtitle`, the line under the space name on a card of the spaces browser (`SpaceCard.vue`, context `{ space }` — e.g. a module's category of the space, from its own endpoint); `user.card-subtitle`, the line under the user's name on a card of the People browser (`UserCard.vue`, context `{ user }`, typically a `p.entity-card-subtitle`); `user.card-actions` and `space.card-actions`, the footers of the two cards (see [Card actions](#card-actions) below); `file.subtitles`, above the list of the "Subtitles" dialog (`SubtitleManager.vue`, context `{ fileId, fileName, variants, reload }` — `variants` the subtitle tracks as listed, `reload()` for an extension that changed them: it reads the list again, dispatches `humhub:file:variants-changed` and returns a promise; e.g. a module that creates subtitles).

**Entries have ids.** `id` defaults to the component name and is unique per slot, with the semantics of a [menu entry](#menu-entries)'s id:

- Registering a taken `(slotName, id)` again **replaces** that entry in place — its component and `sortOrder`; among entries sharing a `sortOrder` it keeps its position. That is how a module overrides another module's entry, the core's included, and why an artifact script executing again is harmless.
- `removeSlotComponent(slotName, id)` drops an entry — registered before or after the call, by a module or by the core. **Removals are permanent** and win over later registrations of the same id, so a module removing an entry does not race load order against the module registering it; a toggleable presence belongs into the entry's component (render nothing) instead.

```js
import { registerSlotComponent, removeSlotComponent } from '@humhub/vue';

registerSlotComponent('user.card-actions', 'MyFollowAction', { id: 'follow', sortOrder: 200 }); // replaces the core's
removeSlotComponent('space.card-actions', 'follow');                                           // no follow button on space cards
```

**Translations of an entry:** a slot component brings the categories the build found in it (see [Components: translations](ui-js-vuejs-components.md#translations)); a menu entry declares those of its label (`i18nCategories: ['ReportcontentModule.base']`, `label: () => i18n.t('ReportcontentModule.base', 'Report')`). The slot and the menu load them and leave the entry out until they are there. No texts passed through a module's JS config.

**Registration order is unconstrained** — `registerSlotComponent()` does not require `componentName` to be registered yet, and `register()` does not require any slot referencing it to exist yet. Whichever half arrives second, `ExtensionSlot` picks it up reactively (no remount), as it does a replacement or a removal. A slot with nothing registered — or nothing *currently registered* — renders nothing: no placeholder, no warning; modules stay entirely optional.

### Card actions

The footers of the directory cards are extension slots, and the core's own buttons are entries of them, registered from the modules' `vue/index.js` like any module's — so a module can add an action, reorder, replace or remove any of them, the core's included. An action renders one `.entity-card-action` (a button, or a link styled as one), or nothing where it has nothing to offer; labelled actions share the footer's width, an icon-only one adds `.entity-card-action-icon` and stays square. The slot only renders once the viewer's state of the card has loaded (a disabled placeholder stands in until then), never on one's own card, and not where there is no state (a user the viewer may not see).

The cards are shared: the directories show them, and so can any page or module island (see `UserCard` / `SpaceCard` in [Module-provided shared components](ui-js-vuejs-components.md#module-provided-shared-components)). A page with such cards registers the area `VueExtensions::USER_CARD` or `SPACE_CARD`, and a module with a card action loads its bundle on it (see [Loading the bundle](#loading-the-bundle-vueextensions)), so its action shows on every page with the card. The core modules hook in the same way: the user module registers `UserVueAsset` and the `user.card` config (`user\Module::getCardConfig()`), the friendship module `FriendshipVueAsset`, the space module `SpaceVueAsset` and the `space.card` config (`space\Module::getCardConfig()`). A card on a page that did not register its type logs a warning (`UserCard: the page has no user.card config …`) and, for users, has no actions. An action sets its own button classes after the tones of [Relationship buttons](../ui/entity-card.md#relationship-buttons) — the first step primary, Follow accent, an established state light; a theme changes their look through the button variables, not through classes.

**`user.card-actions`** — `UserCard.vue`:

| id | sortOrder | component | shown while |
|---|---|---|---|
| `friendship` | 100 | `UserCardFriendshipAction` (friendship module) — the `FriendshipButton` | the friendship system is on (`friendshipEnabled`, `state.friendship`) |
| `follow` | 200 | `UserCardFollowAction` — the `UserFollowButton` | following is enabled, or the viewer follows the user (so the follow can still be ended) |

Context:

| key | |
|---|---|
| `user` | the list item (`GET /api/v2/user`, `UserSerializer::list()`) |
| `state` | the viewer's `user/states` entry of the user (`isSelf` always `false` here, `isFollowing`, `canFollow`, `friendship`, `isOnline`) |
| `icons` | Tabler icon names, resolved on the server (`TablerIconProvider::resolveName()`): `check`, `plus`, `clock`, `hourglass` |
| `followEnabled`, `friendshipEnabled` | whether the platform offers following and friendship |
| `onFollowChange`, `onFriendshipChange` | the card's `follow-change`/`friendship-change` callbacks, with the `change` payload of the `UserFollowButton` (`{userId, isFollowing, followerCount, canFollow}`) and the `FriendshipButton` (`{userId, state, isFollowing}`); the page's state store merges the same changes from the `user:follow-changed` / `user:friendship-changed` events. An action declaring `emits: ['follow-change']` reaches `onFollowChange` by emitting. |

```js
// the mail module's vue/index.js
import { register, registerSlotComponent } from '@humhub/vue';
import MailCardAction from './MailCardAction.vue';

register('MailCardAction', MailCardAction);
registerSlotComponent('user.card-actions', 'MailCardAction', { id: 'mail', sortOrder: 300 });
```

```vue
<!-- MailCardAction.vue -->
<template>
    <button type="button" class="btn btn-light entity-card-action entity-card-action-icon" :title="label" :aria-label="label" @click="compose">
        <i class="ti ti-mail" aria-hidden="true"></i>
    </button>
</template>

<script>
export default {
    inheritAttrs: false,
    props: { user: { type: Object, required: true } },
    // …
};
</script>
```

**`space.card-actions`** — `SpaceCard.vue`:

| id | sortOrder | component | shown while |
|---|---|---|---|
| `membership` | 100 | `SpaceCardMembershipAction` — the `MembershipButton` | always (it renders what the membership state offers) |
| `follow` | 200 | `SpaceCardFollowAction` — the space's `FollowButton` | it offers following (not for members) |

Context:

| key | |
|---|---|
| `space` | the list item (`GET /api/v2/space`, `SpaceSerializer::list()`) |
| `state` | the viewer's `space/states` entry of the space (`membership`, `isMember`, `isFollowing`, `canFollow`, `followerCount`, …) |
| `icons` | Tabler icon names, resolved on the server (`TablerIconProvider::resolveName()`): `check`, `clock`, `user` |
| `followerCount` | the follower count the card shows (the state's, else the list item's; `null` where the space hides it) |
| `onFollowChange` | the card's `follow-change` callback, with the `FollowButton`'s `change` payload (`{spaceId, isFollowing, followerCount, canFollow}`); a membership change reaches the page's state store as `space:membership-changed` instead, which loads the space's state again |

A module action that changes what the viewer is to the user or space dispatches a domain event of its own rather than a callback of the card (see [Domain events on the bus](#domain-events-on-the-bus)).

**Actions of one page.** An entry of `user.card-actions` / `space.card-actions` shows on every page with the card. An action only the hosting page offers for its cards — a category browser's ⋮ menu to move a space up or down or remove it — goes into the card's scoped `actions` slot instead, so it needs no slot entry that renders nothing elsewhere and no provide/inject from the page. The slot gets the context above (with `state` `null` where the card has none) and renders after the extension slot's actions; with it the card has a footer also without a state, and a people card also on one's own card (while the state loads, the disabled placeholder stands in for the whole footer):

```vue
<SpaceCard :space="item">
    <template #actions="{ space }">
        <SpaceMenu :space="space" toggle-class="btn btn-light entity-card-action entity-card-action-icon" />
    </template>
</SpaceCard>
```

A page rendering `EntityCard` itself (a module's own card) fills its `actions` slot directly.

## Menu entries

The array-of-entries counterpart to the free-form slot above, modeled on the server-side `humhub\widgets\menu\Menu` API module devs already know (`addEntry()`/`removeEntry()`, entries with an `id` and a `sortOrder`). `DropdownMenu` (see [Components: core component set](ui-js-vuejs-components.md#core-component-set)) grows a `menuId`/`entries` mode: a menu identifies itself with a `menuId`, contributes its own built-in items as `entries`, and other modules add, override or remove items by `id` through the registry — instead of forking the host's markup, the same relationship `ExtensionSlot` has to a slot, but for an *ordered, removable list of items* rather than a free-form fragment.

```html
<!-- inside CommentControls.vue -->
<DropdownMenu :toggle-aria-label="label" menu-id="comment.controls" :entries="entries" :context="{ comment }" />
```

```js
// another module's own vue/index.js
import { registerMenuEntry, removeMenuEntry } from '@humhub/vue';

registerMenuEntry('comment.controls', {
    id: 'report',
    label: 'Report',
    icon: 'flag',
    sortOrder: 150,
    condition: (context) => context.comment.parentCommentId === null, // root comments only
    onClick: (context) => reportComment(context.comment.id),
});

// removeMenuEntry('comment.controls', 'edit'); // suppresses a built-in or another module's entry by id
```

**Entry shape** (the second argument to `registerMenuEntry()`, and what a menu's own `entries` prop holds):

| Field | Type | Required | Notes |
|---|---|---|---|
| `id` | `string` | yes | Unique per menu. Registering the same `(menuId, id)` again **replaces** the existing entry in place — the supported override mechanism, as for an extension slot entry's `id`. |
| `label` | `string` \| `(context) => string` | unless `component` given | Static or context-derived text. |
| `icon` | `string` | no | A Tabler icon name (e.g. `'pencil'`, see https://tabler.io/icons), rendered as `<i class="ti ti-<icon>">`. |
| `sortOrder` | `number` | no (default `1000`) | Ascending, like PHP menu entries. |
| `condition` | `(context) => boolean` | no | Omit to always show. |
| `onClick` | `(context) => void` | no | Ignored when `component` is set. |
| `component` | `string` | unless `label` given | A name registered via `register()` — an escape hatch for fully custom rendering; the component receives a single `context` prop (not spread, unlike `ExtensionSlot`'s `v-bind`). When set, `label`/`icon`/`onClick` are ignored. |
| `url` | `string` | no | Renders a real `href` instead of `#`, and the click is not swallowed, so middle-click and "open in new tab" work. An entry with its own `onClick` takes precedence. |
| `htmlOptions` | `object` | no | Bound onto the anchor — how a legacy `data-action-click` entry keeps working once a client renders it. A `href` here loses to `url`. |
| `divider` | `boolean` | no | Renders `<hr class="dropdown-divider">` instead of a link; the client-side counterpart of `DropdownDivider`. |
| `html` | `string` | no | Raw markup that becomes the whole `<li>`, injected with `v-html` and run through the UI additions. The escape hatch for a server entry that cannot be described — see [Server-described entries](#server-described-entries-and-contentcontrols). Cannot be labelled, conditioned or overridden. |

**Resolution** (recomputed reactively whenever anything registers/removes, so a currently-mounted menu updates without remounting):

1. Start from the menu's own `entries` (built-ins, in their given order), then append registry entries for `menuId` that don't share an `id` with a built-in.
2. A registry entry whose `id` matches a built-in's `id` **overrides** it, in the built-in's own position (not moved to the end).
3. Drop any entry — built-in or registry — whose `id` was passed to `removeMenuEntry(menuId, id)`.
4. Drop entries whose `condition(context)` is falsy.
5. Drop `component` entries whose component is not (yet) registered (same "stay optional" rule `ExtensionSlot` follows).
6. Sort by `sortOrder` ascending; entries sharing a `sortOrder` keep their step-1/2 order — **built-ins before registry entries**.

**Removals are permanent and win over later registrations of the same id** — there is no "un-remove". A module that decides an id should never appear again does not have to race load order against a module that might (re-)register it afterwards, in either direction. A module that needs a *toggleable* presence should use `condition` on its own entry instead of removing and re-registering.

### `comment.controls`

`CommentControls.vue` (the comment entry's `⋮` dropdown) exposes this menu id. Built-in entries:

| id | Shown while | Behavior |
|---|---|---|
| `edit` | `canEdit` | Opens inline edit. |
| `delete` | `canDelete` | Deletes the comment; opens `CommentDeleteModal` — in its admin mode (reason + notify-the-author fields) when `canAdminDelete` is also set, as the plain confirm otherwise. One entry covers both, since `canAdminDelete` is only ever derived on top of `canDelete`. |

The permalink item is **not** part of this menu — it carries legacy `data-action-click`/`data-content-permalink*` attributes for a delegated document click handler rather than a Vue click handler, which the entry descriptor shape has no room for; it stays a hand-rendered `<li>` in `CommentControls.vue`'s default slot, rendered ahead of the resolved `comment.controls` entries.

### Server-described entries and `ContentControls`

The two mechanisms above assume the extending module ships JavaScript. The platform's
oldest and widest menu extension point does not: `WallEntryControls` — the `⋮` menu of a
content record — has been extended for years by modules adding **widget** entries in a
`WallEntryControls::EVENT_INIT` handler (`topic` in core, plus `reportcontent`,
`share-between-humhub`, `polls`, and others outside it). Breaking every one of them the way
the comment island's own controls menu did is defensible once; doing it again for every
module that moves a content list into Vue is not.

`humhub\modules\content\vue\ContentControls.vue` (`ContentVueAsset`) is the island form of
that menu, and it merges **three** sources:

1. **The host island's own entries** — passed as `entries`, in the shape above, with real
   Vue click handlers. A file browser's Download/Rename/Move live here.
2. **Server-described entries** — the resolved `WallEntryControls` stack of the record,
   fetched from `GET /api/v2/content/<id>/controls` when the menu is opened.
3. **The client registry** — `registerMenuEntry('content.controls', …)`, resolved last, so
   it can override (same `id`) or remove entries from either of the other two.

```html
<!-- inside a module's own row component -->
<ContentControls
    :content-id="item.contentId"
    view-context="browser"
    :entries="ownEntries"
    :context="{ item }"
/>
```

**Right-click.** A row that owns a `ContentControls` can raise it where the cursor is, which
is what the legacy `$.fn.contextMenu` did for server-rendered lists:

```html
<div class="row" @contextmenu="onContextMenu">
    <ContentControls ref="controls" :content-id="item.contentId" … />
</div>
```

```js
onContextMenu(event) {
    // Ctrl+right-click stays the browser's, as it always was.
    if (event.ctrlKey || event.target.closest('.dropdown-menu')) {
        return;
    }
    event.preventDefault();
    this.$refs.controls.open(event);
}
```

**Describing a server entry.** `humhub\widgets\menu\MenuEntry::describe()` returns the
descriptor for an entry, or `null` when the entry can only be rendered. `MenuLink` and
`DropdownDivider` describe themselves, and so does every core entry of the content menu: since
1.20 `EditLink`, `DeleteLink`, `PermaLink`, `PinLink`, `ArchiveLink`, `VisibilityLink`,
`LockCommentsLink`, `NotificationSwitchLink`, `PublishDraftLink`, `ScheduleLink`,
`MoveContentLink` and `ContentTopicButton` are `MenuLink`s rather than widgets. A module's own
entry should be one too:

```php
class BookmarkLink extends MenuLink
{
    public $content;

    public function init()
    {
        parent::init();

        if (!BookmarkService::canBookmark($this->content)) {
            $this->setIsVisible(false);
            return;
        }

        $this->setLabel(Yii::t('BookmarkModule.base', 'Bookmark'));
        $this->setIcon('bookmark');
        $this->setUrl('#');
        $this->setHtmlOptions([
            'data-action-click' => 'bookmark.toggle',
            'data-action-url' => Url::to(['/bookmark/toggle', 'id' => $this->content->content->id]),
        ]);
    }
}
```

It is contributed exactly like before — `$event->sender->addWidget(BookmarkLink::class,
['content' => $record], ['sortOrder' => 250])`, or as `[BookmarkLink::class, [...], [...]]` from
a wall entry's `getControlsMenuEntries()`: `WallEntryControls` instantiates a `MenuEntry` class
directly and wraps anything else in a `WidgetMenuEntry`.

**Legacy control links.** A module still extending the deprecated `WallEntryControlLink` widget
keeps a described entry with no change — `EditPageLink` (wiki), `ShareLink`
(share-between-humhub), the calendar's links: the controls endpoint converts it through
`WallEntryControlLink::toMenuLink()`. The one restriction is load-bearing: a subclass that
overrides `renderLink()` builds its label or url inside the render, so converting it from the
base class' properties would produce an empty label or a dead `#` link. Such a subclass is
shipped as HTML (below) until it becomes a `MenuLink`.

The descriptor's `htmlOptions` are bound straight onto the client-rendered anchor, which is
what keeps a legacy `data-action-click` entry working: the delegated document handler in
`humhub.action.js` reads the attribute off the DOM whether the server or Vue put it there.

**The HTML escape hatch.** An entry whose widget renders its own view and cannot be described
(`polls`' `CloseButton`, say) is rendered server-side and shipped as `html`, which the island
injects with `v-html` and runs the UI additions over. Nothing breaks and no module has to act
immediately — but such an entry is a dead end: a client cannot label, condition, reorder
beyond `sortOrder`, override or remove it. **The path is deprecated**; every delivery logs a
warning naming the widget class. Make the entry a `MenuLink` (or migrate to
`registerMenuEntry()`) before it is removed.

**Lazily, per menu.** Nothing is fetched until a menu is opened, because everything in that
response depends on who is asking — `canEdit`, `canDelete`, which modules contribute what.
That is the same reason `canEdit`/`canDelete` are not in a comment payload (see
[HTTP API framework](concept-api.md), "Caller context is not part of a payload"): a list of
50 rows costs zero requests until someone opens a menu. The response also carries a
`capabilities` object (`canEdit`, `canDelete`, `canAdminDelete`, `canPin`, `canArchive`,
`canMove`), which the host gates its own native entries on through their `condition`, instead
of re-implementing the rules client-side.

**`viewContext`** picks the server-side render-options profile the same place would have used
when server-rendered (`default`, `dashboard`, `search`, `detail`, `modal`), so a menu inside a module's own UI is
not offered stream-only actions.

**`.nav-pills preferences` is a look, not neutral markup.** `DropdownMenu`'s default root
carries it, and two core stylesheets act on it:

- `_nav.scss` fills `.nav-pills .dropdown-menu` with `var(--bs-primary)` and no border — that
  IS the platform's content-context-menu appearance, so keeping the default is right for a
  context menu and wrong for anything else. A dropdown BUTTON in a toolbar must pass its own
  `rootClass` (and then its own label through the `toggle` slot, since the meatball icon is an
  `::after` on `.preferences`), or it renders as an empty primary-filled block.
- `_nav.scss` also positions `.nav-pills.preferences` `absolute; right: 10px; top: 10px`,
  which pins a stream or comment entry's menu to its corner. A menu in normal flow — a list
  row — has to reset that, or it lands on top of whatever it should sit beside.

**Inside a `.hh-list` row there was a third problem, now fixed in core.** `_list.scss`
colours a row's anchors (`.hh-list > div a`) at specificity 0,2,2, exactly tying with
`_nav.scss`'s `.nav-pills .dropdown-menu li a` — and `list` is imported after `nav`, so the
list won on source order alone and a context menu inside a list got the LIST's text colour on
the MENU's primary background. `_list.scss` now excludes `a:not(.dropdown-item)`: an anchor
that is a dropdown item belongs to the menu, not the row.

The files module's `resources/css/cfiles.css` is the worked example for the first two.

### The like link in your own list

`<LikeButton>` (`LikeVueAsset`) is the platform's own like link, and a migrated list should
render it rather than reimplement one. It takes a `recordId` — the platform-wide record id from
`humhub\models\RecordMap`, NOT a content id — and, optionally, `likeCount`/`currentUserLiked`.
Pass those two and the button renders complete without a request; leave them off and every row
fetches its own state.

Serialize them for the whole page rather than per row: `LikeSerializer::statesForRecords()`
answers a page in two grouped queries, keyed by record id. The state is per caller, so it
belongs in its own section of a listing payload, not inside rows that want to stay
caller-neutral (see [HTTP API framework](concept-api.md)) — the files module's file browser is
the worked example.

### Menu entries vs. extension slots

Both let a module hook into a host component without forking its template, but they solve different problems:

- **Menu entries** (`DropdownMenu`'s `menuId`/`entries`) — a *data-driven, orderable, removable list of items with a stable identity per item*: a dropdown/context menu, a toolbar. Reach for this when the extension point is "one more action alongside these other actions" — a module can inject, override, or remove a specific item by id.
- **Extension slots** (`ExtensionSlot`) — a *free-form UI fragment* with no inherent structure beyond "render here": a link in a row of links, a badge, a panel, a card's buttons. Entries are components, identified by id like menu entries (override and removal work the same), but the host renders them as they are, without a descriptor it could label, condition or restyle.

`comment.controls` (a menu — Edit/Delete plus whatever a module injects) and `comment.links` (a slot — Reply/Like plus whatever a module appends) on the very same comment entry illustrate the split: the `⋮` menu is a list of discrete actions described as data; the inline links row renders components of their own.

## Filter types

A list's filters are rendered by `FilterBar` (see [Components: core component set](ui-js-vuejs-components.md#core-component-set)) by their `type`. The core types `text`, `select`, `picker`, `tags` and `checkbox` are built in; a module that brings a filter of its own kind (a task status, a date range) registers the control for its type once, and every filter bar renders definitions of that type with it — the same relationship a PHP `FilterDefinition`'s `type` has to the page, without the page knowing the module.

```js
// the tasks module's vue/index.js
import { register, registerFilterType } from '@humhub/vue';
import TaskStatusFilter from './TaskStatusFilter.vue';

register('TaskStatusFilter', TaskStatusFilter);
registerFilterType('tasks.status', 'TaskStatusFilter');
```

The component gets the props `filter` (the definition, including `label`, `options`, `multiple` …), `modelValue` (the filter's value: a string, or with `multiple` an array of strings) and `inputId` (the id its focusable control should carry, `<idPrefix>-<key>`), and emits `update:modelValue` with the new value. Everything else stays the bar's: the debounce, the URL sync, "clear all", the panel (`placement: 'panel'`) and its active count. Type names of modules follow `<module>.<name>`; the core types cannot be registered, and the first registration of a type wins.

**Registration order is unconstrained**, as for extension slots: neither the component nor a bar using the type need to exist yet, and a bar that is already mounted picks the type up reactively. A type registered under a literal name is in the module's manifest: the runtime loads the module's bundle when a bar shows a filter of it. A filter whose type is not registered is not rendered, but its value is still read from and written to the URL and sent — the list stays consistent while a module's artifact is missing. For a one-off control on a single page, the bar's `filter-<key>` slot is the simpler tool; it takes precedence over a registered type.

The core modules register three types themselves — core modules' types, hence without a prefix: `user` (the user module's `UserFilterControl`, the control of the ready PHP filter `humhub\modules\user\components\listing\UserFilter` — one person: an author, an assignee —, searching `GET /api/v2/user/picker`), `space` (the space module's `SpaceFilterControl` for `humhub\modules\space\components\listing\SpaceFilter`, searching `GET /api/v2/space?purpose=picker`) and `topic` (the topic module's `TopicFilterControl` for `humhub\modules\topic\components\listing\TopicFilter`, searching `GET /api/v2/topic/picker`). A page using one loads that module's bundle (`UserVueAsset`, `SpaceVueAsset`, `TopicVueAsset` in its asset bundle's `$depends`). All three are built on the core's `PickerFilterControl`, the base for a module's own type whose value is record ids searched by name: the module's control supplies the requests, an item's label and image and passes the rest through; a setting of its own travels in the PHP definition's `props`, read as `filter.props`. See [Components](ui-js-vuejs-components.md#core-component-set).

## Module data

A component reached through a slot, or a menu entry, commonly needs data the host payload does not carry: whether a comment has reactions and how many, whether the viewer already reported it. That data is **not** part of the host's payload. A payload's schema is its serializer's alone, and everything in it is caller-neutral and cached for every reader (see [HTTP API framework](concept-api.md), "Caller context is not part of a payload"); a field another module fills would have no schema the reference could describe, and nothing could keep it from carrying "did *I* report this?" into a payload the next reader gets from the cache. A module serves its own data from its own endpoint instead, the way core serves the like state — one batched request per window, keyed by record id:

```php
// humhub/modules/reaction/config.php
'urlManagerRules' => [
    ['pattern' => 'api/v2/reaction/states', 'route' => 'reaction/api/reaction/states', 'verb' => ['GET', 'HEAD']],
],
```

```js
// the module's vue/reactionApi.js
import { apiUrl, client } from '@humhub/vue';

// `{ results: { <recordId>: { total, mine } } }` for every record id asked for.
export const fetchStates = (recordIds) => client.get(apiUrl('reaction/states', { recordIds }))
    .then((response) => response.results || {});
```

```vue
<!-- ReactionLink.vue, registered for the comment.links slot -->
<script>
import { fetchStates } from './reactionApi.js';

export default {
    props: { comment: { type: Object, required: true } },
    data() {
        return { state: null };
    },
    created() {
        fetchStates([this.comment.recordId]).then((states) => {
            this.state = states[this.comment.recordId] || null;
        });
    },
};
</script>
```

The endpoint may answer caller-specific values (`mine` above), and it is the same endpoint the component's action posts to. A component that appears once per entry should not request its record alone: collect the ids of the instances that mount in the same tick and issue one request for all of them — a small helper a module writes once — so a window of twenty comments costs one request, as the like state does. The comment window's `recordId`s are what such a request is keyed by; `CommentSerializer::recordIds()` shows how core collects them for its own batched call.

## Domain events on the bus

Beyond named extension points, islands can react to domain-specific occurrences that other islands (or legacy code) emit on the shared event bus, via `events` of `@humhub/vue` (see [Components: bridge layer](ui-js-vuejs-components.md#bridge-layer-composables)). The comment island, for example, fires `humhub:modules:comment:live:NewComment` when a live update inserts a comment (see the comment-section pilot in the [overview](ui-js-vuejs.md#pilots-and-migration-path)). Unlike `ExtensionSlot`, this is unstructured, ad hoc pub/sub: any island — or any legacy `humhub.module` — can listen, and the emitting component makes no registration-time guarantee about who's listening. Reach for a domain event when reacting to something happening elsewhere; reach for an extension slot when rendering *into* a specific place in another component's output.

## Component override

As a theme or module overrides a widget's view (see [View and mail overrides](theme-views.md)), it can replace a registered component with its own implementation. A `.vue` file in its `vue/overrides/` overrides the component of its filename — `vue/overrides/LikeButton.vue` replaces `LikeButton` —, or an entry calls it itself:

```js
import { override } from '@humhub/vue';
import MyLikeButton from './MyLikeButton.vue';

override('LikeButton', MyLikeButton);
```

- A theme's override wins over a module's (`override(name, component, { theme: true })`; generated so in a module with a `themes/` directory); of several, the one of the module whose id sorts first, with a warning in the browser console. The original registration comes last.
- A `.vue` file in `vue/overrides/` needs no more: the manifest lists it, and the runtime loads the bundle of the override that applies before an island of the component mounts. An override an `index.js` calls itself is not listed: it applies only where no listed one does, the one loaded last; load its bundle on the areas where the component shows (see [Loading the bundle](#loading-the-bundle-vueextensions)), or on `VueExtensions::PAGE`.
- An override applies whether it loads before or after the component it replaces; islands mounted before keep the component they mounted with.
- The override takes the props and emits the events of the original: they are its contract. Translations, nested components and the rest work as for any registered component.

## Migrating a legacy widget-stack extension

`humhub/reportcontent` is the real, documented case this pattern replaces: it used to hook `humhub\modules\comment\widgets\CommentControls::EVENT_INIT` to inject a "Report" entry into each comment's `⋮` menu — a PHP widget stack extension point. Since comment entries no longer render through a per-comment PHP widget pass (`CommentEntry.vue` renders straight from JSON), that hook stopped firing (see [module-migrate-1.20.md](module-migrate-1.20.md) for the full breaking-change record). Migrating a module like it to the Vue island means combining [menu entries](#menu-entries) above with, where needed, the module's own endpoint:

1. Register a `comment.controls` menu entry: `registerMenuEntry('comment.controls', { id: 'report', label: 'Report', sortOrder: 150, onClick: (context) => reportComment(context.comment.id) })` (see [Menu entries](#menu-entries) above) — this alone gets the module's own item rendering again, in the right place. A plain `label`/`onClick` entry is enough here; reach for the `component` escape hatch only if the item needs markup the descriptor can't express (an icon plus a "(reported)" suffix, say, still fits `label` as a function of `context`).
2. If the item needs data beyond what `context` already carries (here: whether the comment is already reported), serve it from the module's own endpoint and read it in the entry's `label`/`condition`/`onClick`, or in a `component` entry (see [Module data](#module-data) above) — no other change to the module's controller or business logic is needed; only the injection point moves from a PHP widget-stack event to a menu-entry registration.
