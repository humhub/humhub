import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { Widget } from '../../../../tests/js/support/legacyWidget.mjs';

/**
 * The upload button (`UploadButton`) is a `span role="button"` around its file input, so Enter and Space reach it as
 * key presses, not as a click. The action framework turns them into one click, as for every `data-action-click`
 * element that is no native control; the file module adds no second one.
 */

globalThis.humhub.modules['ui.widget'] = { Widget };
globalThis.humhub.modules['ui.loader'] = { reset: () => {}, initLoaderButton: () => {} };
globalThis.humhub.modules['ui.progress'] = { Progress: { instance: () => null } };

await import('../../../../resources/js/humhub/humhub.util.js');
await import('../../../../resources/js/humhub/humhub.action.js');
await import('../../resources/js/humhub.file.js');

let uploads;
globalThis.humhub.modules.action.registerHandler('file.upload', () => uploads++);

const KEY_CODES = { Enter: 13, ' ': 32, Tab: 9 };
const press = (element, key) => element.dispatchEvent(
    new KeyboardEvent('keydown', { key, keyCode: KEY_CODES[key], which: KEY_CODES[key], bubbles: true, cancelable: true }),
);

describe('the upload button and the keyboard', () => {
    let button;
    let clicks;

    beforeEach(() => {
        uploads = 0;
        clicks = 0;
        document.body.innerHTML = '<span class="btn fileinput-button" role="button" tabindex="0"'
            + ' data-action-click="file.upload" data-action-target="#upload"><input type="file" id="upload"></span>';
        button = document.body.firstElementChild;
        button.addEventListener('click', () => clicks++);
    });

    afterEach(() => {
        document.body.innerHTML = '';
    });

    it.each([['Enter'], [' ']])('runs the upload once for %j', (key) => {
        press(button, key);

        expect(clicks).toBe(1);
        expect(uploads).toBe(1);
    });

    it('runs the upload once for a mouse click', () => {
        button.click();

        expect(uploads).toBe(1);
    });

    it('leaves the other keys alone', () => {
        press(button, 'Tab');

        expect(uploads).toBe(0);
    });
});
