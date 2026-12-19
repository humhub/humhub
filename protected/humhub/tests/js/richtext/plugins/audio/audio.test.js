import { describe, it, expect } from 'vitest';
/* jshint -W024 */
/* jshint expr:true */

import {initEditor, initView, serialize, toHtml, clickMenuItem} from '../../testEditor.js';

const renderedAttributes = (selector) => Array.from(document.querySelector(selector).attributes)
    .map((attribute) => attribute.name)
    .sort();

describe("Plugin:audio", () => {
    it("renders only the known media options as attributes", () => {
        initView("![My audio<](https://example.com/audio.mp3 {audio controls loop video data-ui-show-more"
            + " data-collapse-at='1' data-read-more-text='<script/src=https://example.com/x.js></script>'"
            + " onloadstart=alert(1) data-action-click='client.post' style='position:fixed'})");

        expect(renderedAttributes('#result audio')).to.deep.equal(['class', 'controls', 'loop', 'src', 'title']);
        expect(document.querySelector('#result audio').getAttribute('class')).to.equal('float-start');
    });

    it("renders only the known media options without braces as attributes", () => {
        initView('![My audio](https://example.com/audio.mp3 audio onloadstart autoplay)');

        expect(renderedAttributes('#result audio')).to.deep.equal(['autoplay', 'src', 'title']);
    });

    it("test parse and serialize audio media flags", () => {
        initEditor('![My audio](file-guid:abcd-1234 {audio controls autoplay muted loop})');

        expect(serialize()).to.equal('![My audio](file-guid:abcd-1234 audio controls autoplay muted loop)');
    });

    it("test render audio HTML from markdown media flags", () => {
        initEditor('![My audio><](https://example.com/audio.mp3 {audio controls muted})');

        const html = toHtml();
        expect(html).to.contain('<audio');
        expect(html).to.contain('src="https://example.com/audio.mp3"');
        expect(html).to.contain('title="My audio"');
        expect(html).to.contain('controls');
        expect(html).to.contain('muted');
        expect(html).to.not.contain('float=');
    });

    it("test parse audio media flags without braces", () => {
        initEditor('![My audio](file-guid:abcd-1234 audio controls muted loop)');

        expect(serialize()).to.equal('![My audio](file-guid:abcd-1234 audio controls muted loop)');
    });

    it("test keep audio media flags on source mode switch", () => {
        initEditor('![My audio><](file-guid:abcd-1234 audio controls autoplay muted loop)');

        clickMenuItem('source');
        clickMenuItem('source');

        expect(serialize()).to.equal('![My audio><](file-guid:abcd-1234 audio controls autoplay muted loop)');
    });
});
