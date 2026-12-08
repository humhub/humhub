/**
 * Extension slots: components of other modules rendered inside an island (`<ExtensionSlot name="...">`).
 *
 * See docs/develop/ui-js-vuejs-extensions.md#extension-slots
 */
import { reactive } from 'vue';
import { NAME_PATTERN, isRegistered, trackComponents } from '../components.js';
import { log } from '../log.js';
import { categoriesOf, translationsReady } from '../translations.js';
import { clear, isNonEmptyString, listOf, recordRemoval, upsertById } from './lists.js';

// slot -> [{id, component, sortOrder, order}]
const slots = reactive({});
// slot -> [removed entry ids]
const removals = reactive({});
// Registration order, the tie-breaker of equal sort orders
let sequence = 0;

/**
 * Renders the registered component `componentName` in every `<ExtensionSlot>` of `slotName`. The component does not
 * have to be registered yet: the entry shows once it is.
 *
 * @param {string} slotName
 * @param {string} componentName
 * @param {{id?: string, sortOrder?: number}} options `id` (default: the component name) identifies the entry: the
 *        same id again replaces it; `sortOrder` (default 100), lowest first
 */
export const registerSlotComponent = (slotName, componentName, options = {}) => {
    if (!isNonEmptyString(slotName)) {
        log.error('Invalid extension slot name "' + slotName + '" — must be a non-empty string');
        return;
    }

    if (!NAME_PATTERN.test(componentName)) {
        log.error('Invalid Vue component name "' + componentName + '" for extension slot "' + slotName + '" — PascalCase required');
        return;
    }

    if (options.id !== undefined && !isNonEmptyString(options.id)) {
        log.error('Invalid entry id "' + options.id + '" for extension slot "' + slotName + '" — must be a non-empty string');
        return;
    }

    if (!isRegistered(componentName)) {
        log.debug('Component "' + componentName + '" of extension slot "' + slotName + '" is not registered (yet) — it shows once it is');
    }

    const id = options.id ?? componentName;
    const entries = listOf(slots, slotName);
    const existing = entries.find((entry) => entry.id === id);

    upsertById(entries, {
        id,
        component: componentName,
        sortOrder: typeof options.sortOrder === 'number' ? options.sortOrder : 100,
        order: existing ? existing.order : sequence++,
    });
};

/**
 * Removes the entry `entryId` of `slotName` for good, registered before or after the call (the core's included).
 */
export const removeSlotComponent = (slotName, entryId) => {
    if (!isNonEmptyString(slotName)) {
        log.error('Invalid extension slot name "' + slotName + '" — must be a non-empty string');
        return;
    }

    if (!isNonEmptyString(entryId)) {
        log.error('Invalid entry id to remove from extension slot "' + slotName + '" — must be a non-empty string');
        return;
    }

    recordRemoval(removals, slotName, entryId);
};

/**
 * The entries of `slotName` to render, in order: `[{id, component, sortOrder}]`. Reactive. An entry waits for the
 * translations of its component.
 */
export const getSlotComponents = (slotName) => {
    const removed = removals[slotName] || [];

    // A component registered later brings its categories
    trackComponents();

    return (slots[slotName] || [])
        .filter((entry) => !removed.includes(entry.id) && translationsReady(categoriesOf(entry.component)))
        .sort((a, b) => a.sortOrder - b.sortOrder || a.order - b.order)
        .map(({ id, component, sortOrder }) => ({ id, component, sortOrder }));
};

/**
 * For tests: forgets every registration and removal.
 */
export const resetSlots = () => clear(slots, removals);
