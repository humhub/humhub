/**
 * The platform-wide name of a Vue component and its tag (`LikeButton` -> `<like-button>`). An `.mjs` without imports,
 * so that the build (vue.build.mjs) loads it in Node too. The other copies, humhub\widgets\VueComponent::toAttributeName() and the
 * richtext bridge, are pinned to it by protected/humhub/tests/js/support/vueTagNames.json.
 */

// PascalCase; its tag form must contain a dash, as the name of a custom element (LikeButton -> like-button)
export const NAME_PATTERN = /^[A-Z][A-Za-z0-9]*$/;

export const toTagName = (name) => name
    // likeButton -> like-Button
    .replace(/([a-z0-9])([A-Z])/g, '$1-$2')
    // PDFViewer -> PDF-Viewer
    .replace(/([A-Z])([A-Z][a-z])/g, '$1-$2')
    .toLowerCase();

export const isValidName = (name) => typeof name === 'string' && NAME_PATTERN.test(name) && toTagName(name).includes('-');
