import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import FriendshipButton from '../../vue/FriendshipButton.vue';

await import('../../../../resources/js/humhub/humhub.url.js');

// PUT (set) and DELETE (remove) both go through the vue bridge's put()/del() → client.ajax();
// `put`/`del` answer each verb separately.
let put;
let del;
const dispatchAjax = (url, cfg) => (cfg.method === 'PUT' ? put : del)(url, cfg);

// FriendshipSerializer::state()
const state = (overrides = {}) => ({ state: 'none', isFollowing: false, ...overrides });

const mountButton = (props = {}) => mount(FriendshipButton, {
    props: { userId: 7, userName: 'Sara Schuster', ...props },
});

const FRIENDSHIP_CHANGED = 'user:friendship-changed';

// Everything dispatched on the bridge's bus for `type`, as the payloads.
const listen = (type) => {
    const payloads = [];
    globalThis.humhubStubs.event.on(type, (event, payload) => payloads.push(payload));

    return payloads;
};

describe('FriendshipButton', () => {
    beforeEach(() => {
        document.body.replaceChildren();
        globalThis.humhub.modules.url.config.template = '/__route__';
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(state()));
        put = vi.fn(() => Promise.resolve(state({ state: 'requestSent', isFollowing: true })));
        del = vi.fn(() => Promise.resolve(state()));
        globalThis.humhubStubs.client.ajax = vi.fn(dispatchAjax);
        globalThis.humhubStubs.modal.confirm = vi.fn(() => Promise.resolve(true));
        globalThis.humhubStubs.logCalls.error.length = 0;
        globalThis.humhubStubs.event._handlers.clear();
    });

    it('renders the add button from the inlined state without fetching', () => {
        const wrapper = mountButton({ initial: state(), plusIcon: 'plus' });

        const button = wrapper.find('a');
        expect(button.text()).toBe('Friends');
        expect(button.find('i.ti-plus').exists()).toBe(true);
        expect(button.classes()).toContain('btn-accent');
        expect(globalThis.humhubStubs.client.get).not.toHaveBeenCalled();
    });

    it('fetches the state when none was inlined', async () => {
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(state({ state: 'friends' })));
        const wrapper = mountButton();

        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledWith('/api/v2/user/7/friendship');
        await flushPromises();

        expect(wrapper.text()).toBe('Friends');
    });

    it('sends a request after confirming, naming the other user', async () => {
        const wrapper = mountButton({ initial: state() });

        await wrapper.find('a').trigger('click');
        await flushPromises();

        const options = globalThis.humhubStubs.modal.confirm.mock.calls[0][0];
        expect(options.body).toContain('send a friendship request');
        expect(options.body).toContain('<strong>Sara Schuster</strong>');
        expect(put).toHaveBeenCalledWith('/api/v2/user/7/friendship', expect.objectContaining({ method: 'PUT' }));
        expect(wrapper.text()).toBe('Pending');
    });

    it('sends nothing when the confirmation is cancelled', async () => {
        globalThis.humhubStubs.modal.confirm = vi.fn(() => Promise.resolve(false));
        const wrapper = mountButton({ initial: state() });

        await wrapper.find('a').trigger('click');
        await flushPromises();

        expect(put).not.toHaveBeenCalled();
        expect(wrapper.text()).toBe('Friends');
    });

    it('does not send a second request while one is in flight', async () => {
        let resolvePut;
        put = vi.fn(() => new Promise((resolve) => {
            resolvePut = resolve;
        }));
        const wrapper = mountButton({ initial: state() });

        await wrapper.find('a').trigger('click');
        await flushPromises();
        await wrapper.find('a').trigger('click');
        await flushPromises();

        expect(put).toHaveBeenCalledTimes(1);
        resolvePut(state({ state: 'requestSent' }));
        await flushPromises();
    });

    it('withdraws a sent request through DELETE', async () => {
        const wrapper = mountButton({ initial: state({ state: 'requestSent' }) });

        expect(wrapper.text()).toBe('Pending');
        await wrapper.find('a').trigger('click');
        await flushPromises();

        expect(globalThis.humhubStubs.modal.confirm.mock.calls[0][0].body)
            .toContain('withdraw your friendship request');
        const [url, cfg] = del.mock.calls[0];
        expect(url).toBe('/api/v2/user/7/friendship');
        expect(cfg.method).toBe('DELETE');
        expect(wrapper.text()).toBe('Friends');
    });

    it('shows the clock on a sent request when no hourglass is given', () => {
        const wrapper = mountButton({ initial: state({ state: 'requestSent' }), hourglassIcon: '', clockIcon: 'clock' });

        expect(wrapper.find('a i.ti-clock').exists()).toBe(true);
    });

    it('shows the hourglass on a sent request when one is given', () => {
        const wrapper = mountButton({ initial: state({ state: 'requestSent' }), hourglassIcon: 'hourglass' });

        expect(wrapper.find('a i.ti-hourglass').exists()).toBe(true);
        expect(wrapper.find('a i.ti-clock').exists()).toBe(false);
    });

    describe('received request', () => {
        const received = () => state({ state: 'requestReceived' });

        it('renders the accept button with a deny entry', () => {
            const wrapper = mountButton({ initial: received() });

            expect(wrapper.find('.btn-group').exists()).toBe(true);
            expect(wrapper.find('.dropdown-toggle').exists()).toBe(true);
            expect(wrapper.find('.btn-group > a').text()).toBe('Accept Friend Request');
            expect(wrapper.find('.dropdown-menu a').text()).toBe('Deny friend request');
            expect(wrapper.find('.dropdown-menu .dropdown-item > i.ti-x:first-child').exists()).toBe(true);
        });

        it('accepts through the same PUT that sends a request', async () => {
            put = vi.fn(() => Promise.resolve(state({ state: 'friends', isFollowing: true })));
            const wrapper = mountButton({ initial: received() });

            await wrapper.find('.btn-group > a').trigger('click');
            await flushPromises();

            expect(globalThis.humhubStubs.modal.confirm.mock.calls[0][0].body)
                .toContain('accept the friendship request');
            expect(put).toHaveBeenCalledWith('/api/v2/user/7/friendship', expect.objectContaining({ method: 'PUT' }));
            expect(wrapper.text()).toBe('Friends');
        });

        it('denies through DELETE', async () => {
            const wrapper = mountButton({ initial: received() });

            await wrapper.find('.dropdown-menu a').trigger('click');
            await flushPromises();

            expect(del).toHaveBeenCalled();
            expect(wrapper.text()).toBe('Friends');
        });
    });

    it('ends a friendship after confirming', async () => {
        const wrapper = mountButton({
            initial: state({ state: 'friends', isFollowing: true }),
            checkIcon: 'check',
        });

        expect(wrapper.find('i.ti-check').exists()).toBe(true);
        await wrapper.find('a').trigger('click');
        await flushPromises();

        expect(globalThis.humhubStubs.modal.confirm.mock.calls[0][0].body)
            .toContain('end your friendship');
        expect(del).toHaveBeenCalled();
    });

    it('escapes the display name it puts into the dialog', async () => {
        const wrapper = mountButton({
            initial: state(),
            userName: '<img src=x onerror=alert(1)>',
        });

        await wrapper.find('a').trigger('click');
        await flushPromises();

        const options = globalThis.humhubStubs.modal.confirm.mock.calls[0][0];
        expect(options.body).toContain('&lt;img src=x onerror=alert(1)&gt;');
        expect(options.body).not.toContain('<img');
    });

    describe('domain events', () => {
        it('dispatches and emits the new state after a transition', async () => {
            const changes = listen(FRIENDSHIP_CHANGED);
            const wrapper = mountButton({ initial: state() });

            await wrapper.find('a').trigger('click');
            await flushPromises();

            const payload = { userId: 7, state: 'requestSent', isFollowing: true };
            expect(changes).toEqual([payload]);
            expect(wrapper.emitted('change')).toEqual([[payload]]);
        });

        it('dispatches nothing for the initial or a fetched state, nor for a failure', async () => {
            const changes = listen(FRIENDSHIP_CHANGED);
            mountButton({ initial: state() });
            mountButton();
            await flushPromises();

            put = vi.fn(() => Promise.reject({ status: 403 }));
            const failing = mountButton({ initial: state() });
            await failing.find('a').trigger('click');
            await flushPromises();

            expect(changes).toEqual([]);
            expect(failing.emitted('change')).toBeUndefined();
        });
    });

    it('logs a failed transition and keeps the current state', async () => {
        put = vi.fn(() => Promise.reject({ status: 403 }));
        const wrapper = mountButton({ initial: state() });

        await wrapper.find('a').trigger('click');
        await flushPromises();

        expect(globalThis.humhubStubs.logCalls.error.length).toBe(1);
        expect(wrapper.text()).toBe('Friends');
    });
});
