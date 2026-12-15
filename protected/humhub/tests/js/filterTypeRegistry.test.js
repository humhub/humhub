import { beforeEach, describe, expect, it, vi } from 'vitest';
import { getFilterType } from '../../vue/runtime/registry/filterTypes.js';

await import('../../resources/js/humhub/humhub.url.js');

const vueModule = globalThis.humhub.modules.vue;

describe('humhub.vue filter type registry', () => {
    beforeEach(() => {
        globalThis.humhubStubs.logCalls.error.length = 0;
        globalThis.humhubStubs.logCalls.debug.length = 0;
    });

    it('answers the component registered for a type, and null for an unknown one', () => {
        vueModule.registerFilterType('test.registry.status', 'TestRegistryStatusFilter');

        expect(getFilterType('test.registry.status')).toBe('TestRegistryStatusFilter');
        expect(getFilterType('test.registry.unknown')).toBeNull();
    });

    it('does not require the component to be registered yet', () => {
        vueModule.registerFilterType('test.registry.late', 'TestRegistryNotYetThere');

        expect(getFilterType('test.registry.late')).toBe('TestRegistryNotYetThere');
        expect(globalThis.humhubStubs.logCalls.error).toHaveLength(0);
    });

    it('keeps the first registration of a type', () => {
        vueModule.registerFilterType('test.registry.first', 'TestRegistryFirstFilter');
        vueModule.registerFilterType('test.registry.first', 'TestRegistryFirstFilter');
        expect(globalThis.humhubStubs.logCalls.debug).toHaveLength(1);
        expect(globalThis.humhubStubs.logCalls.error).toHaveLength(0);

        vueModule.registerFilterType('test.registry.first', 'TestRegistryOtherFilter');
        expect(globalThis.humhubStubs.logCalls.error).toHaveLength(1);
        expect(getFilterType('test.registry.first')).toBe('TestRegistryFirstFilter');
    });

    it('refuses the core types, empty type names and invalid component names', () => {
        vueModule.registerFilterType('select', 'TestRegistrySelectFilter');
        vueModule.registerFilterType('', 'TestRegistryEmptyFilter');
        vueModule.registerFilterType('test.registry.invalid', 'not-pascal');
        // The rule of register(): a single word gives no dashed tag name.
        vueModule.registerFilterType('test.registry.single', 'Status');

        expect(globalThis.humhubStubs.logCalls.error).toHaveLength(4);
        expect(getFilterType('select')).toBeNull();
        expect(getFilterType('test.registry.invalid')).toBeNull();
        expect(getFilterType('test.registry.single')).toBeNull();
    });

    it('refuses the picker type, a core type as well', () => {
        vueModule.registerFilterType('picker', 'TestRegistryPickerFilter');

        expect(globalThis.humhubStubs.logCalls.error).toHaveLength(1);
        expect(getFilterType('picker')).toBeNull();
    });

    it('is reactive: a computed that asked for a type re-evaluates once it registers', () => {
        const type = Vue.computed(() => getFilterType('test.registry.reactive'));
        expect(type.value).toBeNull();

        vueModule.registerFilterType('test.registry.reactive', 'TestRegistryReactiveFilter');
        expect(type.value).toBe('TestRegistryReactiveFilter');
    });

    it('loads the bundle of the module that registers a type the page names (JS config `registrations`)', async () => {
        const config = globalThis.humhub.config.module('vue');
        const source = "globalThis.humhub.modules.vue.registerFilterType('test.registry.autoload', 'TestRegistryAutoloadFilter');";
        config.registrations = { filterType: { 'test.registry.autoload': 'autoload' } };
        config.modules = { autoload: 'data:text/javascript;charset=utf-8,' + encodeURIComponent(source) };

        try {
            expect(getFilterType('test.registry.autoload')).toBeNull();
            await vi.waitFor(() => expect(getFilterType('test.registry.autoload')).toBe('TestRegistryAutoloadFilter'));
        } finally {
            delete config.registrations;
            delete config.modules;
        }
    });
});
