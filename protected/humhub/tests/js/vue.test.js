import { beforeEach, describe, expect, it, vi } from 'vitest';
import { appOf, unmountElement } from '../../vue/runtime/mount.js';

await import('../../resources/js/humhub/humhub.url.js');

const vueModule = globalThis.humhub.modules.vue;

// DOM fixture helper: build elements without HTML-string parsing
const createTag = (tag, attributes = {}, parent = document.body) => {
    const el = document.createElement(tag);
    Object.entries(attributes).forEach(([name, value]) => el.setAttribute(name, value));
    parent.appendChild(el);
    return el;
};

describe('humhub.vue', () => {
    beforeEach(() => {
        document.body.replaceChildren();
        globalThis.humhubStubs.logCalls.error.length = 0;
        globalThis.humhubStubs.logCalls.warn.length = 0;
        globalThis.humhubStubs.logCalls.debug.length = 0;
    });

    describe('islands', () => {
        it('mounts a registered component on its kebab-case tag and coerces props', async () => {
            const el = createTag('test-badge-alpha', { label: 'Hello', count: '3', active: 'false' });

            vueModule.register('TestBadgeAlpha', {
                props: { label: String, count: Number, active: Boolean },
                render() {
                    // count + 1 proves Number coercion ('3' + 1 would be '31')
                    return Vue.h('strong', `${this.label}:${this.count + 1}:${this.active}`);
                },
            });

            await vi.waitFor(() => expect(el.querySelector('strong')).not.toBeNull());
            expect(el.querySelector('strong').textContent).toBe('Hello:4:false');
        });

        it('mounts an element once it is in the document, with JSON props', async () => {
            vueModule.register('TestBadgeBeta', {
                props: { items: Array },
                render() {
                    return Vue.h('em', this.items.join(','));
                },
            });

            const el = document.createElement('test-badge-beta');
            el.setAttribute('props', JSON.stringify({ items: ['a', 'b'] }));
            expect(appOf(el)).toBeNull();

            document.body.appendChild(el);

            await vi.waitFor(() => expect(el.querySelector('em')).not.toBeNull());
            expect(el.querySelector('em').textContent).toBe('a,b');
        });

        it('mounts the elements of HTML inserted later, as by a pjax navigation or a modal', async () => {
            vueModule.register('TestInjectIota', { render: () => Vue.h('i', 'io') });

            const fragment = createTag('div');
            fragment.innerHTML = '<p><test-inject-iota></test-inject-iota></p>';

            await vi.waitFor(() => expect(fragment.querySelector('i')).not.toBeNull());
        });

        it('lets individual attributes override JSON props', async () => {
            vueModule.register('TestBadgeOverride', {
                props: { label: String },
                render() {
                    return Vue.h('i', this.label);
                },
            });

            const el = createTag('test-badge-override', {
                props: JSON.stringify({ label: 'json' }),
                label: 'attr',
            });

            await vueModule.mountElement(el);
            expect(el.querySelector('i').textContent).toBe('attr');
        });

        it('makes all registered components available inside other islands', async () => {
            vueModule.register('TestChildDelta', { render: () => Vue.h('mark', 'child') });
            vueModule.register('TestParentDelta', {
                render: () => Vue.h(Vue.resolveComponent('TestChildDelta')),
            });

            const el = createTag('test-parent-delta');
            await vueModule.mountElement(el);
            expect(el.querySelector('mark').textContent).toBe('child');
        });

        it('exposes late-registered components inside already-mounted islands', async () => {
            vueModule.register('TestLateParentNu', { render: () => Vue.h('span', 'parent') });

            const el = createTag('test-late-parent-nu');
            await vueModule.mountElement(el);

            const lateChild = { render: () => Vue.h('mark', 'late') };
            vueModule.register('TestLateChildKappa', lateChild);

            expect(appOf(el).component('TestLateChildKappa')).toBe(lateChild);
        });

        it('shares a single in-flight mount when mountElement is called concurrently', async () => {
            let mountCount = 0;
            vueModule.register('TestConcurrentMountLambda', {
                mounted() {
                    mountCount += 1;
                },
                render: () => Vue.h('i', 'x'),
            });

            const el = createTag('test-concurrent-mount-lambda');
            const [first, second] = await Promise.all([vueModule.mountElement(el), vueModule.mountElement(el)]);

            expect(first).not.toBeNull();
            expect(first).toBe(second);
            expect(mountCount).toBe(1);
        });

        it('leaves the element of an unknown component untouched', async () => {
            const el = createTag('test-missing-theta');
            const placeholder = document.createElement('span');
            placeholder.textContent = 'placeholder';
            el.appendChild(placeholder);

            const app = await vueModule.mountElement(el);
            expect(app).toBeNull();
            expect(el.firstElementChild).toBe(placeholder);
        });

        it('unmounts an island once its element left the document, as on a pjax navigation', async () => {
            let unmounted = false;
            vueModule.register('TestUnloadZeta', {
                unmounted() {
                    unmounted = true;
                },
                render: () => Vue.h('i', 'x'),
            });

            const layout = createTag('div', { id: 'layout-content' });
            const el = createTag('test-unload-zeta', {}, layout);
            await vueModule.mountElement(el);
            expect(appOf(el)).not.toBeNull();

            layout.replaceChildren();
            await vi.waitFor(() => expect(unmounted).toBe(true));
            expect(appOf(el)).toBeNull();
        });

        it('keeps an island that is moved within the document', async () => {
            let mounts = 0;
            let unmounted = false;
            vueModule.register('TestMoveRho', {
                mounted() {
                    mounts += 1;
                },
                unmounted() {
                    unmounted = true;
                },
                render: () => Vue.h('i', 'x'),
            });

            const el = createTag('test-move-rho');
            const app = await vueModule.mountElement(el);
            createTag('div').appendChild(el);
            await Promise.resolve();
            await Promise.resolve();

            expect(unmounted).toBe(false);
            expect(appOf(el)).toBe(app);
            expect(mounts).toBe(1);
        });

        it('cancels a mount whose element is unmounted while i18n preload is still pending', async () => {
            let mounted = false;
            let resolvePreload;
            const preload = vi.spyOn(globalThis.humhubStubs.i18n, 'preload').mockImplementation(
                () => new Promise((resolve) => { resolvePreload = resolve; }),
            );

            vueModule.register('TestCancelMu', {
                i18nCategories: ['TestModule.cancel'],
                mounted() {
                    mounted = true;
                },
                render: () => Vue.h('i', 'x'),
            });

            const el = createTag('test-cancel-mu');
            const mountPromise = vueModule.mountElement(el);
            await vi.waitFor(() => expect(resolvePreload).toBeTypeOf('function'));
            unmountElement(el);
            resolvePreload();

            expect(await mountPromise).toBeNull();
            expect(appOf(el)).toBeNull();
            expect(el.children.length).toBe(0);
            expect(mounted).toBe(false);

            preload.mockRestore();
        });

        it('mounts the second island when a reservation is superseded before the first mount settles', async () => {
            let mountCount = 0;
            let resolvePreload;
            const sharedPreload = new Promise((resolve) => { resolvePreload = resolve; });
            const preload = vi.spyOn(globalThis.humhubStubs.i18n, 'preload').mockImplementation(() => sharedPreload);

            vueModule.register('TestSupersedeOmicron', {
                i18nCategories: ['TestModule.supersede'],
                mounted() {
                    mountCount += 1;
                },
                render: () => Vue.h('i', 'x'),
            });

            const el = createTag('test-supersede-omicron');
            const first = vueModule.mountElement(el);
            unmountElement(el);
            const second = vueModule.mountElement(el);
            resolvePreload();

            const [firstApp, secondApp] = await Promise.all([first, second]);

            expect(firstApp).toBeNull();
            expect(secondApp).not.toBeNull();
            expect(mountCount).toBe(1);
            expect(appOf(el)).toBe(secondApp);

            preload.mockRestore();
        });

        it('mounts once the legacy modules are initialised (humhub:ready), not before', async () => {
            const preload = vi.spyOn(globalThis.humhubStubs.i18n, 'preload');
            globalThis.humhub.initialized = false;

            try {
                vueModule.register('TestReadyOmega', {
                    render: () => Vue.h('b', 'ready'),
                    __hhMeta: { i18n: ['TestModule.ready'], uses: [] },
                });
                const el = createTag('test-ready-omega');

                await new Promise((resolve) => { setTimeout(resolve, 0); });
                expect(preload).not.toHaveBeenCalled();
                expect(el.querySelector('b')).toBeNull();

                globalThis.humhub.initialized = true;
                globalThis.jQuery(document).trigger('humhub:ready', [false, globalThis.humhub]);

                await vi.waitFor(() => expect(el.querySelector('b')).not.toBeNull());
                expect(preload).toHaveBeenCalledWith(['TestModule.ready']);
            } finally {
                globalThis.humhub.initialized = true;
                preload.mockRestore();
            }
        });

        it('mounts the islands of a pjax navigation once it is done: its humhub:ready, the module scripts it brought', async () => {
            let guestSeen = null;
            vueModule.register('TestPjaxHostNu', {
                mounted() {
                    guestSeen = vueModule.isRegistered('TestPjaxGuestNu');
                },
                render: () => Vue.h('b', 'host'),
            });
            const source = "globalThis.humhub.modules.vue.register('TestPjaxGuestNu', { render: () => globalThis.Vue.h('i') });";
            const script = document.createElement('script');
            script.type = 'module';
            script.src = 'data:text/javascript;charset=utf-8,' + encodeURIComponent(source);

            globalThis.jQuery(document).trigger('pjax:send');
            // The new content, with the module script jQuery runs through a copy
            document.body.append(script);
            const el = createTag('test-pjax-host-nu');

            try {
                await new Promise((resolve) => { setTimeout(resolve, 0); });
                expect(el.querySelector('b')).toBeNull();

                globalThis.jQuery(document).trigger('humhub:ready', [true, globalThis.humhub]);

                await vi.waitFor(() => expect(el.querySelector('b')).not.toBeNull());
                expect(guestSeen).toBe(true);
            } finally {
                script.remove();
            }
        });
    });

    describe('registry', () => {
        it('keeps the first registration: the same component again is ignored, another one an error', async () => {
            const first = { render: () => Vue.h('i') };
            vueModule.register('TestBadgeGamma', first);
            vueModule.register('TestBadgeGamma', first);
            expect(globalThis.humhubStubs.logCalls.error.length).toBe(0);

            vueModule.register('TestBadgeGamma', { render: () => Vue.h('b') });
            expect(globalThis.humhubStubs.logCalls.error.length).toBe(1);

            const el = createTag('test-badge-gamma');
            await vueModule.mountElement(el);
            expect(el.querySelector('i')).not.toBeNull();
            expect(el.querySelector('b')).toBeNull();
        });

        it('rejects a second component whose derived tag collides with an existing one', async () => {
            // PdfViewerOmega and PDFViewerOmega both derive the tag <pdf-viewer-omega>
            vueModule.register('PdfViewerOmega', { render: () => Vue.h('u', 'first') });
            globalThis.humhubStubs.logCalls.error.length = 0;
            vueModule.register('PDFViewerOmega', { render: () => Vue.h('s', 'second') });
            expect(globalThis.humhubStubs.logCalls.error.length).toBe(1);

            const el = createTag('pdf-viewer-omega');
            await vueModule.mountElement(el);
            expect(el.querySelector('u')).not.toBeNull();
            expect(el.querySelector('s')).toBeNull();
        });

        it('rejects names whose derived tag contains no dash', () => {
            vueModule.register('Badge', { render: () => Vue.h('i') });
            expect(globalThis.humhubStubs.logCalls.error.length).toBe(1);
        });

        it('accepts single-word PascalCase names that still produce a dashed tag, like HButton', async () => {
            vueModule.register('HButton', { render: () => Vue.h('b', 'h') });

            const el = createTag('h-button');
            await vueModule.mountElement(el);
            expect(el.querySelector('b').textContent).toBe('h');
        });

        it('tells by isRegistered(), reactively', async () => {
            const known = Vue.computed(() => vueModule.isRegistered('TestReactiveSigma'));
            expect(known.value).toBe(false);

            vueModule.register('TestReactiveSigma', { render: () => Vue.h('i') });

            expect(known.value).toBe(true);
        });

        it('overrides: a theme over a module over the registration, of several the last; for later islands', async () => {
            const render = (tag) => ({ render: () => Vue.h(tag) });
            const el = () => createTag('test-override-tau');

            // An override may arrive before the registration
            vueModule.override('TestOverrideTau', render('em'));
            vueModule.register('TestOverrideTau', render('i'));
            const moduleIsland = el();
            await vueModule.mountElement(moduleIsland);
            expect(moduleIsland.querySelector('em')).not.toBeNull();

            vueModule.override('TestOverrideTau', render('strong'), { theme: true });
            vueModule.override('TestOverrideTau', render('b'));
            const themeIsland = el();
            await vueModule.mountElement(themeIsland);
            expect(themeIsland.querySelector('strong')).not.toBeNull();
            expect(moduleIsland.querySelector('em')).not.toBeNull();

            vueModule.override('TestOverrideTau', render('u'), { theme: true });
            const lastTheme = el();
            await vueModule.mountElement(lastTheme);
            expect(lastTheme.querySelector('u')).not.toBeNull();
        });

        it('overrides: the order of the JS config wins over the order of loading', async () => {
            const config = globalThis.humhub.config.module('vue');
            config.overrides = { TestOverrideKappa: ['theme', 'alpha', 'beta'] };
            const render = (tag) => ({ render: () => Vue.h(tag) });
            const rendered = async () => {
                const el = createTag('test-override-kappa');
                await vueModule.mountElement(el);
                return el.firstElementChild.localName;
            };

            try {
                vueModule.register('TestOverrideKappa', render('i'));
                vueModule.override('TestOverrideKappa', render('b'), { module: 'beta' });
                vueModule.override('TestOverrideKappa', render('em'), { module: 'alpha' });
                // Neither loaded later nor without a module does an override beat the one the config names
                vueModule.override('TestOverrideKappa', render('s'), { module: 'beta' });
                vueModule.override('TestOverrideKappa', render('u'));
                expect(await rendered()).toBe('em');

                vueModule.override('TestOverrideKappa', render('strong'), { module: 'theme', theme: true });
                expect(await rendered()).toBe('strong');
            } finally {
                delete config.overrides;
            }
        });

        it('ignores the registration of a module other than the one the JS config names for the component', async () => {
            const config = globalThis.humhub.config.module('vue');
            config.components = { TestDuplicateLambda: 'alpha' };

            try {
                vueModule.register('TestDuplicateLambda', { render: () => Vue.h('b') }, { module: 'beta' });
                expect(vueModule.isRegistered('TestDuplicateLambda')).toBe(false);
                expect(globalThis.humhubStubs.logCalls.warn.length).toBe(1);

                vueModule.register('TestDuplicateLambda', { render: () => Vue.h('i') }, { module: 'alpha' });
                expect(vueModule.isRegistered('TestDuplicateLambda')).toBe(true);
                expect(globalThis.humhubStubs.logCalls.error.length).toBe(0);
            } finally {
                delete config.components;
            }
        });
    });

    describe('loading', () => {
        it('loads the bundles of the modules whose components an island uses by name before it renders: its mounted() finds them', async () => {
            const config = globalThis.humhub.config.module('vue');
            const source = "globalThis.humhub.modules.vue.register('TestAutoChildPsi', { render: () => globalThis.Vue.h('mark', 'child') });";
            config.components = { TestAutoChildPsi: 'child' };
            config.modules = { child: 'data:text/javascript;charset=utf-8,' + encodeURIComponent(source) };
            let found = null;
            vueModule.register('TestParentPsi', {
                __hhMeta: { i18n: [], uses: ['test-auto-child-psi'] },
                mounted() {
                    found = this.$el.querySelector('mark');
                },
                render: () => Vue.h('div', [Vue.h(Vue.resolveComponent('TestAutoChildPsi'))]),
            });

            try {
                await vueModule.mountElement(createTag('test-parent-psi'));

                expect(found && found.textContent).toBe('child');
            } finally {
                delete config.components;
                delete config.modules;
            }
        });

        it('preloads the categories the build found, of the components it uses by name too, and those declared', async () => {
            const preload = vi.spyOn(globalThis.humhubStubs.i18n, 'preload');
            const child = { render: () => Vue.h('i'), __hhMeta: { i18n: ['ChildModule.base'], uses: [] } };
            vueModule.register('TestMetaChildPhi', child);
            vueModule.register('TestMetaParentPhi', {
                i18nCategories: ['ParentModule.extra'],
                render: () => Vue.h('b'),
                __hhMeta: { i18n: ['ParentModule.base'], uses: ['test-meta-child-phi', 'test-unknown-phi'] },
            });

            await vueModule.mountElement(createTag('test-meta-parent-phi'));

            expect(preload.mock.calls).toEqual([[['ParentModule.base', 'ParentModule.extra', 'ChildModule.base']]]);
            preload.mockRestore();
        });

        it('loads the bundle of the override that applies before the island renders, and warns of several', async () => {
            const config = globalThis.humhub.config.module('vue');
            const source = "globalThis.humhub.modules.vue.override('TestOverriddenMu', { render: () => globalThis.Vue.h('em', 'override') }, { module: 'first' });";
            config.overrides = { TestOverriddenMu: ['first', 'second'] };
            config.modules = { first: 'data:text/javascript;charset=utf-8,' + encodeURIComponent(source) };
            vueModule.register('TestOverriddenMu', { render: () => Vue.h('i', 'base') });

            try {
                const el = createTag('test-overridden-mu');
                await vueModule.mountElement(el);
                await vueModule.mountElement(createTag('test-overridden-mu'));

                expect(el.querySelector('em').textContent).toBe('override');
                expect(globalThis.humhubStubs.logCalls.warn.length).toBe(1);
            } finally {
                delete config.overrides;
                delete config.modules;
            }
        });

        it('loads the bundle of the module that provides a component (JS config `vue`)', async () => {
            const config = globalThis.humhub.config.module('vue');
            const source = "globalThis.humhub.modules.vue.register('TestAutoChi', { render: () => globalThis.Vue.h('i', 'auto') });";
            config.components = { TestAutoChi: 'auto' };
            config.modules = { auto: 'data:text/javascript;charset=utf-8,' + encodeURIComponent(source) };

            try {
                const el = createTag('test-auto-chi');
                const app = await vueModule.mountElement(el);

                expect(app).not.toBeNull();
                expect(el.querySelector('i').textContent).toBe('auto');
            } finally {
                delete config.components;
                delete config.modules;
            }
        });
    });

    it('delegates url() to the core url module', () => {
        globalThis.humhub.modules.url.config.template = '/__route__';
        expect(vueModule.url('/a/b', { x: 1 })).toBe('/a/b?x=1');
        delete globalThis.humhub.modules.url.config.template;
    });

    describe('API helpers', () => {
        // The setup stub's config.get() returns null — override it per test to
        // simulate a real CoreJsConfig payload, restoring afterwards.
        const withConfig = (values, fn) => {
            const original = globalThis.humhub.config.get;
            globalThis.humhub.config.get = (moduleId, key) => (values[moduleId] || {})[key] ?? null;
            try {
                fn();
            } finally {
                globalThis.humhub.config.get = original;
            }
        };

        it('apiUrl() joins the configured base with path and params', () => {
            withConfig({ client: { apiUrl: 'https://example.test/hh/api/v2/' } }, () => {
                expect(vueModule.apiUrl('content/5/comments', { pageSize: 4 }))
                    .toBe('https://example.test/hh/api/v2/content/5/comments?pageSize=4');
                expect(vueModule.apiUrl('/like/states')).toBe('https://example.test/hh/api/v2/like/states');
            });
        });

        it('apiUrl() falls back to a root-relative base without config', () => {
            expect(vueModule.apiUrl('like/states', { recordIds: 7 })).toBe('/api/v2/like/states?recordIds=7');
        });

        it('client.patch()/client.put()/client.del() delegate to the core client\'s ajax() with the verb set', async () => {
            const calls = [];
            const originalAjax = globalThis.humhubStubs.client.ajax;
            globalThis.humhubStubs.client.ajax = (url, cfg) => {
                calls.push([url, cfg]);
                return Promise.resolve({});
            };
            try {
                await vueModule.client.patch('/api/v2/comment/1', { data: { message: 'x' } });
                await vueModule.client.put('/api/v2/comment/1', { data: { message: 'y' } });
                await vueModule.client.del('/api/v2/comment/1');
            } finally {
                globalThis.humhubStubs.client.ajax = originalAjax;
            }

            expect(calls[0][0]).toBe('/api/v2/comment/1');
            expect(calls[0][1]).toMatchObject({ method: 'PATCH', type: 'PATCH', data: { message: 'x' } });
            expect(calls[1][1]).toMatchObject({ method: 'PUT', type: 'PUT', data: { message: 'y' } });
            expect(calls[2][1]).toMatchObject({ method: 'DELETE', type: 'DELETE' });
        });
    });
});
