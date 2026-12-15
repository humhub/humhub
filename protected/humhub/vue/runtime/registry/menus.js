/**
 * Menu entries: entries of other modules in a data-driven menu (`<DropdownMenu menu-id="...">`), modelled on
 * `humhub\widgets\menu\Menu` (`addEntry()`/`removeEntry()`, entries with an id and a sort order).
 *
 * See docs/develop/ui-js-vuejs-extensions.md#menu-entries
 */
import { reactive } from 'vue';
import { trackComponents } from '../components.js';
import { log } from '../log.js';
import { categoriesOf, translationsReady } from '../translations.js';
import { clear, isNonEmptyString, listOf, recordRemoval, upsertById } from './lists.js';

// menu -> [entry]
const menus = reactive({});
// menu -> [removed entry ids]
const removals = reactive({});

/**
 * Registers an entry of the menu `menuId`; the same id again replaces it in place.
 *
 * Entry: `id` (required); `label` (string or `(context) => string`) or `component` (a registered name, rendered with
 * the prop `context` instead of the built-in item); `icon`; `sortOrder` (default 1000, ascending); `condition`
 * (`(context) => boolean`); `onClick` (`(context) => void`); `i18nCategories` (the categories the label translates
 * with: the entry shows once they are loaded).
 */
export const registerMenuEntry = (menuId, entry) => {
    if (!isNonEmptyString(menuId)) {
        log.error('Invalid menu id "' + menuId + '" — must be a non-empty string');
        return;
    }

    if (!entry || typeof entry !== 'object') {
        log.error('Invalid menu entry for menu "' + menuId + '" — an entry object is required');
        return;
    }

    if (!isNonEmptyString(entry.id)) {
        log.error('Invalid menu entry id for menu "' + menuId + '" — entry.id must be a non-empty string');
        return;
    }

    const hasLabel = typeof entry.label === 'string' || typeof entry.label === 'function';
    const hasComponent = isNonEmptyString(entry.component);

    if (!hasLabel && !hasComponent) {
        log.error('Invalid menu entry "' + entry.id + '" for menu "' + menuId + '" — either label or component is required');
        return;
    }

    upsertById(listOf(menus, menuId), {
        id: entry.id,
        label: entry.label,
        icon: entry.icon || null,
        sortOrder: typeof entry.sortOrder === 'number' ? entry.sortOrder : 1000,
        condition: typeof entry.condition === 'function' ? entry.condition : null,
        onClick: typeof entry.onClick === 'function' ? entry.onClick : null,
        component: hasComponent ? entry.component : null,
        i18nCategories: Array.isArray(entry.i18nCategories) ? entry.i18nCategories.slice() : [],
    });
};

/**
 * Removes the entry `entryId` of `menuId` for good: a registered one, before or after the call, and a built-in one
 * of the menu (`DropdownMenu`'s `entries`).
 */
export const removeMenuEntry = (menuId, entryId) => {
    if (!isNonEmptyString(menuId)) {
        log.error('Invalid menu id "' + menuId + '" — must be a non-empty string');
        return;
    }

    if (!isNonEmptyString(entryId)) {
        log.error('Invalid menu entry id to remove from menu "' + menuId + '" — must be a non-empty string');
        return;
    }

    recordRemoval(removals, menuId, entryId);
};

/**
 * `{entries, removed}` of `menuId`: the registered entries in registration order (merging with the built-in ones
 * and sorting is `DropdownMenu`'s job) and the removed ids. Reactive. An entry waits for its translations.
 */
export const getMenuEntries = (menuId) => {
    // A component registered later brings its categories
    trackComponents();

    return {
        entries: (menus[menuId] || [])
            .filter((entry) => translationsReady(entry.i18nCategories) && translationsReady(categoriesOf(entry.component)))
            .map(({ id, label, icon, sortOrder, condition, onClick, component }) => ({ id, label, icon, sortOrder, condition, onClick, component })),
        removed: (removals[menuId] || []).slice(),
    };
};

/**
 * For tests: forgets every registration and removal.
 */
export const resetMenus = () => clear(menus, removals);
