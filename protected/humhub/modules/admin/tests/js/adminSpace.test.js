import { describe, expect, it } from 'vitest';

await import('../../resources/js/humhub.admin.space.js');

const $ = globalThis.jQuery;
const adminSpace = globalThis.humhub.modules['admin.space'];

describe('admin.space', () => {
    it('locks the join policy and content visibility while the default visibility is private', () => {
        const select = (id) => $(`<select id="spacesettingsform-${id}"><option value="0">0</option><option value="1">1</option><option value="2" selected>2</option></select>`);
        document.body.replaceChildren();
        $('<form>').append(select('defaultvisibility'), select('defaultjoinpolicy'), select('defaultcontentvisibility')).appendTo(document.body);
        const $visibility = $('#spacesettingsform-defaultvisibility');
        const dependents = $('#spacesettingsform-defaultjoinpolicy, #spacesettingsform-defaultcontentvisibility');

        $visibility.val('0');
        adminSpace.changeDefaultVisibility({ $trigger: $visibility });
        dependents.each(function () {
            expect(this.disabled).toBe(true);
            expect(this.value).toBe('0');
        });

        // The value each field had before is shown again when the fields are unlocked
        $visibility.val('1');
        adminSpace.changeDefaultVisibility({ $trigger: $visibility });
        dependents.each(function () {
            expect(this.disabled).toBe(false);
            expect(this.value).toBe('2');
        });
    });
});
