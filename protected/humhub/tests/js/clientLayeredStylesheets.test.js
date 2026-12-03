import { beforeEach, describe, expect, it } from 'vitest';

// A stylesheet in a cascade layer is a `<style data-href>@import url(…) layer(…)</style>`
// (View::registerCssFile()). yii.js deduplicates `<link>` tags on ajaxComplete, the shared client
// (humhub.client.js) does the same for these imports: a response registering one again does not add it twice.

// Core modules the harness does not provide, only touched by the client's init().
globalThis.humhub.module('action', function (module) {
    module.export({ registerHandler: () => {} });
});
globalThis.humhub.module('config', function (module) {
    module.export({ module: (id) => globalThis.humhub.config.module(typeof id === 'string' ? id : id.id) });
});
globalThis.humhub.module('ui.status', function (module) {
    module.export({ warn: () => {} });
});
globalThis.humhubStubs.view.getViewContext = () => null;
globalThis.humhubStubs.additions.register = () => {};

await import('../../resources/js/humhub/humhub.util.js');
await import('../../resources/js/humhub/humhub.log.js');
await import('../../resources/js/humhub/humhub.client.js');

const layered = (href, id) => `<style data-href="${href}" data-layer="modules" id="${id}">`
    + `@import url("${href}") layer(modules);</style>`;

const ids = () => Array.from(document.querySelectorAll('style[data-href]')).map((style) => style.id);

describe('humhub.client on ajaxComplete', () => {
    beforeEach(() => {
        document.head.innerHTML = layered('/assets/a/x.css?v=1', 'head-x') + layered('/assets/b/y.css?v=1', 'head-y');
        document.body.innerHTML = '';
    });

    it('removes a layered import added again by a response, keeping the first one', () => {
        document.body.innerHTML = '<div>' + layered('/assets/a/x.css?v=1', 'ajax-x')
            + layered('/assets/c/z.css?v=1', 'ajax-z') + '</div>';

        jQuery(document).trigger('ajaxComplete');

        expect(ids()).toEqual(['head-x', 'head-y', 'ajax-z']);
    });

    it('moves the kept import into the head when the first one is in a fragment', () => {
        document.body.innerHTML = '<div id="modal">' + layered('/assets/c/z.css?v=1', 'modal-z') + '</div>';
        jQuery(document).trigger('ajaxComplete');
        expect(document.getElementById('modal-z').parentNode).toBe(document.getElementById('modal'));

        document.body.insertAdjacentHTML('beforeend', '<div id="stream">' + layered('/assets/c/z.css?v=1', 'stream-z') + '</div>');
        jQuery(document).trigger('ajaxComplete');

        expect(ids()).toEqual(['head-x', 'head-y', 'modal-z']);
        expect(document.getElementById('modal-z').parentNode).toBe(document.head);

        // Closing the modal keeps the stylesheet
        document.getElementById('modal').remove();
        expect(ids()).toEqual(['head-x', 'head-y', 'modal-z']);
    });

    it('compares the absolute URLs', () => {
        document.body.innerHTML = layered(new URL('/assets/b/y.css?v=1', document.baseURI).href, 'ajax-y');

        jQuery(document).trigger('ajaxComplete');

        expect(ids()).toEqual(['head-x', 'head-y']);
    });

    it('keeps another version of a stylesheet', () => {
        document.body.innerHTML = layered('/assets/a/x.css?v=2', 'ajax-x2');

        jQuery(document).trigger('ajaxComplete');

        expect(ids()).toEqual(['head-x', 'head-y', 'ajax-x2']);
    });
});
