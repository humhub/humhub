import { describe, expect, it } from 'vitest';

await import('../../resources/js/humhub.admin.space.js');

const $ = globalThis.jQuery;

describe('admin.space', () => {
    it('disables the join policy and content visibility while the default visibility is private', () => {
        const select = (id) => `<select id="spacesettingsform-${id}"><option value="0">0</option><option value="1" selected>1</option></select>`;
        document.body.innerHTML = select('defaultvisibility') + select('defaultjoinpolicy') + select('defaultcontentvisibility');
        globalThis.humhubStubs.event.trigger('humhub:ready');
        const dependents = $('#spacesettingsform-defaultjoinpolicy, #spacesettingsform-defaultcontentvisibility');

        $('#spacesettingsform-defaultvisibility').val('0').trigger('change');
        dependents.each(function () {
            expect(this.disabled).toBe(true);
            expect(this.value).toBe('0');
        });

        $('#spacesettingsform-defaultvisibility').val('1').trigger('change');
        dependents.each(function () {
            expect(this.disabled).toBe(false);
        });
    });
});
