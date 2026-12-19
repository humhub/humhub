import { vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';

/**
 * Mounts a user or space card whose state store answers `state` for the card's item: a state,
 * `null` (none — the item is missing from the answer) or `undefined` (still loading — the
 * request never answers). The card loads it itself, as on any page.
 *
 * @param {object} store the card's state module (`userStates.js`, `spaceStates.js`)
 * @param {object} component the card
 * @param {object} options `props`, `state`, `config` (the `user.card` config) with its
 *        `configKey`, and anything `mount()` takes besides
 */
export const mountWithState = async (store, component, { props, state, config, configKey, ...options }) => {
    store.reset();
    if (configKey) {
        const cardConfig = globalThis.humhub.config.module(configKey);
        Object.keys(cardConfig).forEach((key) => delete cardConfig[key]);
        Object.assign(cardConfig, config || {});
    }

    globalThis.humhubStubs.client.get = vi.fn((url) => {
        if (state === undefined) {
            return new Promise(() => {});
        }
        const ids = new URL(url, 'http://x').searchParams.getAll('ids[]');
        return Promise.resolve({ results: state === null ? {} : Object.fromEntries(ids.map((id) => [id, state])) });
    });

    const wrapper = mount(component, { props, ...options });
    await flushPromises();
    return wrapper;
};
