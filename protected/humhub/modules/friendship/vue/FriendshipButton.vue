<template>
    <a
        v-if="isNone"
        href="#"
        :class="[buttonClass, { disabled: busy }]"
        @click.prevent="request"
    ><span class="dropdown-item-icon" v-html="plusIconHtml"></span><span class="text-truncate">{{ friendsLabel }}</span></a>

    <div v-else-if="isRequestReceived" :class="groupClass">
        <a
            href="#"
            :class="[stateClass, { disabled: busy }]"
            @click.prevent="accept"
        ><span class="dropdown-item-icon" v-html="clockIconHtml"></span><span class="text-truncate">{{ acceptLabel }}</span></a>
        <button
            type="button"
            class="dropdown-toggle"
            :class="togglerClass"
            data-bs-toggle="dropdown"
            aria-haspopup="true"
            aria-expanded="false"
        ><span class="visually-hidden">{{ toggleDropdownLabel }}</span></button>
        <ul class="dropdown-menu">
            <li>
                <a
                    href="#"
                    class="dropdown-item"
                    @click.prevent="deny"
                ><span class="dropdown-item-icon" v-html="timesIconHtml"></span>{{ denyLabel }}</a>
            </li>
        </ul>
    </div>

    <a
        v-else-if="isRequestSent"
        href="#"
        :class="[pendingClass || stateClass, { disabled: busy }]"
        @click.prevent="withdraw"
    ><span class="dropdown-item-icon" v-html="hourglassIconHtml || clockIconHtml"></span><span class="text-truncate">{{ pendingLabel }}</span></a>

    <a
        v-else-if="isFriends"
        href="#"
        :class="[stateClass, { disabled: busy }]"
        @click.prevent="end"
    ><span class="dropdown-item-icon" v-html="checkIconHtml"></span><span class="text-truncate">{{ friendsLabel }}</span></a>
</template>

<script>
/**
 * The friendship button between the viewer and another user — send a request, answer one,
 * end a friendship — mounted by `friendship\widgets\FriendshipButton`.
 *
 * The space membership island's twin (see `space/vue/MembershipButton.vue`), and for the same
 * reason: the server-rendered button was re-rendered after every transition, so the
 * presentation of the context it was rendered in had to travel to the client and back — a
 * request-supplied option array the widget had to sanitize before echoing it into markup
 * (#8381, #8382 in the 1.19 line). Here presentation is props and state is data.
 *
 * ## The states, and what each offers
 *
 * | state             | rendered                                          | action        |
 * |-------------------|---------------------------------------------------|---------------|
 * | `none`            | "＋ Friends"                                       | PUT           |
 * | `requestReceived` | "Accept Friend Request" + dropdown "Deny …"       | PUT / DELETE  |
 * | `requestSent`     | "⧗ Pending"                                        | DELETE        |
 * | `friends`         | "✓ Friends"                                        | DELETE        |
 *
 * Every one of them confirms first, exactly like the `data-action-confirm` attributes of the
 * widget it replaces — including the two phrasings that name the other user.
 *
 * ## Presentation props
 *
 * `buttonClass` carries the classes of the "add" button and `stateClass` those of the three
 * states that follow (`togglerClass`/`groupClass` the invite-style dropdown around the
 * received-request state, `pendingClass` — when given — the sent request's own look). The widget's own properties feed them. Deliberately fewer knobs
 * than the option array had: it allowed a separate class per button, which no caller ever
 * used — both core call sites give the three state buttons one look.
 *
 * Icons come as rendered markup because the icon provider is pluggable — a client cannot
 * build them.
 *
 * ## Domain events: the follow button next door
 *
 * Sending or accepting a request makes the viewer follow the other user
 * (`Friendship::add()`), so the user's `UserFollowButton` (the user module's island) has to
 * follow. After every successful transition the island dispatches
 * `user:friendship-changed` `{userId, state, isFollowing}` on the `events` bridge — the follow
 * button refetches its state when `isFollowing` differs from what it shows — and emits
 * `change` with the same payload (a `UserCard`'s host gets it as `friendship-change`; the
 * page's user state store follows the bus event).
 *
 * @since 1.20
 */
import { apiUrl, client, events, i18n, log, modal } from '@humhub/vue';

const STATE_NONE = 'none';
const STATE_REQUEST_SENT = 'requestSent';
const STATE_REQUEST_RECEIVED = 'requestReceived';
const STATE_FRIENDS = 'friends';
const FRIENDSHIP_CHANGED = 'user:friendship-changed';

export default {
    i18nCategories: ['FriendshipModule.base', 'base'],
    props: {
        userId: { type: Number, required: true },
        // Used in the confirmation dialogs, as trusted markup — see `userNameHtml`.
        userName: { type: String, default: '' },
        // FriendshipSerializer::state(), inlined by the widget. Fetched on mount when absent.
        initial: { type: Object, default: null },
        // Presentation, see the docblock.
        buttonClass: { type: String, default: 'btn btn-accent' },
        stateClass: { type: String, default: 'btn btn-accent active' },
        togglerClass: { type: String, default: 'btn btn-accent active' },
        groupClass: { type: String, default: 'btn-group' },
        // The sent request's classes; `stateClass` when empty.
        pendingClass: { type: String, default: '' },
        // Server-rendered icon markup (the icon provider is pluggable, see `Icon`).
        checkIconHtml: { type: String, default: '' },
        plusIconHtml: { type: String, default: '' },
        clockIconHtml: { type: String, default: '' },
        // The sent request's icon; the clock when empty.
        hourglassIconHtml: { type: String, default: '' },
        timesIconHtml: { type: String, default: '' },
    },
    emits: ['change'],
    data() {
        return {
            state: this.initial ? this.initial.state : null,
            isFollowing: this.initial ? !!this.initial.isFollowing : false,
            busy: false,
        };
    },
    computed: {
        endpoint() {
            return apiUrl(`user/${this.userId}/friendship`);
        },
        isNone() {
            return this.state === STATE_NONE;
        },
        isRequestSent() {
            return this.state === STATE_REQUEST_SENT;
        },
        isRequestReceived() {
            return this.state === STATE_REQUEST_RECEIVED;
        },
        isFriends() {
            return this.state === STATE_FRIENDS;
        },
        // The display name as the legacy confirmation messages carried it: bold, inside an
        // otherwise translator-authored sentence. `i18n.t()` leaves markup in the message
        // alone (`ignoreTag`), and `modal.confirm()` renders the result as HTML — hence the
        // encoding here, on the one value that is not developer-controlled.
        userNameHtml() {
            return `<strong>${this.escape(this.userName)}</strong>`;
        },
        friendsLabel() {
            return i18n.t('FriendshipModule.base', 'Friends');
        },
        acceptLabel() {
            return i18n.t('FriendshipModule.base', 'Accept Friend Request');
        },
        denyLabel() {
            return i18n.t('FriendshipModule.base', 'Deny friend request');
        },
        pendingLabel() {
            return i18n.t('FriendshipModule.base', 'Pending');
        },
        toggleDropdownLabel() {
            return i18n.t('base', 'More actions');
        },
    },
    created() {
        if (this.state === null) {
            this.load();
        }
    },
    methods: {
        load() {
            client.get(this.endpoint).then((response) => {
                this.apply(response);
            }).catch((response) => {
                log.error(response, true);
                // Without a state the island renders nothing at all - a plain no-relation
                // state at least keeps a button around, and every transition is guarded
                // server side anyway.
                this.apply({ state: STATE_NONE });
            });
        },
        request() {
            return this.confirmThen(
                i18n.t(
                    'FriendshipModule.base',
                    'Would you like to send a friendship request to {userName}?',
                    { userName: this.userNameHtml },
                ),
                () => this.affirm(),
            );
        },
        accept() {
            return this.confirmThen(
                i18n.t('FriendshipModule.base', 'Would you like to accept the friendship request?'),
                () => this.affirm(),
            );
        },
        deny() {
            return this.confirmThen(
                i18n.t('FriendshipModule.base', 'Would you like to withdraw the friendship request?'),
                () => this.remove(),
            );
        },
        withdraw() {
            return this.confirmThen(
                i18n.t('FriendshipModule.base', 'Would you like to withdraw your friendship request?'),
                () => this.remove(),
            );
        },
        end() {
            return this.confirmThen(
                i18n.t(
                    'FriendshipModule.base',
                    'Would you like to end your friendship with {userName}?',
                    { userName: this.userNameHtml },
                ),
                () => this.remove(),
            );
        },
        confirmThen(body, action) {
            if (this.busy) {
                return Promise.resolve();
            }

            return modal.confirm({ body }).then((confirmed) => (confirmed ? action() : null));
        },
        /**
         * PUT: sends the request, or accepts the one this user sent — the server decides
         * which from the current state.
         */
        affirm() {
            return this.mutate(() => client.put(this.endpoint));
        },
        /**
         * DELETE: withdraws, denies or ends.
         */
        remove() {
            return this.mutate(() => client.del(this.endpoint));
        },
        /**
         * Every transition answers the new state, so there is nothing to derive here: apply
         * it, then tell what depends on it (see "Domain events").
         */
        mutate(request) {
            if (this.busy) {
                return Promise.resolve();
            }

            this.busy = true;

            return request().then((response) => {
                this.busy = false;
                this.apply(response);
                const payload = { userId: this.userId, state: this.state, isFollowing: this.isFollowing };
                events.trigger(FRIENDSHIP_CHANGED, [payload]);
                this.$emit('change', payload);
            }).catch((response) => {
                this.busy = false;
                log.error(response, true);
            });
        },
        apply(state) {
            this.state = state.state;
            this.isFollowing = !!state.isFollowing;
        },
        escape(value) {
            const element = document.createElement('div');
            element.textContent = String(value);

            return element.innerHTML;
        },
    },
};
</script>
