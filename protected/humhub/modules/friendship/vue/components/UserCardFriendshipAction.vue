<template>
    <FriendshipButton
        v-if="friendshipEnabled && state.friendship"
        :user-id="user.id"
        :user-name="user.displayName"
        :initial="state.friendship"
        button-class="btn btn-primary entity-card-action"
        state-class="btn btn-light entity-card-action"
        toggler-class="btn btn-light"
        group-class="btn-group entity-card-action"
        pending-class="btn btn-ghost entity-card-action"
        :check-icon-html="icons.check || ''"
        :plus-icon-html="icons.plus || ''"
        :clock-icon-html="icons.clock || ''"
        :hourglass-icon-html="icons.hourglass || ''"
        :times-icon-html="icons.times || ''"
        @change="$emit('friendship-change', $event)"
    />
</template>

<script>
import FriendshipButton from '../FriendshipButton.vue';

/**
 * The friendship action of a People browser card, the friendship module's entry
 * `friendship` (sortOrder 100) of the `user.card-actions` slot (registered in `vue/index.js`):
 * the `FriendshipButton`, fed from the card's state (`state.friendship`) without a request of
 * its own. Rendered while the friendship system is on. Add friend is primary, Pending ghost, the
 * other states light (docs/ui/entity-card.md#relationship-buttons).
 *
 * Receives the `user.card-actions` context (see the user module's `UserCard`) and emits
 * `friendship-change` with the button's `change` payload — the context's `onFriendshipChange`.
 *
 * @since 1.20
 */
export default {
    name: 'UserCardFriendshipAction',
    // Loaded by the slot before the action shows (the card's island only preloads its own)
    i18nCategories: ['FriendshipModule.base'],
    components: { FriendshipButton },
    // The whole context is spread onto the component; what it does not use must not become
    // attributes of the button.
    inheritAttrs: false,
    props: {
        user: { type: Object, required: true },
        state: { type: Object, required: true },
        icons: { type: Object, default: () => ({}) },
        friendshipEnabled: { type: Boolean, default: false },
    },
    emits: ['friendship-change'],
};
</script>
