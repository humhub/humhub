import { afterEach, beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';

// The ICU formatter is a global of the browser bundle; a pass-through stands in for it
globalThis.IntlMessageFormat = class {
    constructor(template) {
        this.template = template;
    }

    format() {
        return this.template;
    }
};

// The `config` module the i18n module reads its core settings from (debug off: the cache is used)
const coreConfig = { debug: false, systemRevision: '' };
globalThis.humhub.modules.config = { module: () => coreConfig };

await import('../../resources/js/humhub/humhub.i18n.js');

const i18n = globalThis.humhub.modules.i18n;
const $ = globalThis.jQuery;

describe('humhub.i18n', () => {
    let ajax;

    // Every test uses its own category names: loaded categories live in module state
    let n = 0;
    const cat = (name) => `${name}${++n}`;

    const answer = (messages) => ajax.mockImplementation(() => $.Deferred().resolve({ locale: 'en', messages }).promise());
    const warnings = () => globalThis.humhubStubs.logCalls.warn;

    beforeAll(() => {
        i18n.config.language = 'de';
        i18n.config.translationUrl = '/i18n/translations';
    });

    beforeEach(() => {
        localStorage.clear();
        warnings().length = 0;
        ajax = vi.spyOn($, 'ajax');
    });

    afterEach(() => {
        ajax.mockRestore();
    });

    it('marks a category without translations as loaded and does not warn on translate', async () => {
        const empty = cat('empty');
        const full = cat('full');
        answer({ [empty]: [], [full]: { Hello: 'Hallo' } });

        await i18n.loadTranslations([empty, full]);

        expect(i18n.t(empty, 'Hello')).toBe('Hello');
        expect(i18n.t(full, 'Hello')).toBe('Hallo');
        expect(warnings().length).toBe(0);
    });

    it('marks a requested category as loaded even when the answer omits it', async () => {
        const omitted = cat('omitted');
        answer({});

        await i18n.loadTranslations(omitted);

        i18n.t(omitted, 'Hello');
        expect(warnings().length).toBe(0);
    });

    it('caches an empty category and does not request it again', async () => {
        const empty = cat('cached');
        answer({ [empty]: [] });

        await i18n.loadTranslations(empty);

        expect(JSON.parse(localStorage.getItem(`humhub.i18n..de.${empty}`))).toEqual([]);

        await i18n.loadTranslations(empty);
        expect(ajax).toHaveBeenCalledTimes(1);
    });

    it('restores an empty category from the cache as loaded', async () => {
        const empty = cat('restored');
        localStorage.setItem(`humhub.i18n..de.${empty}`, '{}');

        await i18n.loadTranslations(empty);

        expect(ajax).not.toHaveBeenCalled();
        i18n.t(empty, 'Hello');
        expect(warnings().length).toBe(0);
    });

    it('loads the categories asked for while a batch loads in a batch of their own', async () => {
        const first = cat('First');
        const second = cat('Second');
        const pending = [];
        ajax.mockImplementation(({ data }) => {
            const deferred = $.Deferred();
            pending.push(() => deferred.resolve({ locale: 'en', messages: Object.fromEntries(data.category.split(',').map((c) => [c, {}])) }));
            return deferred.promise();
        });

        const firstLoad = i18n.preload([first]);
        await new Promise((resolve) => setTimeout(resolve, 0));
        expect(ajax).toHaveBeenCalledTimes(1);

        // Asked for while the first batch is in flight
        let secondDone = false;
        const secondLoad = i18n.preload([second]).then(() => {
            secondDone = true;
        });
        pending[0]();
        await firstLoad;
        await Promise.resolve();
        expect(secondDone).toBe(false);
        expect(i18n.isLoaded(second)).toBe(false);

        await new Promise((resolve) => setTimeout(resolve, 0));
        expect(ajax).toHaveBeenCalledTimes(2);
        expect(ajax.mock.calls[1][0].data.category).toBe(second);
        pending[1]();
        await secondLoad;
        expect(i18n.isLoaded(second)).toBe(true);
    });

    it('still warns for a category that was never preloaded', () => {
        const never = cat('never');

        expect(i18n.t(never, 'Hello')).toBe('Hello');
        expect(warnings().length).toBe(1);
        expect(String(warnings()[0][0])).toContain(never);
    });
});
