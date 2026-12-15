import { afterEach, describe, expect, it } from 'vitest';
import { runInThisContext } from 'node:vm';
import source from '../../resources/js/humhub.browser-check.js?raw';

// A classic script: the function VueRuntime::renderBrowserCheck() inlines and calls with the message
const check = runInThisContext(source, { filename: 'humhub.browser-check.js' });

describe('browser check', () => {
    const supports = Object.getOwnPropertyDescriptor(HTMLScriptElement, 'supports');

    const setSupports = (value) => Object.defineProperty(HTMLScriptElement, 'supports', { value, configurable: true, writable: true });

    afterEach(() => {
        if (supports) {
            Object.defineProperty(HTMLScriptElement, 'supports', supports);
        } else {
            delete HTMLScriptElement.supports;
        }
        document.body.replaceChildren();
    });

    it('shows nothing in a browser with import maps', () => {
        setSupports((type) => type === 'importmap');
        check('Outdated');

        expect(document.getElementById('browser-outdated-notice')).toBeNull();
    });

    it('announces the notice first in the page without import maps', () => {
        document.body.append(document.createElement('main'));
        setSupports(() => false);
        check('Your browser is outdated');

        const notice = document.body.firstElementChild;
        expect(notice.id).toBe('browser-outdated-notice');
        expect(notice.getAttribute('role')).toBe('alert');
        expect(notice.textContent).toBe('Your browser is outdated');
    });

    it('shows the notice without HTMLScriptElement.supports()', () => {
        setSupports(undefined);
        check('Outdated');

        expect(document.getElementById('browser-outdated-notice')).not.toBeNull();
    });

    it('takes the message as text, not as markup', () => {
        setSupports(() => false);
        check('<b>Outdated</b>');

        expect(document.getElementById('browser-outdated-notice').textContent).toBe('<b>Outdated</b>');
        expect(document.querySelector('#browser-outdated-notice b')).toBeNull();
    });
});
