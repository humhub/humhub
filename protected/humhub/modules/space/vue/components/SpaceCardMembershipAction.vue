<template>
    <MembershipButton
        :space-id="space.id"
        :space-name="space.name"
        :space-url="space.url"
        :initial="state.membership || null"
        button-class="btn btn-primary entity-card-action"
        pending-class="btn btn-light entity-card-action"
        member-class="btn btn-light entity-card-action"
        toggler-class="btn btn-primary"
        group-class="btn-group entity-card-action"
        show-member-state
        :check-icon-html="icons.check || ''"
        :clock-icon-html="icons.clock || ''"
        :user-icon-html="icons.user || ''"
    />
</template>

<script>
import MembershipButton from '../MembershipButton.vue';

/**
 * The membership action of a spaces browser card, the core's entry `membership` (sortOrder
 * 100) of the `space.card-actions` slot (registered in `vue/index.js`): the
 * `MembershipButton`, fed from the card's state (`state.membership`) without a request of its
 * own. A membership change reaches the directory as `space:membership-changed`. Join is primary,
 * Pending and Member light (docs/ui/entity-card.md#relationship-buttons).
 *
 * Receives the `space.card-actions` context (see `SpaceCard`).
 *
 * @since 1.20
 */
export default {
    name: 'SpaceCardMembershipAction',
    components: { MembershipButton },
    // The whole context is spread onto the component; what it does not use must not become
    // attributes of the button.
    inheritAttrs: false,
    props: {
        space: { type: Object, required: true },
        state: { type: Object, required: true },
        icons: { type: Object, default: () => ({}) },
    },
};
</script>
