import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises } from '@vue/test-utils';
import { mountWithState } from '../../../../tests/js/support/cardStates.mjs';
import UserCard from '../../vue/UserCard.vue';
import FriendshipButton from '../../../../modules/friendship/vue/FriendshipButton.vue';
import ExtensionSlot from '../../../../vue/ExtensionSlot.vue';
import EntityCard from '../../../../vue/EntityCard.vue';
import UserCardFollowAction from '../../vue/components/UserCardFollowAction.vue';
import UserCardFriendshipAction from '../../../../modules/friendship/vue/components/UserCardFriendshipAction.vue';
import * as userStates from '../../vue/components/userStates.js';

await import('../../../../resources/js/humhub/humhub.url.js');
await import('../../../../resources/js/humhub/humhub.vue.js');
// The entries of the `user.card-actions` slot, registered as in production.
await import('../../vue/index.js');
await import('../../../../modules/friendship/vue/index.js');

const vueModule = globalThis.humhub.modules.vue;

// An item of `GET /api/v2/user` (UserSerializer::list()).
const userItem = (overrides = {}) => ({
    id: 7,
    guid: 'guid-7',
    displayName: 'Sara Schuster',
    url: '/u/sara',
    imageUrl: '/img/sara.jpg',
    contentContainerId: 12,
    bannerUrl: null,
    title: 'Sales Manager',
    details: ['GB Branch', '+44 020 555 5015'],
    tags: ['Leadership', 'Agile'],
    followerCount: 3,
    friendCount: 2,
    ...overrides,
});

// A `user/states` entry.
const userState = (overrides = {}) => ({
    isSelf: false,
    isFollowing: false,
    canFollow: true,
    friendship: { state: 'none', isFollowing: false },
    ...overrides,
});

// `user\Module::$cardButtonClasses`, in the `user.card` config
const buttons = {
    friendClass: 'btn btn-primary',
    friendStateClass: 'btn btn-light',
    friendPendingClass: 'btn btn-ghost',
    friendTogglerClass: 'btn btn-light',
    friendGroupClass: 'btn-group',
    followClass: 'btn btn-accent',
    followingClass: 'btn btn-light',
    placeholderClass: 'btn btn-light',
};

const components = { ExtensionSlot, FriendshipButton, UserCardFollowAction, UserCardFriendshipAction };

/**
 * Mounts a card whose store answers `state` (`null`: none, `undefined`: still loading);
 * `followEnabled`, `friendshipEnabled` and `icons` go into the `user.card` config.
 */
const mountCard = ({ state, followEnabled = true, friendshipEnabled = true, icons = { check: '<i class="ti ti-check"></i>' }, ...props } = {}, options = {}) => mountWithState(userStates, UserCard, {
    props: { user: userItem(), ...props },
    state,
    config: { buttons, followEnabled, friendshipEnabled, icons },
    configKey: 'user.card',
    global: { components: { ...components, ...(options.components || {}) } },
    slots: options.slots,
    attachTo: document.body,
});

describe('UserCard', () => {
    beforeEach(() => {
        document.body.replaceChildren();
        globalThis.humhub.modules.url.config.template = '/index.php?r=__route__';
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve({}));
        globalThis.humhubStubs.client.ajax = vi.fn(() => Promise.resolve({ isFollowing: true, followerCount: 4, canFollow: true }));
        globalThis.humhubStubs.modal.global.load = vi.fn(() => Promise.resolve());
        globalThis.humhubStubs.modal.confirm = vi.fn(() => Promise.resolve(true));
        globalThis.humhubStubs.event._handlers.clear();
    });

    it('renders cover, avatar, name, title, details and tags', async () => {
        const wrapper = await mountCard({ state: userState() });

        const title = wrapper.find('a.entity-card-title');
        expect(title.text()).toBe('Sara Schuster');
        expect(title.attributes('href')).toBe('/u/sara');
        const avatar = wrapper.find('a.entity-card-avatar');
        expect(avatar.attributes('href')).toBe('/u/sara');
        expect(avatar.attributes('aria-hidden')).toBe('true');
        expect(avatar.find('img').attributes('style')).toContain('width: var(--hh-content-container-image-width, 80px)');
        // Without a banner the cover is plain grey (from the stylesheet).
        expect(wrapper.find('.entity-card-cover').attributes('style')).toBeUndefined();
        expect(wrapper.find('.entity-card-subtitle').text()).toBe('Sales Manager');
        expect(wrapper.findAll('.people-card-detail').map((line) => line.text())).toEqual(['GB Branch', '+44 020 555 5015']);
        expect(wrapper.findAll('.entity-card-tag').map((tag) => tag.text())).toEqual(['Leadership', 'Agile']);
        wrapper.unmount();
    });

    it('uses the banner as cover and leaves out an empty title', async () => {
        const wrapper = await mountCard({ user: userItem({ bannerUrl: '/banner.jpg', title: null, details: [], tags: [] }), state: null });

        expect(wrapper.find('.entity-card-cover').attributes('style')).toContain('background-image: url("/banner.jpg")');
        expect(wrapper.find('.entity-card-subtitle').exists()).toBe(false);
        expect(wrapper.find('.entity-card-body').exists()).toBe(true);
        expect(wrapper.find('.entity-card-tags').exists()).toBe(false);
        wrapper.unmount();
    });

    describe('stat pill', () => {
        it('shows the friends while friendship is on, opening the friend list', async () => {
            const wrapper = await mountCard({ state: userState() });

            const stat = wrapper.find('.entity-card-stat-friends');
            expect(stat.text()).toBe('2');
            expect(stat.attributes('aria-label')).toBe('2 Friends');
            expect(wrapper.find('.entity-card-stat-followers').exists()).toBe(false);

            await stat.trigger('click');
            expect(globalThis.humhubStubs.modal.global.load).toHaveBeenCalledWith('/index.php?r=friendship%2Flist%2Fpopup&userId=7');
            wrapper.unmount();
        });

        it('shows the followers otherwise, opening the follower list', async () => {
            const wrapper = await mountCard({ user: userItem({ friendCount: null }), friendshipEnabled: false, state: userState({ friendship: null }) });

            const stat = wrapper.find('.entity-card-stat-followers');
            expect(stat.text()).toBe('3');
            expect(stat.attributes('aria-label')).toBe('3 Followers');

            await stat.trigger('click');
            expect(globalThis.humhubStubs.modal.global.load).toHaveBeenCalledWith('/index.php?r=user%2Fprofile%2Ffollower-list&cguid=guid-7');
            wrapper.unmount();
        });

        it('has no pill without either count', async () => {
            const wrapper = await mountCard({ user: userItem({ friendCount: null, followerCount: null }), state: null });

            expect(wrapper.find('.entity-card-pill').exists()).toBe(false);
            wrapper.unmount();
        });
    });

    it('shows a disabled placeholder while the state loads, nothing without a state', async () => {
        const loading = await mountCard({ state: undefined });
        const placeholder = loading.find('.entity-card-footer .entity-card-placeholder');
        expect(placeholder.attributes('disabled')).toBeDefined();
        expect(loading.find('.entity-card-footer').text()).toBe('');
        loading.unmount();

        const missing = await mountCard({ state: null });
        expect(missing.find('.entity-card-footer').exists()).toBe(false);
        missing.unmount();
    });

    it('feeds the friendship button from the state without a request of its own, never beside the follow button', async () => {
        const wrapper = await mountCard({ state: userState() });

        const actions = wrapper.findAll('.entity-card-footer .entity-card-action');
        expect(actions.map((action) => action.text())).toEqual(['Friends']);
        expect(actions[0].classes()).toEqual(expect.arrayContaining(['btn', 'btn-primary']));
        // The card's state request only
        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(1);
        wrapper.unmount();

        const followOnly = await mountCard({ friendshipEnabled: false, state: userState({ friendship: null }) });
        const follow = followOnly.find('.entity-card-footer .entity-card-action');
        expect(follow.text()).toBe('Follow');
        expect(follow.classes()).toEqual(expect.arrayContaining(['btn', 'btn-accent']));
        followOnly.unmount();
    });

    it('shows a sent request as a ghost Pending button with an hourglass', async () => {
        const wrapper = await mountCard({
            icons: { hourglass: '<i class="ti ti-hourglass"></i>' },
            state: userState({ friendship: { state: 'requestSent', isFollowing: true } }),
        });

        const pending = wrapper.find('.entity-card-footer .entity-card-action');
        expect(pending.text()).toBe('Pending');
        expect(pending.classes()).toEqual(expect.arrayContaining(['btn', 'btn-ghost']));
        expect(pending.find('.ti-hourglass').exists()).toBe(true);
        wrapper.unmount();
    });

    it('renders only the buttons of the features that are on', async () => {
        const followOnly = await mountCard({ friendshipEnabled: false, state: userState({ friendship: null }) });
        expect(followOnly.findAll('.entity-card-footer .entity-card-action').map((action) => action.text())).toEqual(['Follow']);
        followOnly.unmount();

        const friendOnly = await mountCard({ followEnabled: false, state: userState({ canFollow: false }) });
        expect(friendOnly.findAll('.entity-card-footer .entity-card-action').map((action) => action.text())).toEqual(['Friends']);
        friendOnly.unmount();
    });

    it('keeps an existing follow endable after following was disabled', async () => {
        globalThis.humhubStubs.client.ajax = vi.fn(() => Promise.resolve({ isFollowing: false, followerCount: 2, canFollow: false }));
        const wrapper = await mountCard({ followEnabled: false, friendshipEnabled: false, state: userState({ isFollowing: true, canFollow: false, friendship: null }) });

        const button = wrapper.find('.entity-card-footer .entity-card-action');
        expect(button.text()).toBe('Following');

        await button.trigger('click');
        await flushPromises();
        expect(globalThis.humhubStubs.client.ajax).toHaveBeenCalledTimes(1);
        expect(globalThis.humhubStubs.client.ajax.mock.calls[0][1]).toMatchObject({ type: 'DELETE' });
        expect(wrapper.emitted('follow-change')).toEqual([[{ userId: 7, isFollowing: false, followerCount: 2, canFollow: false }]]);
        // Ended, it cannot be started again.
        expect(wrapper.find('.entity-card-footer .entity-card-action').exists()).toBe(false);
    });

    it('has no buttons on one\'s own card', async () => {
        const wrapper = await mountCard({ state: userState({ isSelf: true, canFollow: false, friendship: null }) });

        expect(wrapper.find('.entity-card-footer').exists()).toBe(false);
        wrapper.unmount();
    });

    it('calls the host\'s filter-tag listener for a tag', async () => {
        // A host listening to `filter-tag` gets filter buttons (else the tags are links)
        const onFilterTag = vi.fn();
        const wrapper = await mountCard({ state: null, onFilterTag });

        const tag = wrapper.findAll('.entity-card-tag')[1];
        expect(tag.attributes('aria-label')).toBe('Filter by Agile');
        await tag.trigger('click');
        expect(onFilterTag).toHaveBeenCalledWith('Agile');
        wrapper.unmount();
    });

    it('emits the follow and the friendship button changes', async () => {
        const followCard = await mountCard({ friendshipEnabled: false, state: userState({ friendship: null }) });

        await followCard.find('.entity-card-footer button.entity-card-action').trigger('click');
        await flushPromises();
        expect(followCard.emitted('follow-change')).toEqual([[{ userId: 7, isFollowing: true, followerCount: 4, canFollow: true }]]);
        followCard.unmount();

        const wrapper = await mountCard({ state: userState() });
        globalThis.humhubStubs.client.ajax = vi.fn(() => Promise.resolve({ state: 'requestSent', isFollowing: true }));
        await wrapper.find('.entity-card-footer a.entity-card-action').trigger('click');
        await flushPromises();
        expect(wrapper.emitted('friendship-change')).toEqual([[{ userId: 7, state: 'requestSent', isFollowing: true }]]);
        wrapper.unmount();
    });

    it('renders the components registered for the user.card-subtitle and user.card-actions slots', async () => {
        vueModule.register('TestUserCardSubtitle', {
            props: { user: { type: Object, required: true } },
            render() {
                return Vue.h('p', { class: 'entity-card-subtitle test-subtitle' }, `Branch of ${this.user.displayName}`);
            },
        });
        vueModule.register('TestUserCardAction', {
            props: { user: { type: Object, required: true }, state: { type: Object, default: null } },
            render() {
                return Vue.h('button', { class: 'entity-card-action test-action' }, `Message ${this.user.id} ${this.state.isFollowing}`);
            },
        });
        vueModule.registerSlotComponent('user.card-subtitle', 'TestUserCardSubtitle');
        vueModule.registerSlotComponent('user.card-actions', 'TestUserCardAction');

        vueModule.register('ExtensionSlot', ExtensionSlot);
        vueModule.register('EntityCard', EntityCard);
        vueModule.register('FriendshipButton', FriendshipButton);
        vueModule.register('TestUserCardHost', {
            render() {
                return Vue.h(UserCard, { user: userItem() });
            },
        });
        await mountWithState(userStates, { render: () => null }, { state: userState(), config: { buttons, followEnabled: true }, configKey: 'user.card' });
        const el = document.createElement('test-user-card-host');
        document.body.appendChild(el);
        await vueModule.mountElement(el);
        await flushPromises();

        expect(el.querySelector('.entity-card-header .test-subtitle').textContent).toBe('Branch of Sara Schuster');
        expect(el.querySelector('.entity-card-footer .test-action').textContent).toBe('Message 7 false');
    });

    describe('online status', () => {
        const indicator = (wrapper) => wrapper.find('.entity-card-avatar .user-online-status');

        it('shows the state\'s online status on the avatar, as the Image widget does', async () => {
            const online = await mountCard({ state: userState({ isOnline: true }) });
            expect(online.find('a.entity-card-avatar').classes()).toEqual(expect.arrayContaining(['has-online-status', 'img-size-large']));
            expect(indicator(online).classes()).toEqual(expect.arrayContaining(['tt', 'user-is-online']));
            expect(indicator(online).attributes('aria-label')).toBe('Online');
            online.unmount();

            const offline = await mountCard({ state: userState({ isOnline: false }) });
            expect(indicator(offline).classes()).toContain('user-is-offline');
            expect(indicator(offline).attributes('aria-label')).toBe('Offline');
            offline.unmount();
        });

        it('shows none while the state loads, without a state or while the status is not shown', async () => {
            for (const state of [undefined, null, userState({ isOnline: null }), userState()]) {
                const wrapper = await mountCard({ state });
                expect(indicator(wrapper).exists()).toBe(false);
                expect(wrapper.find('a.entity-card-avatar').classes()).not.toContain('has-online-status');
                wrapper.unmount();
            }
        });
    });

    describe('card actions (user.card-actions)', () => {
        const TestMailAction = {
            name: 'TestMailAction',
            inheritAttrs: false,
            props: { user: { type: Object, required: true } },
            render() {
                return Vue.h('button', { type: 'button', class: 'entity-card-action test-mail' }, `Message ${this.user.id}`);
            },
        };
        const TestReplacementFollow = {
            name: 'TestReplacementFollow',
            inheritAttrs: false,
            props: { user: { type: Object, required: true }, state: { type: Object, required: true } },
            emits: ['follow-change'],
            render() {
                return Vue.h('button', {
                    type: 'button',
                    class: 'entity-card-action test-follow',
                    onClick: () => this.$emit('follow-change', { userId: this.user.id, isFollowing: !this.state.isFollowing }),
                }, 'Custom follow');
            },
        };
        vueModule.register('TestMailAction', TestMailAction);
        vueModule.register('TestReplacementFollow', TestReplacementFollow);

        const mountWithActions = (props = {}) => mountCard({ state: userState(), ...props }, { components: { TestMailAction, TestReplacementFollow } });
        const actionTexts = (wrapper) => wrapper.findAll('.entity-card-footer .entity-card-action').map((action) => action.text());

        // Removals are permanent, so every test starts from the production registrations.
        const restoreRegistrations = async () => {
            vueModule.resetSlotRegistry();
            vi.resetModules();
            await import('../../vue/index.js');
            await import('../../../../modules/friendship/vue/index.js');
        };
        beforeEach(restoreRegistrations);
        afterEach(restoreRegistrations);

        it('are the core\'s own entries friendship and follow, in that order', async () => {
            expect(vueModule.getSlotComponents('user.card-actions')).toEqual([
                { id: 'friendship', component: 'UserCardFriendshipAction', sortOrder: 100 },
                { id: 'follow', component: 'UserCardFollowAction', sortOrder: 200 },
            ]);

            const wrapper = await mountWithActions();
            expect(actionTexts(wrapper)).toEqual(['Friends']);
            wrapper.unmount();

            const followOnly = await mountWithActions({ friendshipEnabled: false, state: userState({ friendship: null }) });
            expect(actionTexts(followOnly)).toEqual(['Follow']);
            followOnly.unmount();
        });

        it('renders a module\'s action where its sortOrder puts it', async () => {
            const wrapper = await mountWithActions();

            vueModule.registerSlotComponent('user.card-actions', 'TestMailAction', { id: 'mail', sortOrder: 300 });
            await flushPromises();
            expect(actionTexts(wrapper)).toEqual(['Friends', 'Message 7']);
            // Unused context keys are no attributes of the action.
            expect(wrapper.find('.test-mail').attributes('buttons')).toBeUndefined();

            vueModule.registerSlotComponent('user.card-actions', 'TestMailAction', { id: 'mail', sortOrder: 50 });
            await flushPromises();
            expect(actionTexts(wrapper)).toEqual(['Message 7', 'Friends']);
            wrapper.unmount();
        });

        it('drops a removed core action from a mounted card', async () => {
            const wrapper = await mountWithActions();

            vueModule.removeSlotComponent('user.card-actions', 'follow');
            await flushPromises();
            expect(actionTexts(wrapper)).toEqual(['Friends']);

            vueModule.removeSlotComponent('user.card-actions', 'friendship');
            await flushPromises();
            expect(wrapper.find('.entity-card-footer .entity-card-action').exists()).toBe(false);
            wrapper.unmount();
        });

        it('renders the replacement registered under a core id in its place, with the card\'s callbacks', async () => {
            vueModule.registerSlotComponent('user.card-actions', 'TestReplacementFollow', { id: 'follow', sortOrder: 50 });
            const wrapper = await mountWithActions();

            expect(actionTexts(wrapper)).toEqual(['Custom follow', 'Friends']);
            await wrapper.find('.test-follow').trigger('click');
            expect(wrapper.emitted('follow-change')).toEqual([[{ userId: 7, isFollowing: true }]]);
            wrapper.unmount();
        });

        it('are left out on one\'s own card, whatever is registered', async () => {
            vueModule.registerSlotComponent('user.card-actions', 'TestMailAction', { id: 'mail', sortOrder: 300 });
            const wrapper = await mountWithActions({ state: userState({ isSelf: true, canFollow: false, friendship: null }) });

            expect(wrapper.find('.entity-card-footer').exists()).toBe(false);
            wrapper.unmount();
        });
    });

    describe('host actions (slot actions)', () => {
        const hostSlot = '<template #actions="{ user, state }"><button type="button" class="btn btn-light entity-card-action entity-card-action-icon host-menu">{{ user.displayName }} {{ state ? state.isSelf : \'none\' }}</button></template>';
        const mountWithHost = (props = {}) => mountCard({ icons: {}, ...props }, { slots: { actions: hostSlot } });

        it('come after the extension slot\'s actions, with the item and the state', async () => {
            const wrapper = await mountWithHost({ state: userState() });
            const actions = wrapper.findAll('.entity-card-footer > *');

            expect(actions.length).toBeGreaterThan(1);
            expect(actions.at(-1).classes()).toContain('host-menu');
            expect(wrapper.find('.host-menu').text()).toBe(`${userItem().displayName} false`);
            wrapper.unmount();
        });

        it('are the only footer of one\'s own card and of a card without a state', async () => {
            const own = await mountWithHost({ state: userState({ isSelf: true, canFollow: false, friendship: null }) });
            expect(own.findAll('.entity-card-footer > *').map((action) => action.classes().includes('host-menu'))).toEqual([true]);
            own.unmount();

            const missing = await mountWithHost({ state: null });
            expect(missing.find('.host-menu').text()).toBe(`${userItem().displayName} none`);
            missing.unmount();
        });
    });
});
