import { describe, expect, it } from 'vitest';

// jQuery plugin of the page (imagesloaded); jsdom loads no images
globalThis.jQuery.fn.imagesLoaded = function (callback) {
    callback();
    return this;
};

await import('../../resources/js/humhub/humhub.ui.showMore.js');

const showMore = globalThis.humhub.modules['ui.showMore'];

const createCollapseContent = (attributes) => {
    const $content = globalThis.jQuery('<div data-ui-show-more>').attr(attributes);
    globalThis.jQuery('<div>').append($content).appendTo(document.body);
    $content.after(globalThis.jQuery(showMore.templates.showMore));

    const content = new showMore.CollapseContent($content);
    // jsdom lays nothing out, so the content never exceeds the height that would add the button
    content.$collapseButton = $content.siblings('.showMore');
    content.$gradient = $content.siblings('.showMoreGradient');

    return content;
};

describe('ui.showMore', () => {
    it('shows the read more and read less texts as text', () => {
        const content = createCollapseContent({
            'data-read-more-text': '<img src="x" onerror="alert(1)">',
            'data-read-less-text': '<b>Less</b>',
        });

        content.collapse();
        expect(content.$collapseButton.find('img')).toHaveLength(0);
        expect(content.$collapseButton.find('i.ti-arrow-down')).toHaveLength(1);
        expect(content.$collapseButton.text()).toBe(' <img src="x" onerror="alert(1)">');

        content.expand();
        expect(content.$collapseButton.find('b')).toHaveLength(0);
        expect(content.$collapseButton.find('i.ti-arrow-up')).toHaveLength(1);
        expect(content.$collapseButton.text()).toBe(' <b>Less</b>');
    });

    it('shows the default texts', () => {
        const content = createCollapseContent({});

        content.collapse();
        expect(content.$collapseButton.text()).toBe(' Read more');

        content.expand();
        expect(content.$collapseButton.text()).toBe(' Collapse');
    });
});
