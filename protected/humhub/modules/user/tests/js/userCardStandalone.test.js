import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import UserCard from '../../vue/UserCard.vue';
import ExtensionSlot from '../../../../vue/ExtensionSlot.vue';
import FriendshipButton from '../../../../modules/friendship/vue/FriendshipButton.vue';
import UserCardFollowAction from '../../vue/components/UserCardFollowAction.vue';
import UserCardFriendshipAction from '../../../../modules/friendship/vue/components/UserCardFriendshipAction.vue';
import * as userStates from '../../vue/components/userStates.js';

await import('../../../../resources/js/humhub/humhub.url.js');
await import('../../../../resources/js/humhub/humhub.vue.js');
await import('../../vue/index.js');
await import('../../../../modules/friendship/vue/index.js');

const userItem = (id, overrides = {}) => ({
    id,
    guid: `guid-${id}`,
    displayName: `User ${id}`,
    url: `/u/${id}`,
    imageUrl: '/img.jpg',
    contentContainerId: 100 + id,
    bannerUrl: null,
    title: null,
    details: [],
    tags: ['Agile'],
    followerCount: 3,
    friendCount: 2,
    ...overrides,
});

// A `user/states` entry, with the counts as the list item has them
const userState = (overrides = {}) => ({
    isSelf: false,
    isFollowing: false,
    canFollow: true,
    friendship: { state: 'none', isFollowing: false },
    followerCount: 3,
    friendCount: 2,
    ...overrides,
});

// A card as a module's own island renders it: nothing but the user.
const mountCard = (user, props = {}) => mount(UserCard, {
    props: { user, ...props },
    global: { components: { ExtensionSlot, FriendshipButton, UserCardFollowAction, UserCardFriendshipAction } },
    attachTo: document.body,
});

const config = () => globalThis.humhub.config.module('user.card');

describe('UserCard on any page', () => {
    beforeEach(() => {
        document.body.replaceChildren();
        userStates.reset();
        globalThis.humhub.modules.url.config.template = '/index.php?r=__route__';
        globalThis.humhubStubs.event._handlers.clear();
        globalThis.humhubStubs.client.get = vi.fn((url) => Promise.resolve({
            results: Object.fromEntries(new URL(url, 'http://x').searchParams.getAll('ids[]').map((id) => [id, userState()])),
        }));
        Object.assign(config(), {
            icons: { plus: '<i class="ti ti-plus"></i>' },
            followEnabled: true,
            friendshipEnabled: true,
        });
    });

    afterEach(() => {
        Object.keys(config()).forEach((key) => delete config()[key]);
    });

    it('loads the states of all cards of a tick in one request', async () => {
        const cards = [1, 2, 3].map((id) => mountCard(userItem(id)));
        // The placeholder while the states load
        expect(cards[0].find('.entity-card-placeholder').exists()).toBe(true);

        await flushPromises();

        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(1);
        const url = globalThis.humhubStubs.client.get.mock.calls[0][0];
        expect(url).toContain('/api/v2/user/states?');
        cards.forEach((card) => {
            expect(card.find('.entity-card-placeholder').exists()).toBe(false);
            // The friendship action, fed by the store's state
            expect(card.find('.entity-card-footer a.entity-card-action.btn-primary').exists()).toBe(true);
            card.unmount();
        });
    });

    it('has no footer when the user has no state', async () => {
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve({ results: {} }));
        const card = mountCard(userItem(4));
        await flushPromises();

        expect(card.find('.entity-card-footer').exists()).toBe(false);
        card.unmount();
    });

    it('links its tags to the People directory and takes a tag URL of the host', async () => {
        const card = mountCard(userItem(5));
        expect(card.find('a.entity-card-tag').attributes('href')).toBe('/index.php?r=user%2Fpeople&tag=Agile');

        const own = mountCard(userItem(6), { tagUrl: '/map?tag={tag}' });
        expect(own.find('a.entity-card-tag').attributes('href')).toBe('/map?tag=Agile');
        await flushPromises();
        card.unmount();
        own.unmount();
    });

    it('follows the follow and friendship changes of the page', async () => {
        Object.assign(config(), { friendshipEnabled: false });
        const card = mountCard(userItem(8));
        await flushPromises();
        expect(card.find('.entity-card-stat-followers').text()).toBe('3');

        globalThis.humhubStubs.event.trigger('user:follow-changed', { userId: 8, isFollowing: true, followerCount: 4, canFollow: true });
        await flushPromises();
        expect(card.find('.entity-card-stat-followers').text()).toBe('4');
        expect(userStates.get(8).isFollowing).toBe(true);

        card.unmount();

        Object.assign(config(), { friendshipEnabled: true });
        const friend = mountCard(userItem(11));
        await flushPromises();
        expect(friend.find('.entity-card-stat-friends').text()).toBe('2');
        globalThis.humhubStubs.event.trigger('user:friendship-changed', { userId: 11, state: 'friends', isFollowing: true });
        await flushPromises();
        expect(friend.find('.entity-card-stat-friends').text()).toBe('3');
        expect(userStates.get(11).friendship.state).toBe('friends');
        globalThis.humhubStubs.event.trigger('user:friendship-changed', { userId: 11, state: 'none', isFollowing: true });
        await flushPromises();
        expect(friend.find('.entity-card-stat-friends').text()).toBe('2');
        friend.unmount();
    });

    it('forgets a state when the last card showing it unmounts', async () => {
        const first = mountCard(userItem(12));
        const second = mountCard(userItem(12));
        await flushPromises();
        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(1);

        first.unmount();
        expect(userStates.get(12)).toBeDefined();
        second.unmount();
        expect(userStates.get(12)).toBeUndefined();

        const later = mountCard(userItem(12));
        await flushPromises();
        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(2);
        expect(later.find('.entity-card-footer').exists()).toBe(true);
        later.unmount();
    });

    it('shows the friend count of the state over the item\'s, also after a remount', async () => {
        const card = mountCard(userItem(13));
        await flushPromises();
        globalThis.humhubStubs.event.trigger('user:friendship-changed', { userId: 13, state: 'friends', isFollowing: true });
        await flushPromises();
        expect(card.find('.entity-card-stat-friends').text()).toBe('3');
        card.unmount();

        // The state is loaded again with the current count; the old item (2) does not win
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve({ results: { 13: userState({ friendCount: 3, friendship: { state: 'friends', isFollowing: true } }) } }));
        const remounted = mountCard(userItem(13));
        await flushPromises();
        expect(remounted.find('.entity-card-stat-friends').text()).toBe('3');
        remounted.unmount();
    });

    it('loads the state of another user given to the same card', async () => {
        const card = mountCard(userItem(14));
        await flushPromises();
        expect(userStates.get(14)).toBeDefined();

        await card.setProps({ user: userItem(15) });
        expect(card.find('.entity-card-placeholder').exists()).toBe(true);
        await flushPromises();

        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(2);
        expect(globalThis.humhubStubs.client.get.mock.calls[1][0]).toContain('ids%5B%5D=15');
        expect(userStates.get(15)).toBeDefined();
        expect(userStates.get(14)).toBeUndefined();
        expect(card.find('.entity-card-placeholder').exists()).toBe(false);
        card.unmount();
    });

    it('keeps no state of an answer that arrives after the card unmounted', async () => {
        let answer;
        globalThis.humhubStubs.client.get = vi.fn(() => new Promise((resolve) => {
            answer = resolve;
        }));
        const card = mountCard(userItem(16));
        await flushPromises();
        card.unmount();

        answer({ results: { 16: userState() } });
        await flushPromises();
        expect(userStates.get(16)).toBeUndefined();
    });

    it('can leave out the stat pill', async () => {
        const card = mountCard(userItem(9), { showStats: false });
        expect(card.find('.entity-card-pill').exists()).toBe(false);
        await flushPromises();
        card.unmount();
    });

    it('warns once when the page did not register its cards', async () => {
        Object.keys(config()).forEach((key) => delete config()[key]);
        globalThis.humhubStubs.logCalls.warn.length = 0;

        const cards = [1, 2].map((id) => mountCard(userItem(id)));
        await flushPromises();

        const warnings = globalThis.humhubStubs.logCalls.warn.filter(([message]) => String(message).startsWith('UserCard:'));
        expect(warnings).toHaveLength(1);
        expect(warnings[0][0]).toContain("VueExtensions::register($view, 'user.card')");
        // No following, no friendship: no actions
        expect(cards[0].find('.entity-card-action').exists()).toBe(false);
        cards.forEach((card) => card.unmount());
    });

    it('asks nothing and shows no footer for a guest', async () => {
        const userConfig = globalThis.humhub.config.module('user');
        userConfig.isGuest = true;
        try {
            const card = mountCard(userItem(7));
            await flushPromises();

            expect(globalThis.humhubStubs.client.get).not.toHaveBeenCalled();
            expect(card.find('.entity-card-placeholder').exists()).toBe(false);
            expect(card.find('.entity-card-footer').exists()).toBe(false);
            card.unmount();
        } finally {
            delete userConfig.isGuest;
        }
    });
});
