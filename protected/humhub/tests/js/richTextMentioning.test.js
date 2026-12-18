import { describe, expect, it } from 'vitest';

/**
 * The mention a reply starts with is built in the browser from the link to its author or space
 * (`buildMentioning()`): their name must not end the label early or keep it open, as on the server
 * (`MentioningExtension::buildMentioning()`).
 */

globalThis.prosemirror = { MarkdownEditor: function () {}, MentionProvider: function () {} };
globalThis.humhub.modules['ui.widget'] = { Widget: { extend: () => function () {} } };
globalThis.humhub.modules.util = { object: { inherits: () => {} } };

await import('../../modules/content/resources/js/humhub.ui.richtext.prosemirror.js');

const { buildMentioning } = globalThis.humhub.modules['ui.richtext.prosemirror'];

const GUID = 'a0b1c2d3-0000-4000-8000-000000000000';

const containerLink = (name) => $('<a>').text(name).attr('href', '/u/user2').attr('data-guid', GUID);

describe('buildMentioning', () => {
    it('builds the mention of the linked user or space', () => {
        expect(buildMentioning(containerLink('Sara Tester'))).toBe('[Sara Tester](mention:' + GUID + ' "/u/user2")');
    });

    it('keeps the name from adding markdown', () => {
        expect(buildMentioning(containerLink('x](http://evil.test) ![](http://evil.test/p.png)\r\n\r\n`[y\\|<z>')))
            .toBe('[x(http://evil.test) !(http://evil.test/p.png) yz](mention:' + GUID + ' "/u/user2")');
    });
});
