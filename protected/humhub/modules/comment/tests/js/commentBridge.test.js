import { beforeEach, describe, expect, it, vi } from 'vitest';

await import('../../resources/js/humhub.comment.js');

const commentModule = globalThis.humhub.modules.comment;

// DOM fixture helper: build elements without HTML-string parsing (mirrors bridge.test.js).
const createTag = (tag, attributes = {}, parent = document.body) => {
    const el = document.createElement(tag);
    Object.entries(attributes).forEach(([name, value]) => el.setAttribute(name, value));
    parent.appendChild(el);
    return el;
};

describe('comment bridge (humhub.comment.js)', () => {
    beforeEach(() => {
        document.body.replaceChildren();
    });

    describe('toggleComment', () => {
        it('dispatches a bubbling humhub:comment:toggle on the resolved $target', () => {
            const island = createTag('comment-section', { id: 'comment_C42P' });
            const received = [];
            document.addEventListener('humhub:comment:toggle', (evt) => received.push(evt));

            commentModule.toggleComment({ $target: jQuery(island) });

            expect(received).toHaveLength(1);
            expect(received[0].target).toBe(island);
            expect(received[0].bubbles).toBe(true);
        });

        it('is a no-op when $target resolves to an empty jQuery set', () => {
            expect(() => commentModule.toggleComment({ $target: jQuery() })).not.toThrow();
        });
    });

    describe('showComments', () => {
        it('opens the global modal with a comment section island for the link\'s content', () => {
            const global = globalThis.humhubStubs.modal.global;
            const opened = { show: vi.fn() };
            global.set = vi.fn(() => opened);
            global.applyAdditions = vi.fn();
            const link = createTag('a', { 'data-content-id': '42', 'data-modal-title': 'Comments' });

            commentModule.showComments({ $trigger: jQuery(link) });

            expect(global.set).toHaveBeenCalledWith({
                header: 'Comments',
                body: '<comment-section content-id="42"></comment-section>',
            });
            expect(opened.show).toHaveBeenCalledTimes(1);
            expect(global.applyAdditions).toHaveBeenCalledTimes(1);
        });

        it('opens nothing for a link without a content', () => {
            const global = globalThis.humhubStubs.modal.global;
            global.set = vi.fn();

            commentModule.showComments({ $trigger: jQuery(createTag('a')) });

            expect(global.set).not.toHaveBeenCalled();
        });
    });

    describe('humhub:comment:countChanged bridge (bound once at module.init)', () => {
        const dispatchCountChanged = (island, total) => {
            island.dispatchEvent(new CustomEvent('humhub:comment:countChanged', {
                bubbles: true,
                detail: { contentId: 1, total },
            }));
        };

        // The link carries both texts (see CommentLink): `data-label` with the `{count}` placeholder and `data-label-zero`
        const createLabel = (controls, count) => {
            const label = createTag('span', {
                class: 'comment-label',
                'data-label': 'Comment ({count})',
                'data-label-zero': 'Comment',
                'data-count': String(count),
            }, controls);
            label.textContent = count > 0 ? 'Comment (' + count + ')' : 'Comment';
            return label;
        };

        it('updates the comment label inside the same .stream-entry-addons', () => {
            const addons = createTag('div', { class: 'stream-entry-addons' });
            const controls = createTag('div', { class: 'wall-entry-controls' }, addons);
            const label = createLabel(controls, 2);
            const island = createTag('comment-section', {}, addons);

            dispatchCountChanged(island, 3);

            expect(label.textContent).toBe('Comment (3)');
            expect(label.getAttribute('data-count')).toBe('3');
            expect(jQuery(label).data('count')).toBe(3);
        });

        it('shows the label without the counter once the total drops to zero', () => {
            const addons = createTag('div', { class: 'stream-entry-addons' });
            const controls = createTag('div', { class: 'wall-entry-controls' }, addons);
            const label = createLabel(controls, 1);
            const island = createTag('comment-section', {}, addons);

            dispatchCountChanged(island, 0);

            expect(label.textContent).toBe('Comment');
            expect(label.getAttribute('data-count')).toBe('0');
        });

        it('places the counter where the translated label has the placeholder', () => {
            const addons = createTag('div', { class: 'stream-entry-addons' });
            const controls = createTag('div', { class: 'wall-entry-controls' }, addons);
            const label = createTag('span', {
                class: 'comment-label',
                'data-label': '{count} Kommentare',
                'data-label-zero': 'Kommentieren',
            }, controls);
            const island = createTag('comment-section', {}, addons);

            dispatchCountChanged(island, 4);
            expect(label.textContent).toBe('4 Kommentare');

            dispatchCountChanged(island, 0);
            expect(label.textContent).toBe('Kommentieren');
        });

        it('does nothing when the island has no .stream-entry-addons ancestor', () => {
            const island = createTag('comment-section');

            expect(() => dispatchCountChanged(island, 3)).not.toThrow();
        });

        it('does nothing when the entry has no comment label', () => {
            const addons = createTag('div', { class: 'stream-entry-addons' });
            const island = createTag('comment-section', {}, addons);

            expect(() => dispatchCountChanged(island, 3)).not.toThrow();
        });

        it('does not double-bind the document listener across repeated module.init() calls', () => {
            // The harness already called module.init() once at registration time (mirroring
            // the real core), so the guard must already be in place - a second call must not
            // attach another listener.
            const spy = vi.spyOn(document, 'addEventListener');

            commentModule.init();
            commentModule.init();

            expect(spy).not.toHaveBeenCalled();
            spy.mockRestore();
        });
    });
});
