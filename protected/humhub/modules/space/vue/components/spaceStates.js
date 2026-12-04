/**
 * What the viewer is to the spaces shown on space cards — one store for the page, shared by every
 * island of the space bundle (the spaces directory's included), on the core `createStateStore()`:
 * a card calls `load(id)` while it shows the space and `release(id)` when it stops, the ids of a
 * tick go out in one `GET space/states`, and `get(id)` is the state (`undefined` while it loads,
 * `null` when there is none).
 *
 * A follow change made anywhere on the page (`space:follow-changed`) is merged into the state it
 * holds; a membership change (`space:membership-changed`) loads that space's state again —
 * membership, the follow offer and the counts all change with it.
 *
 * @since 1.20
 */
import { createStateStore, events } from '@humhub/vue';
import { fetchStates } from './spaceApi.js';

// Created on first use: `@humhub/vue` is there once the page (or a test) has loaded the core.
let store = null;

const onFollowChanged = (event, payload) => {
    if (store && payload) {
        store.merge(payload.spaceId, { isFollowing: payload.isFollowing, followerCount: payload.followerCount, canFollow: payload.canFollow });
    }
};

const onMembershipChanged = (event, payload) => {
    if (store && payload && store.get(payload.spaceId)) {
        store.refresh(payload.spaceId);
    }
};

const getStore = () => {
    if (store) {
        return store;
    }
    store = createStateStore({ fetch: fetchStates });
    events.on('space:follow-changed', onFollowChanged);
    events.on('space:membership-changed', onMembershipChanged);
    return store;
};

export const load = (id) => getStore().load(id);

export const release = (id) => getStore().release(id);

export const get = (id) => getStore().get(id);

/** Forgets every state and the bus subscriptions (tests). */
export const reset = () => {
    if (!store) {
        return;
    }
    store.reset();
    store = null;
    events.off('space:follow-changed', onFollowChanged);
    events.off('space:membership-changed', onMembershipChanged);
};
