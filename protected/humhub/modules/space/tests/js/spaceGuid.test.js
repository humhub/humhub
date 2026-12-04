import { afterEach, describe, expect, it } from 'vitest';

/**
 * `space.guid()` is the guid of the Space the page shows: the one a Space page passes to `space.setSpace()` on a
 * pjax request (see `space\behaviors\SpaceController`), after a full page load the one of the current content
 * container (`content.container` config, see `ContentContainerController`), and none outside of a Space.
 */

await import('../../../content/resources/js/humhub.content.container.js');
await import('../../resources/js/humhub.space.js');

const space = globalThis.humhub.modules.space;
const containerConfig = globalThis.humhub.modules['content.container'].config;

const SPACE_LAYOUT = '<div class="space-layout-container"></div>';

afterEach(() => {
    document.body.innerHTML = '';
    containerConfig.guid = null;
    space.init();
});

describe('space.guid()', () => {
    it('is null when no Space is set', () => {
        expect(space.guid()).toBeNull();
    });

    it('is the guid of the Space given to setSpace()', () => {
        space.setSpace({ guid: 'space-1', image: '<img>' });
        expect(space.guid()).toBe('space-1');

        space.setSpace({ guid: 'space-2', image: '<img>' }, true);
        expect(space.guid()).toBe('space-2');
    });

    it('keeps the Space on a page load inside a Space and drops it outside', () => {
        document.body.innerHTML = SPACE_LAYOUT;
        space.setSpace({ guid: 'space-1', image: '<img>' });
        space.init(true);
        expect(space.guid()).toBe('space-1');

        document.body.innerHTML = '';
        space.init(true);
        expect(space.guid()).toBeNull();
    });

    it('is the guid of the content container after a full load of a Space page, where setSpace() does not run', () => {
        document.body.innerHTML = SPACE_LAYOUT;
        containerConfig.guid = 'space-1';
        space.init();

        expect(space.guid()).toBe('space-1');
    });

    it('is null on a profile, where the content container is a user', () => {
        document.body.innerHTML = '<div class="profile-layout-container"></div>';
        containerConfig.guid = 'user-1';
        space.init();

        expect(space.guid()).toBeNull();
    });

    it('prefers the Space given to setSpace() over the content container', () => {
        document.body.innerHTML = SPACE_LAYOUT;
        containerConfig.guid = 'space-1';
        space.setSpace({ guid: 'space-2', image: '<img>' }, true);

        expect(space.guid()).toBe('space-2');
    });

    it('is null again after leaving the Space, also while the config still holds a container', () => {
        document.body.innerHTML = SPACE_LAYOUT;
        containerConfig.guid = 'space-1';
        space.setSpace({ guid: 'space-1', image: '<img>' }, true);
        expect(space.guid()).toBe('space-1');

        document.body.innerHTML = '';
        space.init(true);
        expect(space.guid()).toBeNull();
    });
});
