import { afterEach, describe, expect, it } from 'vitest';
import { toTagName } from '../../vue/runtime/names.mjs';
import { mountVueComponent } from '../../resources/js/richtext/core/humhub-bridge.js';
import tagNames from './support/vueTagNames.json';

// The tag of a component name: runtime/names.mjs (the runtime and vue.build.mjs), the richtext bridge, and
// humhub\widgets\VueComponent::toAttributeName() (VueComponentTest), all against the same list.
describe('Vue tag names', () => {
    const vue = globalThis.humhub.modules.vue;
    const original = { isRegistered: vue.isRegistered, mountElement: vue.mountElement };

    afterEach(() => {
        Object.assign(vue, original);
        document.body.replaceChildren();
    });

    it.each(Object.entries(tagNames))('runtime: %s -> <%s>', (name, tag) => {
        expect(toTagName(name)).toBe(tag);
    });

    it.each(Object.entries(tagNames))('richtext bridge: %s -> <%s>', (name, tag) => {
        vue.isRegistered = () => true;
        vue.mountElement = () => new Promise(() => {});

        expect(mountVueComponent(name, {}).localName).toBe(tag);
    });
});
