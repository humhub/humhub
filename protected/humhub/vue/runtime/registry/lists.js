/**
 * Helpers of the reactive registries of entries by id (slots, menus).
 */

/**
 * The array `store[key]`, created on first use. Read back from the store: the reactive proxy, not the raw array
 * just assigned, so that the first push for a new key is tracked.
 */
export const listOf = (store, key) => {
    if (!store[key]) {
        store[key] = [];
    }

    return store[key];
};

/**
 * Adds `entry`, or replaces the entry with its id in place: it keeps its position among entries of the same
 * sort order.
 */
export const upsertById = (list, entry) => {
    const index = list.findIndex((existing) => existing.id === entry.id);

    if (index === -1) {
        list.push(entry);
    } else {
        list.splice(index, 1, entry);
    }
};

/**
 * Records the removal of `id`. A removal is permanent and also applies to an entry registered with the id later.
 */
export const recordRemoval = (store, key, id) => {
    const removed = listOf(store, key);

    if (!removed.includes(id)) {
        removed.push(id);
    }
};

export const clear = (...stores) => stores.forEach((store) => Object.keys(store).forEach((key) => delete store[key]));

export const isNonEmptyString = (value) => typeof value === 'string' && value !== '';
