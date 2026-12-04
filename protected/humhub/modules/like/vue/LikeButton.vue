<template>
    <span v-if="ready" class="likeLinkContainer">
        <template v-if="guest">
            <a :href="loginUrl" data-bs-target="#globalModal"><i class="ti ti-thumb-up" aria-hidden="true"></i>{{ likeLabel }}</a>
            <!--
                The `{{ ' ' }}` interpolation is load-bearing, not decorative: legacy
                `likeLink.php` had this as whitespace (a newline+indent) BETWEEN the anchor
                and this span, which the browser collapses to a single rendered space. Vue's
                template compiler (`whitespace: 'condense'`, the default) strips a purely
                static whitespace-only text node containing a newline entirely rather than
                collapsing it — an interpolation is not static text, so it survives condensing
                and keeps rendering "Like (2)" instead of "Like(2)".
            -->
            <template v-if="count > 0">{{ ' ' }}<span class="likeCount">({{ count }})</span></template>
        </template>
        <template v-else>
            <!--
                One element for both states: it keeps the keyboard focus when its text changes (WCAG
                2.4.3). A button to the screen reader, which a link with `href="#"` would not be.
            -->
            <a
                href="#"
                role="button"
                :class="[liked ? 'unlike' : 'like', 'likeAnchor']"
                @click.prevent="toggle()"
                @keydown.space.prevent="toggle()"
            ><i :class="['ti', liked ? 'ti-thumb-up-filled' : 'ti-thumb-up']" aria-hidden="true"></i>{{ liked ? unlikeLabel : likeLabel }}</a>
            <!-- See the guest branch's own comment above on the `{{ ' ' }}` interpolation. -->
            <template v-if="count > 0">{{ ' ' }}<a href="#" :aria-label="userListLinkLabel" aria-haspopup="dialog" @click.prevent="showUserList = true">
                <span class="likeCount">({{ count }})</span>
            </a></template>
        </template>

        <UiModal v-model:show="showUserList">
            <template #header="{ titleId }">
                <h5 class="modal-title" :id="titleId" v-html="userListTitle"></h5>
                <button type="button" class="btn-close" :aria-label="closeLabel" @click="showUserList = false"></button>
            </template>
            <UserList v-if="showUserList" :url="userListUrl" @user-click="showUserList = false" />
            <template #footer>
                <button type="button" class="btn btn-light" @click="showUserList = false">{{ closeLabel }}</button>
            </template>
        </UiModal>
    </span>
</template>

<script>
import { announce, apiUrl, client, getConfig, i18n, log } from '@humhub/vue';

export default {
    // `UserModule.base` and `base` are needed here, not just `LikeModule.base`, because the
    // mounter (humhub.vueInternal.mount.js's mountElement()) only preloads `i18nCategories` off the
    // TOP-LEVEL island component - this one. `UserList` (nested inside the modal below, see
    // its own `i18nCategories`) and `UiModal`'s implicit reliance on `closeLabel` never get a
    // preload of their own; declaring both categories here is what keeps their strings out of
    // the English fallback on a cold cache. See CommentSection.vue's own `i18nCategories` for
    // the same pattern (a top-level island preloading categories its nested children need).
    i18nCategories: ['LikeModule.base', 'UserModule.base', 'base'],
    props: {
        recordId: { type: Number, required: true },
        likeCount: { type: Number, default: null },
        currentUserLiked: { type: Boolean, default: null },
    },
    data() {
        return {
            liked: this.currentUserLiked,
            count: this.likeCount,
            busy: false,
            showUserList: false,
        };
    },
    computed: {
        // Guests never get a liked state from the server (LikeLink always sends
        // `currentUserLiked: false` for them) — the like/unlike anchors and the
        // user-list link are member-only, so ready() must not wait on `liked`.
        ready() {
            return this.guest ? this.count !== null : (this.liked !== null && this.count !== null);
        },
        guest() {
            return getConfig('user').isGuest === true;
        },
        loginUrl() {
            return getConfig('user').loginUrl;
        },
        likeLabel() {
            // Full i18n.t(category, message) form with string literals — required by message extraction
            return i18n.t('LikeModule.base', 'Like');
        },
        unlikeLabel() {
            return i18n.t('LikeModule.base', 'Unlike');
        },
        userListUrl() {
            // The API's list endpoint answers `{results: [<user>], total, page, pages}` —
            // exactly what UserList consumes.
            return apiUrl(`like/${this.recordId}/users`);
        },
        // Same message key the legacy HTML user-list action used for the modal title
        // (`Yii::t('LikeModule.base', "<strong>Users</strong> who like this")`) - kept
        // as trusted, translator-authored markup (rendered via v-html in the template,
        // same trust boundary the legacy `Modal::beginDialog(['title' => $title])` call
        // already had for this exact string - see `humhub\widgets\modal\Modal`'s "not
        // html encoded!" docblock on `$title`), not user input.
        userListTitle() {
            return i18n.t('LikeModule.base', '<strong>Users</strong> who like this');
        },
        // The count opens the list of the users: "Users who like this (2)" rather than "(2)"
        userListLinkLabel() {
            return this.userListTitle.replace(/<[^>]*>/g, '') + ' (' + this.count + ')';
        },
        // Used for both the header close button's aria-label and the footer Close
        // button's visible label below - 'base' is preloaded via `i18nCategories`
        // above precisely so this reads translated on a cold cache too.
        closeLabel() {
            return i18n.t('base', 'Close');
        },
    },
    created() {
        if (!this.ready) {
            this.load();
        }
    },
    methods: {
        // What a screen reader says after a toggle: the new state and the count, both shown away from
        // the focus (WCAG 4.1.3)
        stateMessage() {
            if (this.liked) {
                return i18n.t(
                    'LikeModule.base',
                    '{others,plural,=0{You like this.} =1{You and one other person like this.} other{You and # others like this.}}',
                    { others: Math.max(this.count - 1, 0) },
                );
            }

            return i18n.t(
                'LikeModule.base',
                '{count,plural,=0{You no longer like this.} =1{You no longer like this. One person likes this.} other{You no longer like this. # people like this.}}',
                { count: this.count },
            );
        },
        load() {
            client.get(apiUrl(`like/${this.recordId}`)).then((response) => {
                this.liked = response.liked;
                this.count = response.total;
            }).catch((e) => {
                log.error(e, true);
                // Without this the island stays invisible forever (ready()
                // never turns true) — fall back to a plain, un-liked state so
                // the button still renders; a later toggle() just likes.
                this.liked = false;
                this.count = 0;
            });
        },
        toggle() {
            if (this.busy) {
                return;
            }
            this.busy = true;

            // The caller's like of the record: PUT likes, DELETE unlikes, both answer the
            // {total, liked, canLike} state shape.
            const endpoint = apiUrl(`like/${this.recordId}`);
            const request = this.liked ? client.del(endpoint) : client.put(endpoint);

            request.then((response) => {
                this.liked = response.liked;
                this.count = response.total;
                this.busy = false;
                announce(this.stateMessage());
                if (this.liked) {
                    // Legacy bridge: StreamEntry toggles its notification links on this event
                    jQuery(this.$el).trigger('humhub:like:liked');
                }
            }).catch((e) => {
                this.busy = false;
                log.error(e, true);
            });
        },
    },
};
</script>
