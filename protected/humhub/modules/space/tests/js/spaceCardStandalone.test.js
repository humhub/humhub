import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import SpaceCard from '../../vue/SpaceCard.vue';
import ExtensionSlot from '../../../../vue/ExtensionSlot.vue';
import HumHubForm from '../../../../vue/HumHubForm.vue';
import TextareaField from '../../../../vue/TextareaField.vue';
import UiModal from '../../../../vue/UiModal.vue';
import SpaceCardFollowAction from '../../vue/components/SpaceCardFollowAction.vue';
import SpaceCardMembershipAction from '../../vue/components/SpaceCardMembershipAction.vue';
import * as spaceStates from '../../vue/components/spaceStates.js';

await import('../../../../resources/js/humhub/humhub.url.js');
await import('../../../../resources/js/humhub/humhub.vue.js');
await import('../../vue/index.js');

const spaceItem = (id, overrides = {}) => ({
    id,
    guid: `guid-${id}`,
    name: `Space ${id}`,
    url: `/s/${id}`,
    color: '#6fdbe8',
    imageUrl: null,
    contentContainerId: 100 + id,
    description: 'A space.',
    tags: ['Product'],
    archived: false,
    bannerUrl: null,
    memberCount: 7,
    followerCount: 3,
    ...overrides,
});

const spaceState = (overrides = {}) => ({
    isMember: false,
    isFollowing: false,
    membership: { state: 'none', canJoin: true, needsApproval: false, canLeave: false, isOwner: false },
    canViewMembers: true,
    canViewFollowers: true,
    canFollow: true,
    memberCount: 7,
    followerCount: 3,
    ...overrides,
});

const statesAnswer = (state) => vi.fn((url) => Promise.resolve({
    results: Object.fromEntries(new URL(url, 'http://x').searchParams.getAll('ids[]').map((id) => [id, state])),
}));

// A card as a module's own island renders it: nothing but the space.
const mountCard = (space, props = {}) => mount(SpaceCard, {
    props: { space, ...props },
    global: { components: { ExtensionSlot, HumHubForm, TextareaField, UiModal, SpaceCardFollowAction, SpaceCardMembershipAction } },
    attachTo: document.body,
});

const config = () => globalThis.humhub.config.module('space.card');

describe('SpaceCard on any page', () => {
    beforeEach(() => {
        document.body.replaceChildren();
        spaceStates.reset();
        globalThis.humhub.modules.url.config.template = '/index.php?r=__route__';
        globalThis.humhubStubs.event._handlers.clear();
        globalThis.humhubStubs.client.get = statesAnswer(spaceState());
        // `space\Module::getCardConfig()`
        Object.assign(config(), { icons: {} });
    });

    afterEach(() => {
        Object.keys(config()).forEach((key) => delete config()[key]);
    });

    it('loads the states of all cards of a tick in one request', async () => {
        const cards = [1, 2].map((id) => mountCard(spaceItem(id)));
        expect(cards[0].find('.entity-card-placeholder').exists()).toBe(true);
        // The counts of the item, not to be opened before the state tells whether the viewer may
        expect(cards[0].find('span.entity-card-stat-followers').exists()).toBe(true);

        await flushPromises();

        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(1);
        expect(globalThis.humhubStubs.client.get.mock.calls[0][0]).toContain('/api/v2/space/states?');
        cards.forEach((card) => {
            expect(card.find('.entity-card-placeholder').exists()).toBe(false);
            expect(card.find('button.entity-card-stat-followers').exists()).toBe(true);
            // The configured button class of the space card's Join
            expect(card.find('.entity-card-footer .entity-card-action.btn-primary').exists()).toBe(true);
            card.unmount();
        });
    });

    it('links its tags to the spaces directory', async () => {
        const card = mountCard(spaceItem(3));
        expect(card.find('a.entity-card-tag').attributes('href')).toBe('/index.php?r=space%2Fspaces&q=Product');
        await flushPromises();
        card.unmount();
    });

    it('follows the follow changes of the page and reloads a changed membership', async () => {
        const card = mountCard(spaceItem(4));
        await flushPromises();

        globalThis.humhubStubs.event.trigger('space:follow-changed', { spaceId: 4, isFollowing: true, followerCount: 9, canFollow: true });
        await flushPromises();
        expect(card.find('.entity-card-stat-followers').text()).toBe('9');

        globalThis.humhubStubs.client.get = statesAnswer(spaceState({ isMember: true, memberCount: 8, membership: { state: 'member', canLeave: true } }));
        globalThis.humhubStubs.event.trigger('space:membership-changed', { spaceId: 4, state: 'member' });
        await flushPromises();
        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(1);
        expect(card.find('.entity-card-stat-members').text()).toBe('8');
        expect(spaceStates.get(4).isMember).toBe(true);
        card.unmount();
    });

    it('forgets a state when the last card showing it unmounts', async () => {
        const first = mountCard(spaceItem(5));
        const second = mountCard(spaceItem(5));
        await flushPromises();
        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(1);

        first.unmount();
        expect(spaceStates.get(5)).toBeDefined();
        second.unmount();
        expect(spaceStates.get(5)).toBeUndefined();

        const later = mountCard(spaceItem(5));
        await flushPromises();
        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(2);
        expect(later.find('.entity-card-footer').exists()).toBe(true);
        later.unmount();
    });

    it('loads the state of another space given to the same card', async () => {
        const card = mountCard(spaceItem(6));
        await flushPromises();
        expect(spaceStates.get(6)).toBeDefined();

        await card.setProps({ space: spaceItem(8) });
        expect(card.find('.entity-card-placeholder').exists()).toBe(true);
        await flushPromises();

        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(2);
        expect(globalThis.humhubStubs.client.get.mock.calls[1][0]).toContain('ids%5B%5D=8');
        expect(spaceStates.get(8)).toBeDefined();
        expect(spaceStates.get(6)).toBeUndefined();
        expect(card.find('.entity-card-placeholder').exists()).toBe(false);
        card.unmount();
    });

    it('keeps no state of an answer that arrives after the card unmounted', async () => {
        let answer;
        globalThis.humhubStubs.client.get = vi.fn(() => new Promise((resolve) => {
            answer = resolve;
        }));
        const card = mountCard(spaceItem(9));
        await flushPromises();
        card.unmount();

        answer({ results: { 9: spaceState() } });
        await flushPromises();
        expect(spaceStates.get(9)).toBeUndefined();
    });

    it('subscribes to the bus once, however often the store was reset', async () => {
        spaceStates.reset();
        const first = mountCard(spaceItem(10));
        await flushPromises();
        first.unmount();
        spaceStates.reset();
        const card = mountCard(spaceItem(10));
        await flushPromises();

        globalThis.humhubStubs.client.get = statesAnswer(spaceState({ isMember: true }));
        globalThis.humhubStubs.event.trigger('space:membership-changed', { spaceId: 10, state: 'member' });
        await flushPromises();
        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(1);
        card.unmount();
    });

    it('ignores the changes of spaces it does not show', async () => {
        globalThis.humhubStubs.client.get = vi.fn();
        globalThis.humhubStubs.event.trigger('space:membership-changed', { spaceId: 99, state: 'member' });
        await flushPromises();

        expect(globalThis.humhubStubs.client.get).not.toHaveBeenCalled();
    });

    it('warns once when the page did not register its cards', async () => {
        Object.keys(config()).forEach((key) => delete config()[key]);
        globalThis.humhubStubs.logCalls.warn.length = 0;

        const cards = [1, 2].map((id) => mountCard(spaceItem(id)));
        await flushPromises();

        const warnings = globalThis.humhubStubs.logCalls.warn.filter(([message]) => String(message).startsWith('SpaceCard:'));
        expect(warnings).toHaveLength(1);
        expect(warnings[0][0]).toContain("VueExtensions::register($view, 'space.card')");
        cards.forEach((card) => card.unmount());
    });

    it('asks nothing and shows no footer for a guest', async () => {
        const userConfig = globalThis.humhub.config.module('user');
        userConfig.isGuest = true;
        try {
            const card = mountCard(spaceItem(7));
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
