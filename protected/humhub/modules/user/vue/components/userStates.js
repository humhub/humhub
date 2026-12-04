/**
 * What the viewer is to the users shown on user cards — one store for the page, shared by every
 * island of the user bundle (the People directory's included), on the core `createStateStore()`:
 * a card calls `load(id)` while it shows the user and `release(id)` when it stops, the ids of a
 * tick go out in one `GET user/states`, and `get(id)` is the state (`undefined` while it loads,
 * `null` when there is none).
 *
 * Follow and friendship changes made anywhere on the page (`user:follow-changed`,
 * `user:friendship-changed`) are merged into the states it holds. A friendship that begins or ends
 * moves the state's `friendCount`, which the card shows over the item's.
 *
 * @since 1.20
 */
import { createStateStore, events } from '@humhub/vue';
import { fetchStates } from './userApi.js';

const STATE_FRIENDS = 'friends';

// Created on first use: `@humhub/vue` is there once the page (or a test) has loaded the core.
let store = null;

const onFollowChanged = (event, payload) => {
    if (store && payload) {
        store.merge(payload.userId, { isFollowing: payload.isFollowing, canFollow: payload.canFollow, followerCount: payload.followerCount });
    }
};

const onFriendshipChanged = (event, payload) => {
    const state = store && payload ? store.get(payload.userId) : null;
    if (!state) {
        return;
    }
    const wasFriend = (state.friendship?.state ?? null) === STATE_FRIENDS;
    const isFriend = payload.state === STATE_FRIENDS;
    const patch = { friendship: { state: payload.state, isFollowing: payload.isFollowing } };
    if (typeof state.friendCount === 'number' && wasFriend !== isFriend) {
        patch.friendCount = Math.max(0, state.friendCount + (isFriend ? 1 : -1));
    }
    store.merge(payload.userId, patch);
};

const getStore = () => {
    if (store) {
        return store;
    }
    store = createStateStore({ fetch: fetchStates });
    events.on('user:follow-changed', onFollowChanged);
    events.on('user:friendship-changed', onFriendshipChanged);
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
    events.off('user:follow-changed', onFollowChanged);
    events.off('user:friendship-changed', onFriendshipChanged);
};
