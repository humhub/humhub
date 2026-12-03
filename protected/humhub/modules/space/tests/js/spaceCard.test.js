import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises } from '@vue/test-utils';
import { mountWithState } from '../../../../tests/js/support/cardStates.mjs';
import SpaceCard from '../../vue/SpaceCard.vue';
import HumHubForm from '../../../../vue/HumHubForm.vue';
import TextareaField from '../../../../vue/TextareaField.vue';
import ExtensionSlot from '../../../../vue/ExtensionSlot.vue';
import EntityCard from '../../../../vue/EntityCard.vue';
import SpaceCardFollowAction from '../../vue/components/SpaceCardFollowAction.vue';
import SpaceCardMembershipAction from '../../vue/components/SpaceCardMembershipAction.vue';
import UiModal from '../../../../vue/UiModal.vue';
import * as spaceStates from '../../vue/components/spaceStates.js';

await import('../../../../resources/js/humhub/humhub.url.js');
await import('../../../../resources/js/humhub/humhub.vue.js');
// The entries of the `space.card-actions` slot, registered as in production.
await import('../../vue/index.js');

const vueModule = globalThis.humhub.modules.vue;

// An item of `GET /api/v2/space` (SpaceSerializer::list()).
const spaceItem = (overrides = {}) => ({
    id: 5,
    guid: 'guid-5',
    name: 'Product Team',
    url: '/s/product-team',
    color: '#6fdbe8',
    imageUrl: null,
    contentContainerId: 12,
    description: 'Where the product is made.',
    tags: ['Product', 'Team'],
    visibility: 'registered',
    archived: false,
    bannerUrl: null,
    memberCount: 7,
    followerCount: 3,
    ...overrides,
});

// A `space/states` entry.
const spaceState = (overrides = {}) => ({
    isMember: false,
    isFollowing: false,
    newItems: 0,
    membership: { state: 'none', canJoin: true, needsApproval: false, canLeave: false, isOwner: false },
    canViewMembers: true,
    canViewFollowers: true,
    canFollow: true,
    memberCount: 7,
    followerCount: 3,
    ...overrides,
});

// `space\Module::$cardButtonClasses`, in the `space.card` config
const buttons = {
    buttonClass: 'btn btn-primary',
    pendingClass: 'btn btn-secondary',
    memberClass: 'btn btn-secondary',
    togglerClass: 'btn btn-primary',
    groupClass: 'btn-group',
    followClass: 'btn btn-accent',
    followingClass: 'btn btn-secondary',
    placeholderClass: 'btn btn-secondary',
};

const components = { ExtensionSlot, UiModal, HumHubForm, TextareaField, SpaceCardFollowAction, SpaceCardMembershipAction };

/**
 * Mounts a card whose store answers `state` (`null`: none, `undefined`: still loading);
 * `icons` goes into the `space.card` config.
 */
const mountCard = ({ state, icons = { check: '<i class="ti ti-check"></i>' }, ...props } = {}, options = {}) => mountWithState(spaceStates, SpaceCard, {
    props: { space: spaceItem(), ...props },
    state,
    config: { buttons, icons },
    configKey: 'space.card',
    global: { components: { ...components, ...(options.components || {}) } },
    slots: options.slots,
    attachTo: document.body,
});

const stat = (wrapper, kind) => wrapper.find(`.entity-card-stat-${kind}`);

describe('SpaceCard', () => {
    beforeEach(() => {
        document.body.replaceChildren();
        globalThis.humhub.modules.url.config.template = '/index.php?r=__route__';
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve({}));
        globalThis.humhubStubs.client.ajax = vi.fn(() => Promise.resolve({ isFollowing: true, followerCount: 4, canFollow: true }));
        globalThis.humhubStubs.modal.global.load = vi.fn(() => Promise.resolve());
        globalThis.humhubStubs.event._handlers.clear();
    });

    it('renders cover, avatar, name, description and tags', async () => {
        const wrapper = await mountCard({ state: spaceState() });

        const title = wrapper.find('a.entity-card-title');
        expect(title.text()).toBe('Product Team');
        expect(title.attributes('href')).toBe('/s/product-team');
        expect(wrapper.find('.entity-card-avatar').attributes('href')).toBe('/s/product-team');
        expect(wrapper.find('.entity-card-avatar').attributes('aria-hidden')).toBe('true');
        expect(wrapper.find('.space-acronym').text()).toBe('PT');
        // Without a banner the cover is plain grey (from the stylesheet), not the space's colour.
        expect(wrapper.find('.entity-card-cover').attributes('style')).toBeUndefined();
        expect(wrapper.find('.entity-card-text').text()).toBe('Where the product is made.');
        expect(wrapper.findAll('.entity-card-tag').map((tag) => tag.text())).toEqual(['Product', 'Team']);
        expect(wrapper.find('.space-card-archived').exists()).toBe(false);
        wrapper.unmount();
    });

    it('uses the banner as cover and notes an archived space', async () => {
        const wrapper = await mountCard({ space: spaceItem({ bannerUrl: '/banner.jpg', archived: true, description: null }), state: null });

        const cover = wrapper.find('.entity-card-cover');
        expect(cover.attributes('style')).toContain('background-image: url("/banner.jpg")');
        expect(wrapper.find('.space-card-archived').text()).toBe('Archived');
        expect(wrapper.find('.entity-card-text').exists()).toBe(false);
        wrapper.unmount();
    });

    it('shows a disabled placeholder while the state loads, nothing without a state', async () => {
        const loading = await mountCard({ state: undefined });
        const placeholder = loading.find('.entity-card-footer .entity-card-placeholder');
        expect(placeholder.exists()).toBe(true);
        expect(placeholder.attributes('disabled')).toBeDefined();
        expect(placeholder.attributes('aria-hidden')).toBe('true');
        expect(loading.find('.entity-card-footer').text()).toBe('');
        loading.unmount();

        const missing = await mountCard({ state: null });
        expect(missing.find('.entity-card-footer').exists()).toBe(false);
        missing.unmount();
    });

    it('feeds the membership and follow button from the state without a request of their own', async () => {
        const wrapper = await mountCard({ state: spaceState() });

        const footer = wrapper.find('.entity-card-footer');
        const join = footer.find('a.entity-card-action');
        expect(join.text()).toBe('Join');
        expect(join.classes()).toEqual(expect.arrayContaining(['btn', 'btn-primary']));
        const follow = footer.find('button.entity-card-action');
        expect(follow.text()).toBe('Follow');
        expect(follow.classes()).toEqual(expect.arrayContaining(['btn', 'btn-accent']));
        // The card's state request only
        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledTimes(1);
        wrapper.unmount();
    });

    it('shows the member state and hides the follow button for a member', async () => {
        const wrapper = await mountCard({
            state: spaceState({ isMember: true, canFollow: false, membership: { state: 'member', canLeave: true } }),
        });

        const actions = wrapper.findAll('.entity-card-footer .entity-card-action');
        expect(actions).toHaveLength(1);
        expect(actions[0].text()).toBe('Member');
        expect(actions[0].classes()).toContain('btn-secondary');
        wrapper.unmount();
    });

    describe('stat pill', () => {
        it('shows followers and members, both opening their lists', async () => {
            const wrapper = await mountCard({ state: spaceState() });

            const followers = stat(wrapper, 'followers');
            const members = stat(wrapper, 'members');
            expect(followers.element.tagName).toBe('BUTTON');
            expect(followers.text()).toBe('3');
            expect(followers.find('.visually-hidden').exists()).toBe(false);
            expect(followers.attributes('aria-label')).toBe('3 Followers');
            expect(members.element.tagName).toBe('BUTTON');
            expect(members.text()).toBe('7');
            expect(members.attributes('aria-label')).toBe('7 Members');

            await followers.trigger('click');
            await members.trigger('click');
            expect(globalThis.humhubStubs.modal.global.load.mock.calls.map(([url]) => url)).toEqual([
                '/index.php?r=space%2Fspace%2Ffollower-list&cguid=guid-5',
                '/index.php?r=space%2Fmembership%2Fmembers-list&cguid=guid-5',
            ]);
            wrapper.unmount();
        });

        it('shows the counts, but opens nothing, while the state loads', async () => {
            const wrapper = await mountCard({ state: undefined });

            expect(stat(wrapper, 'followers').element.tagName).toBe('SPAN');
            expect(stat(wrapper, 'followers').find('.visually-hidden').text()).toBe('3 Followers');
            expect(stat(wrapper, 'members').element.tagName).toBe('SPAN');
            wrapper.unmount();
        });

        it('offers the member list only with canViewMembers', async () => {
            const wrapper = await mountCard({ state: spaceState({ canViewMembers: false }) });

            expect(stat(wrapper, 'members').element.tagName).toBe('SPAN');
            expect(stat(wrapper, 'followers').element.tagName).toBe('BUTTON');
            wrapper.unmount();
        });

        it('leaves out a count the space does not show', async () => {
            const noFollowers = await mountCard({
                space: spaceItem({ followerCount: null }),
                state: spaceState({ followerCount: null, canViewFollowers: false }),
            });
            expect(stat(noFollowers, 'followers').exists()).toBe(false);
            expect(stat(noFollowers, 'members').exists()).toBe(true);
            noFollowers.unmount();

            const neither = await mountCard({
                space: spaceItem({ followerCount: null, memberCount: null }),
                state: spaceState({ followerCount: null, memberCount: null, canViewFollowers: false }),
            });
            expect(neither.find('.entity-card-pill').exists()).toBe(false);
            neither.unmount();
        });

        it('takes the counts of a loaded state over the item', async () => {
            const wrapper = await mountCard({ state: spaceState({ followerCount: 9, memberCount: 8 }) });

            expect(stat(wrapper, 'followers').text()).toBe('9');
            expect(stat(wrapper, 'members').text()).toBe('8');
            wrapper.unmount();
        });
    });

    it('calls the host\'s filter-tag listener for a tag', async () => {
        // A host listening to `filter-tag` gets filter buttons (else the tags are links)
        const onFilterTag = vi.fn();
        const wrapper = await mountCard({ state: null, onFilterTag });

        const tag = wrapper.findAll('.entity-card-tag')[1];
        expect(tag.attributes('aria-label')).toBe('Filter by Team');
        await tag.trigger('click');
        expect(onFilterTag).toHaveBeenCalledWith('Team');
        wrapper.unmount();
    });

    it('emits the follow button change', async () => {
        const wrapper = await mountCard({ state: spaceState() });

        await wrapper.find('.entity-card-footer button.entity-card-action').trigger('click');
        await flushPromises();

        expect(wrapper.emitted('follow-change')).toEqual([[{ spaceId: 5, isFollowing: true, followerCount: 4, canFollow: true }]]);
        wrapper.unmount();
    });

    it('renders the components registered for the space.card-subtitle slot with the space', async () => {
        vueModule.register('TestSpaceCardSubtitle', {
            props: { space: { type: Object, required: true } },
            render() {
                return Vue.h('p', { class: 'entity-card-subtitle' }, `Category of ${this.space.name}`);
            },
        });
        vueModule.registerSlotComponent('space.card-subtitle', 'TestSpaceCardSubtitle');

        // Registered components resolve through the island app's registry, as in production
        // (where the core set, `ExtensionSlot` included, is registered by CoreVueAsset).
        vueModule.register('ExtensionSlot', ExtensionSlot);
        vueModule.register('EntityCard', EntityCard);
        vueModule.register('TestSpaceCardSubtitleHost', {
            render() {
                return Vue.h(SpaceCard, { space: spaceItem() });
            },
        });
        await mountWithState(spaceStates, { render: () => null }, { state: null, config: { buttons }, configKey: 'space.card' });
        const el = document.createElement('test-space-card-subtitle-host');
        document.body.appendChild(el);
        await vueModule.mountElement(el);
        await flushPromises();

        expect(el.querySelector('.entity-card-header .entity-card-subtitle').textContent).toBe('Category of Product Team');
    });

    describe('card actions (space.card-actions)', () => {
        const TestSpaceShareAction = {
            name: 'TestSpaceShareAction',
            inheritAttrs: false,
            props: { space: { type: Object, required: true }, followerCount: { type: Number, default: null } },
            render() {
                return Vue.h('button', { type: 'button', class: 'entity-card-action test-share' }, `Share ${this.space.id} ${this.followerCount}`);
            },
        };
        vueModule.register('TestSpaceShareAction', TestSpaceShareAction);

        const mountWithActions = (props = {}) => mountCard({ state: spaceState(), ...props }, { components: { TestSpaceShareAction } });
        const actionTexts = (wrapper) => wrapper.findAll('.entity-card-footer .entity-card-action').map((action) => action.text());

        // Removals are permanent, so every test starts from the production registrations.
        const restoreRegistrations = async () => {
            vueModule.resetSlotRegistry();
            vi.resetModules();
            await import('../../vue/index.js');
        };
        beforeEach(restoreRegistrations);
        afterEach(restoreRegistrations);

        it('are the core\'s own entries membership and follow, in that order', async () => {
            expect(vueModule.getSlotComponents('space.card-actions')).toEqual([
                { id: 'membership', component: 'SpaceCardMembershipAction', sortOrder: 100 },
                { id: 'follow', component: 'SpaceCardFollowAction', sortOrder: 200 },
            ]);

            const wrapper = await mountWithActions();
            expect(actionTexts(wrapper)).toEqual(['Join', 'Follow']);
            wrapper.unmount();
        });

        it('renders a module\'s action with the card\'s follower count', async () => {
            const wrapper = await mountWithActions({ state: spaceState({ followerCount: 9 }) });

            vueModule.registerSlotComponent('space.card-actions', 'TestSpaceShareAction', { id: 'share', sortOrder: 300 });
            await flushPromises();
            expect(actionTexts(wrapper)).toEqual(['Join', 'Follow', 'Share 5 9']);
            wrapper.unmount();
        });

        it('drops a removed core action and renders a replacement in its place', async () => {
            const wrapper = await mountWithActions();

            vueModule.removeSlotComponent('space.card-actions', 'follow');
            await flushPromises();
            expect(actionTexts(wrapper)).toEqual(['Join']);

            vueModule.registerSlotComponent('space.card-actions', 'TestSpaceShareAction', { id: 'membership' });
            await flushPromises();
            expect(actionTexts(wrapper)).toEqual(['Share 5 3']);
            wrapper.unmount();
        });
    });

    describe('host actions (slot actions)', () => {
        const hostSlot = '<template #actions="{ space, state }"><button type="button" class="btn btn-light entity-card-action entity-card-action-icon host-menu">{{ space.name }} {{ state ? state.membership.state : \'none\' }}</button></template>';
        const mountWithHost = (props = {}) => mountCard({ icons: {}, ...props }, { slots: { actions: hostSlot } });

        it('come after the extension slot\'s actions, with the item and the state', async () => {
            const wrapper = await mountWithHost({ state: spaceState() });
            const actions = wrapper.findAll('.entity-card-footer > *');

            expect(actions.at(-1).classes()).toContain('host-menu');
            expect(actions.length).toBeGreaterThan(1);
            expect(wrapper.find('.host-menu').text()).toBe('Product Team none');
            wrapper.unmount();
        });

        it('give a card without a state a footer, and wait for a loading state', async () => {
            const missing = await mountWithHost({ state: null });
            expect(missing.findAll('.entity-card-footer > *').map((action) => action.classes().includes('host-menu'))).toEqual([true]);
            missing.unmount();

            const loading = await mountWithHost({ state: undefined });
            expect(loading.find('.entity-card-footer .entity-card-placeholder').exists()).toBe(true);
            expect(loading.find('.host-menu').exists()).toBe(false);
            loading.unmount();
        });
    });
});
