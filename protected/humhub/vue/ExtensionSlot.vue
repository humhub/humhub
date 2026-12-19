<template>
    <component
        v-for="entry in visibleEntries"
        :is="entry.component"
        :key="entry.id"
        v-bind="readonlyContext"
    />
</template>

<script>
/**
 * The Vue analog of PHP widget stacks (`\humhub\widgets\BaseStack` and friends): renders a
 * named extension point that other modules hook into without forking the host component's
 * template.
 *
 * ```html
 * <!-- inside CommentEntry.vue -->
 * <ExtensionSlot name="comment.links" :context="{ comment }" />
 * ```
 *
 * ```js
 * // another module's own vue/index.js
 * import { registerSlotComponent } from '@humhub/vue';
 * registerSlotComponent('comment.links', 'MyReactionButton', { id: 'reaction', sortOrder: 150 });
 * // removeSlotComponent('comment.links', 'reaction'); // suppresses an entry by id
 * ```
 *
 * ## Entries have ids
 *
 * Every entry of a slot has an `id` (by default its component name). Registering an id that
 * is taken replaces that entry in place, and `removeSlotComponent()` suppresses one — the
 * core's own entries included, which register into their slots like any module's (e.g. the
 * card actions `user.card-actions`/`space.card-actions`). That is the `DropdownMenu` entry
 * semantics, for a free-form fragment instead of a menu item.
 *
 * ## Naming convention
 *
 * Slot names follow `<module>.<region>` (e.g. `comment.links`) — the same "who owns this
 * extension point" convention PHP stack widget names already use. A named extension point
 * that is a menu of items described as data (e.g. `CommentControls`' `comment.controls`)
 * is a `DropdownMenu` `menuId` via `registerMenuEntry()`/`removeMenuEntry()` instead —
 * see docs/develop/ui-js-vuejs-extensions.md, "Menu entries vs. extension slots".
 *
 * ## Silent when empty
 *
 * A slot with no registrations, or whose only registrations are for components that are
 * not (yet) registered, renders nothing — no placeholder, no warning. Modules stay
 * optional: a host component's template does not need to know or care whether anything
 * extends it.
 *
 * ## Reactivity
 *
 * Entries appear once both halves of a registration are there, without the host island remounting: the slot
 * registry (`getSlotComponents()`) is reactive, and `isRegistered()` follows later component registrations
 * (protected/humhub/vue/runtime/components.js).
 *
 * ## Read-only context
 *
 * An entry gets the context to read, not to change: its objects are handed down read-only
 * (`readonly()`), so an extension cannot change the host's state behind its back. It reports
 * what it wants changed with an event, as the card actions do (`follow-change`).
 *
 * @since 1.20
 */
import { readonly } from 'vue';
import { isRegistered } from '@humhub/vue';
import { getSlotComponents } from './runtime/registry/slots.js';

export default {
    name: 'ExtensionSlot',
    props: {
        name: { type: String, required: true },
        context: { type: Object, default: () => ({}) },
    },
    computed: {
        readonlyContext() {
            return readonly(this.context);
        },
        visibleEntries() {
            return getSlotComponents(this.name).filter((entry) => isRegistered(entry.component));
        },
    },
};
</script>
