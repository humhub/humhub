<template>
    <EntityCard
        class="user-card"
        :title="user.displayName"
        :url="user.url"
        :subtitle="user.title || null"
        :cover-url="user.bannerUrl || null"
        :stats="stats"
        :tags="user.tags || []"
        :tag-url="tagUrl || defaultTagUrl"
        :tag-tooltip="false"
        :on-filter-tag="onFilterTag"
        :actions-loading="showFooter && currentState === undefined"
        @stat-click="openStat"
    >
        <template #image>
            <UserImage
                class="entity-card-avatar"
                :guid="user.guid"
                :display-name="user.displayName"
                :url="user.url"
                :image-url="user.imageUrl"
                :content-container-id="user.contentContainerId"
                :online="onlineStatus"
                :size="80"
                link
                aria-hidden="true"
                tabindex="-1"
            />
        </template>
        <template #subtitle>
            <ExtensionSlot name="user.card-subtitle" :context="{ user }" />
        </template>
        <p v-for="(detail, index) in details" :key="index" class="user-card-detail" :title="detail">{{ detail }}</p>
        <!-- Rendered by the server from the administrator's details template, values encoded -->
        <div v-if="user.detailsHtml" class="user-card-details" v-html="user.detailsHtml"></div>
        <template v-if="showExtensionActions || $slots.actions" #actions>
            <ExtensionSlot v-if="showExtensionActions" name="user.card-actions" :context="actionContext" />
            <slot name="actions" v-bind="actionContext" />
        </template>
    </EntityCard>
</template>

<script>
import { getConfig, i18n, log, modal, url } from '@humhub/vue';
import UserImage from './UserImage.vue';
import * as userStates from './components/userStates.js';

// Stands in for the tag in the default tag URL, so the URL builder encodes no `{tag}`
const TAG_PLACEHOLDER = 'TAG_PLACEHOLDER';

// A page without the `user.card` config is warned about once, not once per card
let warnedNoConfig = false;

/**
 * One user as a card, on the core `EntityCard` (`<user-card>`) — the People directory's card,
 * and the card any module shows a user with: the cover (the user's banner, else plain grey) with
 * the avatar linking to the profile and carrying the online status, the stat pill (the friends
 * while the friendship system is on, else the followers — clicking opens the friend list
 * (`friendship/list/popup`) or the follower list (`user/profile/follower-list`) in the global
 * modal; `showStats` turns it off), the name linking to the profile, the `title` line and the
 * extension slot `user.card-subtitle`, the detail lines (the administrator's People card fields)
 * and below them the HTML block of the details template (`detailsHtml`), the tags, and the
 * footer: the extension slot `user.card-actions`. One's own card has no footer.
 *
 * - `user`: an item of `GET /api/v2/user` (`UserSerializer::list()`) — all a host must pass.
 * - The viewer's state of the user comes from the page's store (`components/userStates.js`):
 *   the card loads it while it shows the user, one `user/states` request for all cards of a
 *   tick, and follows the follow and friendship changes of the page. While it loads, a disabled
 *   placeholder stands in for the footer; without a state (a guest: no request) there is none.
 * - The icons and whether following and friendship are on come from the page's `user.card`
 *   config, registered by `humhub\components\VueExtensions::register($view, 'user.card')`
 *   (`user\Module::getCardConfig()`): `icons` (`check`, `plus`, `clock`, `hourglass`, `times`),
 *   `followEnabled`, `friendshipEnabled`. Without it (a page that did not register its cards) the
 *   card has no actions, and a warning goes to the log.
 * - Tags: a host's `@filter-tag` (the function prop `onFilterTag`) gets the tag on a click;
 *   otherwise they link to `tagUrl` (with a `{tag}` placeholder), by default the People
 *   directory filtered by the tag. No "Filter by …" tooltip until the directory always has a tag
 *   filter (without one, a click runs a search); the label says it.
 * - Extension slot `user.card-subtitle` (props: `user`): a subtitle line of its own, typically
 *   a `p.entity-card-subtitle`.
 * - Extension slot `user.card-actions`: the footer's actions, the core's own included —
 *   `friendship` (sortOrder 100, the friendship module's `UserCardFriendshipAction`) and
 *   `follow` (200, `UserCardFollowAction`, only while the friendship system is off). Each
 *   action gets the context spread as props and renders a `.entity-card-action`, or nothing:
 *   `{user, state, icons, followEnabled, friendshipEnabled, onFollowChange,
 *   onFriendshipChange}` — `state` is always a loaded entry of another user; the two callbacks
 *   are the card's `follow-change`/`friendship-change`.
 * - Slot `actions` (scoped, the context above — `state` `null` where the card has none): the
 *   host's own footer actions for its cards, after the extension slot's (e.g. a ⋮ menu of the
 *   host's page, a `DropdownMenu` with the toggle class `entity-card-action`). With it, the card
 *   has a footer on one's own card and without a state too.
 * - Emits `follow-change` (the `UserFollowButton`'s `change` payload) and `friendship-change`
 *   (the `FriendshipButton`'s), from the actions.
 *
 * @since 1.20
 */
export default {
    name: 'UserCard',
    i18nCategories: ['UserModule.base', 'base'],
    // `EntityCard` and `ExtensionSlot` are core components (CoreVueAsset), the actions are
    // registered by their modules — all resolved through the global registry.
    components: { UserImage },
    props: {
        user: { type: Object, required: true },
        tagUrl: { type: String, default: null },
        // The host's `@filter-tag` (Vue 3 passes a listener as this function prop)
        onFilterTag: { type: Function, default: null },
        showStats: { type: Boolean, default: true },
    },
    emits: ['follow-change', 'friendship-change'],
    computed: {
        // A guest has no state (the `states` endpoint answers guests 401): no request, no footer.
        isGuest() {
            return (getConfig('user') || {}).isGuest === true;
        },
        currentState() {
            return this.isGuest ? null : userStates.get(this.user.id);
        },
        config() {
            return getConfig('user.card') || {};
        },
        followEnabled() {
            return !!this.config.followEnabled;
        },
        friendshipEnabled() {
            return !!this.config.friendshipEnabled;
        },
        defaultTagUrl() {
            return url('user/people', { tag: TAG_PLACEHOLDER }).replace(TAG_PLACEHOLDER, '{tag}');
        },
        showFooter() {
            return this.currentState !== null && !(this.currentState && this.currentState.isSelf);
        },
        showExtensionActions() {
            return this.showFooter && this.currentState !== undefined;
        },
        actionContext() {
            return {
                user: this.user,
                state: this.currentState,
                icons: this.config.icons || {},
                followEnabled: this.followEnabled,
                friendshipEnabled: this.friendshipEnabled,
                onFollowChange: (payload) => this.$emit('follow-change', payload),
                onFriendshipChange: (payload) => this.$emit('friendship-change', payload),
            };
        },
        onlineStatus() {
            const state = this.currentState;
            return state && typeof state.isOnline === 'boolean' ? state.isOnline : null;
        },
        friendCount() {
            const state = this.currentState;
            return state && state.friendCount !== undefined && state.friendCount !== null ? state.friendCount : this.user.friendCount;
        },
        followerCount() {
            const state = this.currentState;
            return state && state.followerCount !== undefined && state.followerCount !== null ? state.followerCount : this.user.followerCount;
        },
        stats() {
            if (!this.showStats) {
                return [];
            }
            const friends = this.friendCount;
            if (this.friendshipEnabled && friends !== null && friends !== undefined) {
                return [{
                    kind: 'friends',
                    icon: 'ti-users',
                    count: friends,
                    label: i18n.t('UserModule.base', '{count} Friends', { count: friends }),
                    clickable: true,
                }];
            }
            const followers = this.followerCount;
            if (followers !== null && followers !== undefined) {
                return [{
                    kind: 'followers',
                    icon: 'ti-user-check',
                    count: followers,
                    label: i18n.t('UserModule.base', '{count} Followers', { count: followers }),
                    clickable: true,
                }];
            }

            return [];
        },
        details() {
            return (this.user.details || []).filter((detail) => String(detail).trim() !== '');
        },
    },
    watch: {
        'user.id'(id, previous) {
            if (!this.isGuest) {
                userStates.release(previous);
                userStates.load(id);
            }
        },
    },
    created() {
        if (!warnedNoConfig && !Object.keys(this.config).length) {
            warnedNoConfig = true;
            log.warn("UserCard: the page has no `user.card` config, so its cards have no actions. Register them with VueExtensions::register($view, 'user.card').");
        }
        if (!this.isGuest) {
            userStates.load(this.user.id);
        }
    },
    unmounted() {
        if (!this.isGuest) {
            userStates.release(this.user.id);
        }
    },
    methods: {
        openStat(kind) {
            if (kind === 'friends') {
                modal.load(url('friendship/list/popup', { userId: this.user.id }));
            } else {
                modal.load(url('user/profile/follower-list', { cguid: this.user.guid }));
            }
        },
    },
};
</script>
