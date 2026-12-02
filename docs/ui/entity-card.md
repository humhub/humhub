# Entity Card

> Found in the design: People browser (people card), Spaces browser (space card), Marketplace
> (module card), Welcome wizard (people suggestions)
> · Core: `EntityCard.vue` (`.card.entity-card`), with `UserCard.vue`, `SpaceCard.vue` and
> `ModuleCard.vue` built on it, since 1.20
> · Technology: **Vue** (exists)

The card for one person, space, module or item of a module (a course, a product, a group),
typically in an [Entity Browser](entity-browser.md). It always has the same five parts, so cards
of different kinds look and line up the same. It shows enough to decide (picture, name, short
text, tags) and offers the next step (join, follow, add friend, install, enroll) directly on the
card.

**Always use `EntityCard`** for such a card — core and modules alike, from a Vue island: a person
is a `<UserCard>`, a space a `<SpaceCard>`, anything else an `<EntityCard>` of its own type (see
[Implementation in core](#implementation-in-core)). There is no server-rendered variant.

![Entity card variants](images/entity-card-variants.svg)

## Anatomy

| # | Part | Notes |
|---|---|---|
| 1 | **Cover** | The banner image, or plain grey without one. The entity's image (80px) sits on top of it. A person's image shows the online state as a green ring. Other covers: **plain** (no background, the image on the card — modules), **media** (a 16:9 picture — a course, a product; grey without one) and **none** (no cover — a group; with badges a plain cover holds them). |
| 2 | **Stat pill** | Counts on the cover: friends or followers for people; followers and members for spaces. Each count opens the list in a dialog. |
| 3 | **Title and subtitle** | The name links to the profile, space or marketplace page. The subtitle is the job title, the module version, or for spaces what a module adds through the `space.card-subtitle` slot (the Enterprise theme shows the space category there). |
| 4 | **Body** | People: the profile fields chosen by the admin. Spaces and modules: the description. The body always keeps room for 3 lines, so cards in a row stay aligned. Descriptions are cut after 3 lines, and each profile field is one line with an ellipsis. |
| 5 | **Tags** | Up to 5 uppercase chips. In a directory each one filters it by that tag; elsewhere a tag links to the directory filtered by it. |
| 6 | **Footer** | The card's actions, sharing the full width. Icon-only actions (send message, changelog) are square and 39px high. |
| 7 | **Badges** | Top right of the cover. Modules: featured ★, update available (↑ 1.4.2) or the type (Official, Partner, Community, Professional); featured and type filter the marketplace. A module's own card: e.g. a course's level. |

## Variants

| Variant | Cover | Subtitle | Body | Footer |
|---|---|---|---|---|
| **People** | Profile banner, avatar with online ring, friends or followers pill | Job title | Admin-chosen profile fields, optional details template | Friendship (Add friend / Pending / Friends), or Follow while the friendship system is off; modules add e.g. Send message |
| **Space** | Space banner, space image, followers and members pill | Via extension slot (Enterprise theme: category) | Description; "Archived" note for archived spaces | Membership (Join / Pending / Member), Follow |
| **Module** | No banner: module icon, badges | Version | Description, error message | Install / Buy / Update / Learn more, or a disabled "Installed" / "Not compatible"; ghost icon to the changelog or marketplace page |
| **Media** (a module's item, e.g. a course or a product) | 16:9 picture, badges (level, price) | E.g. the instructor | Description, progress | The item's next step (Enroll / Continue, Add to cart) |
| **No cover** (e.g. a group) | None | Optional | Description | Join / Leave |

## Relationship buttons

![Relationship buttons and card states](images/entity-card-states.svg)

| Relationship | States | What a click does |
|---|---|---|
| **Space membership** | Join → Pending → Member | Join: sends a request (asks for a reason if the space requires approval). Pending: offers to cancel the request. Member: offers to leave the space. |
| **Following** | Follow ↔ Following | Toggles at once, with no dialog |
| **Friendship** | Add friend → Pending → Friends | Add friend: sends a request. Pending: offers to cancel it. Friends: offers to remove the friend. |

- The **label shows the current state** ("Member"), and the confirm dialog says what a click would
  do ("Leave Marketing?").
- Changes that are hard to undo always confirm.
- "Pending" shows a turning hourglass.
- The button colour follows the state:
  - a dark primary button for the first step (Join, Add friend)
  - accent for Follow
  - grey for an established state (Member, Following, Friends)

## States

| State | Look |
|---|---|
| **Loading** | Skeleton with the card's geometry: cover, image, title, lines, action bar |
| **Actions loading** | Card content is shown, but the footer is a disabled placeholder until the viewer's state arrives |
| **No actions** | No footer, e.g. on your own people card or for guests |
| **Archived space** | "Archived" note (warning colour, archive icon) in the body |
| **Module update** | Update → Updating… (an accent arc travels round the card) → Updated! → the card fades to the new version. "Update all" queues every card. |
| **Search match** | Marketplace: matching text in the name and description is highlighted |

## Mobile

- One card per row at phone width, with the same content as on desktop.
- Footer actions keep sharing the width. Icon-only actions stay square.

## Accessibility

- The title is the card's only link to the entity. The cover image is decorative, so it isn't a
  second tab stop.
- Stat pills: buttons labelled with the full sentence ("19 followers"). When the list can't be
  opened, they are plain text with visually hidden text.
- Tags and badges: buttons (or links) with "Filter by …" as label and tooltip. The tags of Space and
  People cards keep the label but have no tooltip yet (`tagTooltip` off): a click runs a search, as
  these directories have no tag filter (People only once a user has a tag). With the filters, the
  tooltip comes back by leaving `tagTooltip` on.
- Placeholders while loading are `disabled` and `aria-hidden`.
- Error messages on a module card use `role="alert"`.

## Markup and styles

The entity card is a Bootstrap **`.card`** with the modifier **`.entity-card`**, which sets the
card's `--bs-card-*` variables (no border, `$border-radius-lg`, the directory's surface shadow,
the full height of its grid cell). A plain `.card` keeps Bootstrap's look. Class names and SCSS
follow [Styling with Bootstrap 5](bootstrap.md).

```html
<article class="card entity-card user-card">
    <div class="entity-card-cover">
        <a class="entity-card-avatar" href="…" aria-hidden="true" tabindex="-1"><img src="…" alt=""></a>
        <span class="badge rounded-pill entity-card-pill">
            <!-- a count that opens its list -->
            <button class="entity-card-stat entity-card-stat-friends" type="button" data-bs-toggle="tooltip" data-bs-title="12 Friends" aria-label="12 Friends"><i class="ti ti-users" aria-hidden="true"></i><span>12</span></button>
            <!-- a count that opens nothing -->
            <span class="entity-card-stat entity-card-stat-followers" data-bs-toggle="tooltip" data-bs-title="19 Followers"><i class="ti ti-user-check" aria-hidden="true"></i><span aria-hidden="true">19</span><span class="visually-hidden">19 Followers</span></span>
        </span>
    </div>
    <div class="entity-card-header">
        <a class="entity-card-title" href="…">Emma Williams</a>
        <p class="entity-card-subtitle">Marketing Manager</p>
    </div>
    <div class="entity-card-body"><p class="entity-card-text">…</p></div>
    <div class="entity-card-tags"><button class="badge entity-card-tag" type="button">Design</button></div>
    <div class="entity-card-footer"><button class="entity-card-action btn …">Follow</button></div>
</article>
```

| Class | Element |
|---|---|
| `.card.entity-card` | The card; body at least 3 lines high, footers aligned |
| `.entity-card-cover`, `-avatar`, `-pill`, `-stat` | The cover with the image and the stat pill (a `.badge.rounded-pill`, white on the cover) |
| `.entity-card-cover-plain`, `.entity-card-image` | A cover without banner and an image that is no avatar (the module card) |
| `.entity-card-cover-media` | A 16:9 picture as cover (`aspect-ratio`), badges at the top |
| `.entity-card-badges` | The badges, top right of the cover |
| `.entity-card-header`, `-title`, `-subtitle` | Name and subtitle |
| `.entity-card-body`, `-text` | Profile fields or description |
| `.entity-card-tags`, `-tag` | The tags: neutral `.badge` buttons (see [Badges & Status](badges.md)) |
| `.entity-card-footer`, `-action`, `-action-icon`, `-placeholder` | The actions (an icon-only one stays square), and the disabled placeholder while the viewer's state loads |
| `.user-card…`, `.space-card…` | What only the user or the space card has (`.user-card-details`, `.space-card-archived`) |
| `.module-card` | The module variant (`.card.entity-card.module-card`) on the entity card's parts, plus its own `.module-card-badges` (on `.entity-card-badges`), `-message`, `-mark`; its badges are `.badge`s with a tone (official `badge-accent`, PRO `badge-warning`, partner `badge-success`, update `badge-info`, the featured star a round `badge-danger`) and the hook `.module-card-badge-<type>` |
| `.entity-card-skeleton` | The skeleton: an entity card of Bootstrap `.placeholder` blocks (`.placeholder-glow`) in the card's own parts; the blocks are sized by `.entity-card-skeleton-image`, `-avatar`, `-title`, `-subtitle`, `-line`, `-line-short`, `-tag`, `-action`, `-icon` |

- **File:** `_entity-card.scss`, behind `$prev-entity-card`, with `$entity-card-border-radius`,
  `$entity-card-padding`, `$entity-card-gap`, `$entity-card-image-size` (80px),
  `$entity-card-image-border-radius`, `$entity-card-cover-bg` and
  `$entity-card-action-height` (a button's height); the title is a Large title
  ([Typography](typography.md)); the module card's parts in
  `_marketplace.scss`, the people and space card's own parts in `_people-browser.scss` and
  `_spaces-browser.scss`.
- The `.card-body` / `.card-title` parts of Bootstrap are not used: the entity card's parts have a
  geometry of their own (cover, a body of a fixed number of lines, a footer that fills the width).

## Implementation in core

**In core (1.20):**

- **`EntityCard`** (`protected/humhub/vue/EntityCard.vue`, a core component: `<entity-card>`,
  always available) renders the anatomy above. Props: `title`, `url`, `external`, `subtitle`
  (`null` leaves it out), `cover` (`banner` | `plain` | `media` for course or product pictures |
  `none` for cards without a cover), `coverUrl`, `imageUrl` (an image that is no avatar, linked
  to `url`), `stats` (`[{kind, icon, count, label, clickable?}]` — `clickable` makes the count a
  button emitting `stat-click` with its `kind`), `badgesClass`, `text`, `tags`, `maxTags` (5),
  `tagUrl` (a string with `{tag}`), `tagTooltip` (the tags' "Filter by …" tooltip, on by
  default) and `actionsLoading` (a disabled placeholder in the footer while the viewer's state
  loads). Slots: `image` (an avatar), `badges`, `title`,
  `subtitle`, default (the body, instead of `text`), `tags`, `actions`. Tags are buttons calling
  the host's `@filter-tag` listener (the function prop `onFilterTag`) when there is one, else
  links to `tagUrl`, else plain chips. The host's class (`course-card`) lands on the root.
- **People and Space cards** are `EntityCard`s: `UserCard.vue` (`<user-card>`, user module)
  and `SpaceCard.vue` (`<space-card>`, space module), with `UserCardSkeleton.vue` and
  `SpaceCardSkeleton.vue`. They are registered components, so any module's island shows them by
  passing nothing but the item (`user`, `space` — `GET /api/v2/user`, `GET /api/v2/space`). The
  viewer's state always comes from the page's store of its type (`userStates.js`,
  `spaceStates.js`, on the core `createStateStore()`): each card loads the state of its item —
  one `user/states` or `space/states` request for all cards that mount together, the directories'
  pages included, kept only while a card shows it — and the store follows the follow, friendship
  and membership changes of the page. Icons and the friendship/follow flags come from the
  page's `user.card` / `space.card` config, built by `user\Module::getCardConfig()` /
  `space\Module::getCardConfig()`; without it (a page that did not register its cards) a
  warning goes to the log. The button classes are fixed, after
  [Relationship buttons](#relationship-buttons). Their tags link to the People directory (`?tag=`) or the
  spaces directory (`?q=`) unless the host listens to `filter-tag` or passes a `tagUrl`. A page adds actions of its own to its cards — a ⋮ menu to
  sort or remove them, say — with the scoped `actions` slot, after the extension slot's actions;
  the slot gets the card actions' context (`user` / `space`, `state` — `null` where the card has
  none —, `buttons`, …). With it a card has a footer also where it has no state, and a people
  card also on one's own card; while the state loads, the placeholder stands in for all of it:

  ```vue
  <SpaceCard :space="item">
      <template #actions="{ space }">
          <DropdownMenu
              v-if="space.menu"
              root-class="list-unstyled m-0"
              toggle-class="btn btn-light entity-card-action entity-card-action-icon"
              :toggle-aria-label="menuLabel(space)"
              :entries="menuEntries(space)"
          >
              <template #toggle><i class="ti ti-dots-vertical" aria-hidden="true"></i></template>
          </DropdownMenu>
      </template>
  </SpaceCard>
  ```

  A host of `EntityCard` itself fills its `actions` slot directly. Actions every page with the
  card should show are extension slot entries instead (below).
- **Module card:** `ModuleCard.vue` (marketplace, internal) is an `EntityCard` with a plain cover;
  only its badges, the search marks and the update states are its own. Like the other variants,
  its description is cut after three lines.
- **Skeletons:** `EntityCardSkeleton.vue` (`EntityGrid`'s default; like `EntityCard` a banner
  cover by default — `cover` `plain`, `media` for the 16:9 picture or `none`, `subtitle`,
  `lines`, `showTags` and `icon` give it another card's geometry), `UserCardSkeleton.vue` and
  `SpaceCardSkeleton.vue` (presets of it), and the placeholders the PHP widgets render, are
  entity cards of Bootstrap placeholders.
- **PHP hook:** a page whose island shows cards calls
  `humhub\components\VueExtensions::register($view, $area)` (`VueExtensions::USER_CARD`,
  `SPACE_CARD` or a module's own `<module-id>.<name>`) — the directories do. The user,
  friendship and space modules load their bundles and the cards' config on it, and a module
  adding to the cards loads its own (see
  [Loading the bundle](../develop/ui-js-vuejs-extensions.md#loading-the-bundle-vueextensions)).
- **Extension slots**, so modules add their own lines and actions without touching the card:
  - `user.card-subtitle` and `user.card-actions` (core entries: `friendship` 100, `follow` 200)
  - `space.card-subtitle` and `space.card-actions` (core entries: `membership` 100, `follow` 200)

  A module registers an entry with
  `registerSlotComponent('user.card-actions', 'MailCardAction', { id: 'mail', sortOrder: 300 })`.
- **Relationship buttons:** `MembershipButton.vue`, `FollowButton.vue`, `FriendshipButton.vue`
  and `UserFollowButton.vue`. The same components work outside the cards.

**A module's own card** — e.g. the courses of an LMS module, a card type `lms.course` with a media
cover, in an `EntityBrowser` fed by the module's endpoint (its `Enroll` posts to the module's API):

```vue
<!-- the module's vue/CourseBrowser.vue -->
<template>
    <EntityBrowser ref="browser" :url="listUrl" :title="labels.title" :filters="filters" id-prefix="lms-courses">
        <template #card="{ item }">
            <EntityCard
                class="course-card"
                cover="media"
                :cover-url="item.thumbnailUrl"
                :title="item.title"
                :url="item.url"
                :subtitle="item.instructor"
                :text="item.summary"
                :tags="item.tags"
                @filter-tag="(tag) => $refs.browser.setFilter('tag', [tag], { add: true })"
            >
                <template #badges><span class="badge badge-info">{{ item.levelLabel }}</span></template>
                <template #actions>
                    <button type="button" class="btn btn-primary entity-card-action" @click="enroll(item)">{{ labels.enroll }}</button>
                </template>
            </EntityCard>
        </template>
        <template #skeleton><EntityCardSkeleton cover="media" /></template>
    </EntityBrowser>
</template>
```

```php
// its VueWidget: a page that shows the cards registers them, so modules adding to them hook in
public function run()
{
    VueExtensions::register($this->getView(), 'lms.course');

    return parent::run();
}
```

People and spaces on a module's page are `<UserCard :user="item" />` and
`<SpaceCard :space="item" />` in the same way, with `VueExtensions::register($view,
VueExtensions::USER_CARD)` or `SPACE_CARD` (see [Module migration 1.20](../develop/module-migrate-1.20.md)).

**Open:**

| Gap | Proposal |
|---|---|
| Cover fallback is plain grey | The design generates a colour mesh from the space or user colour when there is no banner. Optional; decide if wanted. |
| Send message on people cards | Not in core. It belongs to the mail module through `user.card-actions`. |
| Tags vs. topics | Cards show profile and space tags. The design's chips look like topic chips. Keep tags, and confirm that topics are not meant. |

## Open questions

1. **Generated covers:** do we want the generated colour mesh as cover fallback, or keep the plain
   grey?
2. **Body for people:** the admin chooses the profile fields shown. Is there a limit (e.g. 3
   lines), so cards stay the same height?
3. **Card click:** only the title is a link today. Should the whole card be clickable (with the
   buttons on top)?
