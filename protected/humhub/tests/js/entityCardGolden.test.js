import { beforeEach, describe, expect, it, vi } from 'vitest';
import { mount } from '@vue/test-utils';
import UserCard from '../../modules/user/vue/UserCard.vue';
import UserCardSkeleton from '../../modules/user/vue/UserCardSkeleton.vue';
import SpaceCard from '../../modules/space/vue/SpaceCard.vue';
import SpaceCardSkeleton from '../../modules/space/vue/SpaceCardSkeleton.vue';
import ModuleCard from '../../modules/marketplace/vue/components/ModuleCard.vue';
import EntityCardSkeleton from '../../vue/EntityCardSkeleton.vue';
import ExtensionSlot from '../../vue/ExtensionSlot.vue';
import HumHubForm from '../../vue/HumHubForm.vue';
import TextareaField from '../../vue/TextareaField.vue';
import UiModal from '../../vue/UiModal.vue';
import FriendshipButton from '../../modules/friendship/vue/FriendshipButton.vue';
import UserCardFollowAction from '../../modules/user/vue/components/UserCardFollowAction.vue';
import UserCardFriendshipAction from '../../modules/friendship/vue/components/UserCardFriendshipAction.vue';
import SpaceCardFollowAction from '../../modules/space/vue/components/SpaceCardFollowAction.vue';
import SpaceCardMembershipAction from '../../modules/space/vue/components/SpaceCardMembershipAction.vue';
import { marketplaceModule } from '../../modules/marketplace/tests/js/support/marketplaceFixtures.mjs';
import { normalizeMarkup } from './support/normalizeMarkup.mjs';
import { mountWithState } from './support/cardStates.mjs';
import * as userStates from '../../modules/user/vue/components/userStates.js';
import * as spaceStates from '../../modules/space/vue/components/spaceStates.js';

await import('../../resources/js/humhub/humhub.url.js');
await import('../../resources/js/humhub/humhub.vue.js');
await import('../../modules/user/vue/index.js');
await import('../../modules/space/vue/index.js');
await import('../../modules/friendship/vue/index.js');

/**
 * The markup of the People, Space and Module cards and their skeletons for a set of fixtures,
 * normalized (see `normalizeMarkup`) and kept as snapshots: rebuilding the cards on the shared
 * `EntityCard` must leave the directories' markup — and with it their look — unchanged.
 */

const userItem = (overrides = {}) => ({
    id: 7,
    guid: 'guid-7',
    displayName: 'Sara Schuster',
    url: '/u/sara',
    imageUrl: '/img/sara.jpg',
    contentContainerId: 12,
    bannerUrl: null,
    title: 'Sales Manager',
    details: ['GB Branch', ' ', '+44 020 555 5015'],
    detailsHtml: null,
    tags: ['Leadership', 'Agile', ' ', 'Sales', 'Coaching', 'Travel', 'Golf'],
    followerCount: 3,
    friendCount: 2,
    ...overrides,
});

const userState = (overrides = {}) => ({
    isSelf: false,
    isFollowing: false,
    canFollow: true,
    isOnline: true,
    friendship: { state: 'none', isFollowing: false },
    ...overrides,
});

const peopleButtons = {
    friendClass: 'btn btn-primary',
    friendStateClass: 'btn btn-light',
    friendPendingClass: 'btn btn-ghost',
    friendTogglerClass: 'btn btn-light',
    friendGroupClass: 'btn-group',
    followClass: 'btn btn-accent',
    followingClass: 'btn btn-light',
    placeholderClass: 'btn btn-light',
};

const icons = { check: '<i class="ti ti-check"></i>', plus: '<i class="ti ti-plus"></i>', clock: '<i class="ti ti-clock"></i>', hourglass: '<i class="ti ti-hourglass"></i>', times: '<i class="ti ti-x"></i>', user: '<i class="ti ti-user"></i>' };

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

const spaceButtons = {
    buttonClass: 'btn btn-primary',
    pendingClass: 'btn btn-light',
    memberClass: 'btn btn-light',
    togglerClass: 'btn btn-primary',
    groupClass: 'btn-group',
    followClass: 'btn btn-accent',
    followingClass: 'btn btn-light',
    placeholderClass: 'btn btn-light',
};

const components = { ExtensionSlot, HumHubForm, TextareaField, UiModal, FriendshipButton, UserCardFollowAction, UserCardFriendshipAction, SpaceCardFollowAction, SpaceCardMembershipAction };

const render = (component, props) => {
    const wrapper = mount(component, { props, global: { components } });
    const html = normalizeMarkup(wrapper.html());
    wrapper.unmount();
    return html;
};

const renderWithState = async (store, component, options) => {
    const wrapper = await mountWithState(store, component, { ...options, global: { components } });
    const html = normalizeMarkup(wrapper.html());
    wrapper.unmount();
    return html;
};

// As the directories render them: their tags filter (`onFilterTag`), the state from the store,
// the button classes and icons from the page's config.
const people = ({ state, friendshipEnabled = true, ...props }) => renderWithState(userStates, UserCard, {
    props: { user: userItem(), onFilterTag: () => {}, ...props },
    state,
    configKey: 'user.card',
    config: { buttons: peopleButtons, icons, followEnabled: true, friendshipEnabled },
});
const space = ({ state, ...props }) => renderWithState(spaceStates, SpaceCard, {
    props: { space: spaceItem(), onFilterTag: () => {}, ...props },
    state,
    configKey: 'space.card',
    config: { buttons: spaceButtons, icons },
});
const module = (overrides, props = {}) => render(ModuleCard, { module: marketplaceModule(overrides), professionalEditionUrl: '/pe', ...props });

describe('entity card golden markup', () => {
    beforeEach(() => {
        globalThis.humhub.modules.url.config.template = '/index.php?r=__route__';
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve({}));
        globalThis.humhubStubs.event._handlers.clear();
    });

    it('people cards', async () => {
        expect({
            friendship: await people({ state: userState() }),
            loading: await people({ state: undefined }),
            noState: await people({ state: null }),
            self: await people({ state: userState({ isSelf: true }) }),
            followOnly: await people({ user: userItem({ friendCount: null, bannerUrl: '/banner.jpg', detailsHtml: '<b>Hi</b>' }), friendshipEnabled: false, state: userState({ friendship: null, isOnline: false }) }),
            bare: await people({ user: userItem({ friendCount: null, followerCount: null, title: null, details: [], tags: [] }), state: null }),
        }).toMatchSnapshot();
    });

    it('space cards', async () => {
        expect({
            loaded: await space({ state: spaceState() }),
            loading: await space({ state: undefined }),
            noState: await space({ state: null }),
            member: await space({ state: spaceState({ isMember: true, membership: { state: 'member', canLeave: true } }) }),
            archived: await space({ space: spaceItem({ archived: true, bannerUrl: '/b.jpg', tags: [], description: '' }), state: spaceState({ canViewFollowers: false, canViewMembers: false }) }),
            hiddenCounts: await space({ space: spaceItem({ followerCount: null, memberCount: null }), state: spaceState({ followerCount: null, memberCount: null }) }),
        }).toMatchSnapshot();
    });

    it('module cards', () => {
        expect({
            install: module({}),
            featuredPartner: module({ featured: true, badge: 'partner', isThirdParty: true }),
            deprecated: module({ badge: 'deprecated', marketplaceUrl: null }),
            installed: module({ installedVersion: '2.0.0' }),
            update: module({ installedVersion: '1.0.0', updateAvailable: true, featured: true }),
            running: module({ installedVersion: '1.0.0', updateAvailable: true }, { updateState: 'running' }),
            failed: module({ installedVersion: '1.0.0', updateAvailable: true }, { updateState: 'failed' }),
            buy: module({ availability: 'buy', price: 99, badge: 'professional' }, { locked: true }),
            pro: module({ availability: 'professionalEdition' }),
            incompatible: module({ availability: 'notCompatible', latestCompatibleVersion: null }, { error: 'Boom' }),
            search: module({}, { query: 'calendar' }),
        }).toMatchSnapshot();
    });

    it('skeletons', () => {
        expect({
            card: render(EntityCardSkeleton, { cover: 'plain' }),
            people: render(UserCardSkeleton, {}),
            space: render(SpaceCardSkeleton, {}),
        }).toMatchSnapshot();
    });
});
