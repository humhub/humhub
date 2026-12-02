<template>
    <EntityCard
        class="space-card"
        :class="{ 'is-archived': space.archived }"
        :title="space.name"
        :url="space.url"
        :cover-url="space.bannerUrl || null"
        :stats="stats"
        :tags="space.tags || []"
        :tag-url="tagUrl || defaultTagUrl"
        :tag-tooltip="false"
        :actions-loading="currentState === undefined"
        :on-filter-tag="onFilterTag"
        @stat-click="openStat"
    >
        <template #image>
            <SpaceImage
                class="entity-card-avatar"
                :id="space.id"
                :name="space.name"
                :url="space.url"
                :color="space.color"
                :image-url="space.imageUrl"
                :content-container-id="space.contentContainerId"
                :width="80"
                link
                aria-hidden="true"
                tabindex="-1"
            />
        </template>
        <template #subtitle>
            <ExtensionSlot name="space.card-subtitle" :context="{ space }" />
        </template>
        <p v-if="space.description" class="entity-card-text">{{ space.description }}</p>
        <p v-if="space.archived" class="space-card-archived">
            <i class="ti ti-archive" aria-hidden="true"></i><span>{{ labels.archived }}</span>
        </p>
        <template v-if="loaded || $slots.actions" #actions>
            <ExtensionSlot v-if="loaded" name="space.card-actions" :context="actionContext" />
            <slot name="actions" v-bind="actionContext" />
        </template>
    </EntityCard>
</template>

<script>
import { getConfig, i18n, log, modal, url } from '@humhub/vue';
import SpaceImage from './SpaceImage.vue';
import * as spaceStates from './components/spaceStates.js';

// Stands in for the tag in the default tag URL, so the URL builder encodes no `{tag}`
const TAG_PLACEHOLDER = 'TAG_PLACEHOLDER';

// A page without the `space.card` config is warned about once, not once per card
let warnedNoConfig = false;

/**
 * One space as a card, on the core `EntityCard` (`<space-card>`) — the spaces browser's card,
 * and the card any module shows a space with: the cover (the space's banner, else grey) with the
 * avatar linking to the space and the stat pill (followers and members — each shown only where
 * the space shows the count, i.e. the count is not `null`; clicking opens the existing follower
 * list (`space/space/follower-list`) or member list (`space/membership/members-list`, only with
 * the state's `canViewMembers`) in the global modal), the name linking to the space, the
 * extension slot `space.card-subtitle`, the description (clamped to three lines), an "Archived"
 * note, the tags, and the footer: the extension slot `space.card-actions`.
 *
 * - `space`: an item of `GET /api/v2/space` (`SpaceSerializer::list()`) — all a host must pass.
 * - The viewer's state of the space comes from the page's store (`components/spaceStates.js`):
 *   the card loads it while it shows the space, one `space/states` request for all cards of a
 *   tick, and follows the follow and membership changes of the page. While it loads, a disabled
 *   placeholder stands in for the footer; without a state (a guest: no request) there is none.
 *   The counts of a loaded state win over the item's.
 * - The icons come from the page's `space.card` config, registered by
 *   `humhub\components\VueExtensions::register($view, 'space.card')` (`space\Module::getCardConfig()`):
 *   `icons` (`check`, `clock`, `user`). Without it (a page that did not register its cards) a
 *   warning goes to the log.
 * - Tags: a host's `@filter-tag` (the function prop `onFilterTag`) gets the tag on a click;
 *   otherwise they link to `tagUrl` (with a `{tag}` placeholder), by default the spaces
 *   directory searching for the tag. No "Filter by …" tooltip while a click runs a search (no tag
 *   filter yet); the label says it.
 * - Extension slot `space.card-subtitle`: a registered component gets the `space` as prop and
 *   renders its own subtitle line (e.g. a category), typically a `p.entity-card-subtitle`.
 * - Extension slot `space.card-actions`: the footer's actions, the core's own included —
 *   `membership` (sortOrder 100, `SpaceCardMembershipAction`) and `follow` (200,
 *   `SpaceCardFollowAction`). Each action gets the context spread as props and renders a
 *   `.entity-card-action`, or nothing: `{space, state, icons, followerCount,
 *   onFollowChange}` — `state` is always a loaded entry, `followerCount` the count the card
 *   shows, the callback the card's `follow-change`.
 * - Slot `actions` (scoped, the context above — `state` `null` where the card has none): the
 *   host's own footer actions for its cards, after the extension slot's (e.g. a ⋮ menu of the
 *   host's page, a `DropdownMenu` with the toggle class `entity-card-action`). With it, the card
 *   has a footer without a state too (a guest's).
 * - Emits `follow-change` (the `FollowButton`'s `change` payload, from the `follow` action).
 *
 * @since 1.20
 */
export default {
    name: 'SpaceCard',
    i18nCategories: ['SpaceModule.base', 'base'],
    // `EntityCard` and `ExtensionSlot` are core components (CoreVueAsset), the actions are
    // registered into their slot by `vue/index.js` — all resolved through the global registry.
    components: { SpaceImage },
    props: {
        space: { type: Object, required: true },
        tagUrl: { type: String, default: null },
        // The host's `@filter-tag` (Vue 3 passes a listener as this function prop)
        onFilterTag: { type: Function, default: null },
    },
    emits: ['follow-change'],
    computed: {
        // A guest has no state (the `states` endpoint answers guests 401): no request, no footer.
        isGuest() {
            return (getConfig('user') || {}).isGuest === true;
        },
        currentState() {
            return this.isGuest ? null : spaceStates.get(this.space.id);
        },
        loaded() {
            return this.currentState !== undefined && this.currentState !== null;
        },
        config() {
            return getConfig('space.card') || {};
        },
        defaultTagUrl() {
            return url('space/spaces', { q: TAG_PLACEHOLDER }).replace(TAG_PLACEHOLDER, '{tag}');
        },
        followerCount() {
            return this.loaded && this.currentState.followerCount !== undefined ? this.currentState.followerCount : this.space.followerCount;
        },
        memberCount() {
            return this.loaded && this.currentState.memberCount !== undefined ? this.currentState.memberCount : this.space.memberCount;
        },
        stats() {
            const stats = [];
            if (this.followerCount !== null && this.followerCount !== undefined
                && (!this.loaded || this.currentState.canViewFollowers !== false)) {
                stats.push({
                    kind: 'followers',
                    icon: 'ti-user-check',
                    count: this.followerCount,
                    label: i18n.t('SpaceModule.base', '{count} Followers', { count: this.followerCount }),
                    clickable: this.loaded && !!this.currentState.canViewFollowers,
                });
            }
            if (this.memberCount !== null && this.memberCount !== undefined) {
                stats.push({
                    kind: 'members',
                    icon: 'ti-users-group',
                    count: this.memberCount,
                    label: i18n.t('SpaceModule.base', '{count} Members', { count: this.memberCount }),
                    clickable: this.loaded && !!this.currentState.canViewMembers,
                });
            }
            return stats;
        },
        actionContext() {
            return {
                space: this.space,
                state: this.currentState,
                icons: this.config.icons || {},
                followerCount: this.followerCount ?? null,
                onFollowChange: (payload) => this.$emit('follow-change', payload),
            };
        },
        labels() {
            return {
                archived: i18n.t('SpaceModule.base', 'Archived'),
            };
        },
    },
    watch: {
        'space.id'(id, previous) {
            if (!this.isGuest) {
                spaceStates.release(previous);
                spaceStates.load(id);
            }
        },
    },
    created() {
        if (!warnedNoConfig && !Object.keys(this.config).length) {
            warnedNoConfig = true;
            log.warn("SpaceCard: the page has no `space.card` config. Register its cards with VueExtensions::register($view, 'space.card').");
        }
        if (!this.isGuest) {
            spaceStates.load(this.space.id);
        }
    },
    unmounted() {
        if (!this.isGuest) {
            spaceStates.release(this.space.id);
        }
    },
    methods: {
        openStat(kind) {
            if (kind === 'members') {
                modal.load(url('space/membership/members-list', { cguid: this.space.guid }));
            } else {
                modal.load(url('space/space/follower-list', { cguid: this.space.guid }));
            }
        },
    },
};
</script>
