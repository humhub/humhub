/**
 * The runtime's access to the legacy `humhub.module()` world (humhub.core.js), resolved per call.
 *
 * The runtime is an ES module: it runs after the page is parsed, when every legacy module of the page is registered.
 * They are initialised (their `init()` has run, they have their logger) only from `humhub:ready` on: see `ready()`.
 */
export const legacy = (id) => window.humhub.require(id);

export const jQuery = () => window.jQuery;

/**
 * Resolves once the legacy modules of the first page are initialised (`humhub:ready`).
 */
export const ready = () => (window.humhub.initialized
    ? Promise.resolve()
    : new Promise((resolve) => {
        jQuery()(document).one('humhub:ready', () => resolve());
    }));
