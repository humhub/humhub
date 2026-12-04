import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import MembershipButton from '../../vue/MembershipButton.vue';
import HumHubForm from '../../../../vue/HumHubForm.vue';
import TextareaField from '../../../../vue/TextareaField.vue';
import UiModal from '../../../../vue/UiModal.vue';

await import('../../../../resources/js/humhub/humhub.url.js');
await import('../../../../resources/js/humhub/humhub.vue.js');

// PUT (set) and DELETE (remove) both go through the vue bridge's put()/del() → client.ajax();
// `put`/`del` answer each verb separately.
let put;
let del;
const dispatchAjax = (url, cfg) => (cfg.method === 'PUT' ? put : del)(url, cfg);

// `<ui-modal>`/`<humhub-form>`/`<textarea-field>` are resolved through the global Vue
// component registry in production (SpaceVueAsset depends on the core bundle, which always
// carries CoreVueAsset); `global.components` stands in for that registry here, the same way
// likeButton.test.js does for its own cross-module tags.
const mountOptions = () => ({ global: { components: { UiModal, HumHubForm, TextareaField } } });

// MembershipSerializer::state()
const state = (overrides = {}) => ({
    state: 'none',
    canJoin: true,
    needsApproval: false,
    canLeave: false,
    isOwner: false,
    isFollowing: false,
    ...overrides,
});

const mountButton = (props = {}) => mount(MembershipButton, {
    ...mountOptions(),
    props: { spaceId: 5, spaceName: 'Product Team', spaceUrl: '/s/product-team', ...props },
});

// UiModal teleports into document.body, so the request dialog is never inside the wrapper.
const dialog = () => document.body.querySelector('.modal[role="dialog"]');
const clickSend = () => {
    const buttons = dialog().querySelectorAll('.modal-footer button');
    buttons[buttons.length - 1].dispatchEvent(new MouseEvent('click', { bubbles: true }));
};

// Every `space:membership-changed` dispatched on the bridge's bus, as the payloads.
const MEMBERSHIP_CHANGED = 'space:membership-changed';
const listenMembership = () => {
    const payloads = [];
    globalThis.humhubStubs.event.on(MEMBERSHIP_CHANGED, (event, payload) => payloads.push(payload));

    return payloads;
};

describe('MembershipButton', () => {
    beforeEach(() => {
        document.body.replaceChildren();
        globalThis.humhub.modules.url.config.template = '/__route__';
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(state()));
        put = vi.fn(() => Promise.resolve(state({ state: 'member', canJoin: false, canLeave: true })));
        del = vi.fn(() => Promise.resolve(state()));
        globalThis.humhubStubs.client.ajax = vi.fn(dispatchAjax);
        globalThis.humhubStubs.modal.confirm = vi.fn(() => Promise.resolve(true));
        globalThis.humhubStubs.logCalls.error.length = 0;
        globalThis.humhubStubs.event._handlers.clear();
    });

    it('renders the join button from the inlined state without fetching', () => {
        const wrapper = mountButton({ initial: state() });

        const button = wrapper.find('a');
        expect(button.text()).toBe('Join');
        expect(button.classes()).toContain('btn-accent');
        expect(globalThis.humhubStubs.client.get).not.toHaveBeenCalled();
    });

    it('renders nothing when the space cannot be joined', () => {
        const wrapper = mountButton({ initial: state({ canJoin: false }) });

        expect(wrapper.find('a').exists()).toBe(false);
    });

    it('fetches the state when none was inlined', async () => {
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(state({ state: 'applicant' })));
        const wrapper = mountButton();

        expect(globalThis.humhubStubs.client.get).toHaveBeenCalledWith('/api/v2/space/5/membership');
        await flushPromises();

        expect(wrapper.text()).toContain('Pending');
    });

    it('joins a free space and renders the state the endpoint answered', async () => {
        const wrapper = mountButton({ initial: state(), showMemberState: true });

        await wrapper.find('a').trigger('click');
        await flushPromises();

        expect(put).toHaveBeenCalledWith('/api/v2/space/5/membership', expect.objectContaining({ method: 'PUT' }));
        expect(wrapper.text()).toContain('Member');
    });

    it('does not send a second request while one is in flight', async () => {
        let resolvePut;
        put = vi.fn(() => new Promise((resolve) => {
            resolvePut = resolve;
        }));
        const wrapper = mountButton({ initial: state() });

        await wrapper.find('a').trigger('click');
        await wrapper.find('a').trigger('click');
        expect(put).toHaveBeenCalledTimes(1);

        resolvePut(state({ state: 'member', canJoin: false }));
        await flushPromises();
    });

    it('reloads the page after joining only where the caller asked for it', async () => {
        const reloadPage = vi.fn();
        const wrapper = mountButton({ initial: state(), reloadOnJoin: true });
        wrapper.vm.reloadPage = reloadPage;

        await wrapper.find('a').trigger('click');
        await flushPromises();

        expect(reloadPage).toHaveBeenCalled();
    });

    describe('invite', () => {
        it('accepts an invite with the same PUT that joins', async () => {
            const wrapper = mountButton({ initial: state({ state: 'invited', canJoin: false }) });

            expect(wrapper.find('.btn-group').exists()).toBe(true);
            expect(wrapper.find('.dropdown-toggle').exists()).toBe(true);

            await wrapper.find('.btn-group > a').trigger('click');
            await flushPromises();

            expect(put).toHaveBeenCalledWith('/api/v2/space/5/membership', expect.objectContaining({ method: 'PUT' }));
        });

        it('declines an invite through DELETE, without a confirmation', async () => {
            const wrapper = mountButton({ initial: state({ state: 'invited', canJoin: false }) });

            await wrapper.find('.dropdown-menu a').trigger('click');
            await flushPromises();

            const [url, cfg] = del.mock.calls[0];
            expect(url).toBe('/api/v2/space/5/membership');
            expect(cfg.method).toBe('DELETE');
            expect(globalThis.humhubStubs.modal.confirm).not.toHaveBeenCalled();
            expect(wrapper.text()).toContain('Join');
        });
    });

    describe('confirmations', () => {
        it('withdraws a pending application after confirming', async () => {
            const wrapper = mountButton({ initial: state({ state: 'applicant', canJoin: false, canLeave: true }) });

            await wrapper.find('a').trigger('click');
            await flushPromises();

            const options = globalThis.humhubStubs.modal.confirm.mock.calls[0][0];
            expect(options.body).toContain('withdraw your request');
            // The space name is interpolated as (escaped) markup, like the legacy dialog.
            expect(options.body).toContain('<strong>Product Team</strong>');
            expect(del).toHaveBeenCalled();
        });

        it('leaves a space after confirming, and sends nothing when the dialog is cancelled', async () => {
            globalThis.humhubStubs.modal.confirm = vi.fn(() => Promise.resolve(false));
            const wrapper = mountButton({
                initial: state({ state: 'member', canJoin: false, canLeave: true }),
                showMemberState: true,
            });

            await wrapper.find('a').trigger('click');
            await flushPromises();

            const options = globalThis.humhubStubs.modal.confirm.mock.calls[0][0];
            expect(options.header).toContain('Leave');
            expect(options.confirmText).toBe('Leave');
            expect(del).not.toHaveBeenCalled();
            expect(wrapper.text()).toContain('Member');
        });

        it('escapes the space name it puts into the dialog', async () => {
            const wrapper = mountButton({
                initial: state({ state: 'applicant', canJoin: false }),
                spaceName: '<img src=x onerror=alert(1)>',
            });

            await wrapper.find('a').trigger('click');
            await flushPromises();

            const options = globalThis.humhubStubs.modal.confirm.mock.calls[0][0];
            expect(options.body).toContain('&lt;img src=x onerror=alert(1)&gt;');
            expect(options.body).not.toContain('<img');
        });
    });

    describe('member state', () => {
        it('is hidden unless the caller shows it', () => {
            const wrapper = mountButton({ initial: state({ state: 'member', canJoin: false, canLeave: true }) });

            expect(wrapper.find('a').exists()).toBe(false);
        });

        it('links to the space and reads "Owner" for an owner who cannot leave', () => {
            const wrapper = mountButton({
                initial: state({ state: 'member', canJoin: false, canLeave: false, isOwner: true }),
                showMemberState: true,
                userIconHtml: '<i class="ti ti-user"></i>',
            });

            const link = wrapper.find('a');
            expect(link.attributes('href')).toBe('/s/product-team');
            expect(link.text()).toBe('Owner');
            expect(link.find('.dropdown-item-icon:first-child > i.ti-user').exists()).toBe(true);
        });
    });

    describe('request membership', () => {
        const requestState = () => state({ needsApproval: true });

        it('opens the modal instead of joining, and applies with the message', async () => {
            put = vi.fn(() => Promise.resolve(state({
                state: 'applicant',
                canJoin: false,
                needsApproval: true,
            })));
            const wrapper = mountButton({ initial: requestState() });

            await wrapper.find('a').trigger('click');
            await flushPromises();
            expect(put).not.toHaveBeenCalled();
            expect(dialog()).not.toBeNull();
            // The message field is focused for typing, like the legacy modal.
            expect(document.activeElement).toBe(dialog().querySelector('textarea'));

            await wrapper.findComponent(TextareaField).find('textarea').setValue('Please let me in.');
            clickSend();
            await flushPromises();

            expect(put).toHaveBeenCalledWith(
                '/api/v2/space/5/membership',
                expect.objectContaining({ method: 'PUT', data: { message: 'Please let me in.' } }),
            );
            // The acknowledgement replaces the form, and the button behind it is "Pending".
            expect(dialog().querySelector('.modal-body').textContent).toContain('successfully submitted');
            expect(dialog().querySelector('textarea')).toBeNull();
            expect(wrapper.text()).toContain('Pending');

            wrapper.unmount();
        });

        it('renders a 422 on the message field and keeps the form open', async () => {
            put = vi.fn(() => Promise.reject({
                status: 422,
                errors: { message: ['Your Message cannot be blank.'] },
            }));
            const wrapper = mountButton({ initial: requestState() });

            await wrapper.find('a').trigger('click');
            await flushPromises();
            clickSend();
            await flushPromises();

            expect(dialog().querySelector('.invalid-feedback').textContent).toContain('cannot be blank');
            expect(dialog().querySelector('textarea')).not.toBeNull();
            expect(globalThis.humhubStubs.logCalls.error.length).toBe(0);

            wrapper.unmount();
        });
    });

    describe('membership-changed event', () => {
        it('is dispatched with the new state once the user joined', async () => {
            const changes = listenMembership();
            const wrapper = mountButton({ initial: state() });

            await wrapper.find('a').trigger('click');
            await flushPromises();

            expect(changes).toEqual([{ spaceId: 5, state: 'member' }]);
        });

        it('is dispatched once the user left', async () => {
            const changes = listenMembership();
            const wrapper = mountButton({
                initial: state({ state: 'member', canJoin: false, canLeave: true }),
                showMemberState: true,
            });

            await wrapper.find('a').trigger('click');
            await flushPromises();

            expect(changes).toEqual([{ spaceId: 5, state: 'none' }]);
        });

        it('is not dispatched for a failed transition or the initial state', async () => {
            const changes = listenMembership();
            // Withdrawing the fetched application fails.
            del = vi.fn(() => Promise.reject({ status: 500 }));
            globalThis.humhubStubs.client.get = vi.fn(() => Promise.resolve(state({ state: 'applicant' })));
            const wrapper = mountButton();
            await flushPromises();

            await wrapper.find('a').trigger('click');
            await flushPromises();
            expect(del).toHaveBeenCalled();
            expect(changes).toEqual([]);
        });

        it('is dispatched before the page reloads after joining', async () => {
            const changes = listenMembership();
            const reloadPage = vi.fn(() => expect(changes).toHaveLength(1));
            const wrapper = mountButton({ initial: state(), reloadOnJoin: true });
            wrapper.vm.reloadPage = reloadPage;

            await wrapper.find('a').trigger('click');
            await flushPromises();

            expect(reloadPage).toHaveBeenCalled();
        });
    });

    it('falls back to a plain non-member state when the state cannot be fetched', async () => {
        globalThis.humhubStubs.client.get = vi.fn(() => Promise.reject({ status: 500 }));
        const wrapper = mountButton();
        await flushPromises();

        expect(globalThis.humhubStubs.logCalls.error.length).toBe(1);
        // `canJoin` is unknown in that case, so nothing is offered - joining is guarded
        // server side anyway.
        expect(wrapper.find('a').exists()).toBe(false);
    });
});
