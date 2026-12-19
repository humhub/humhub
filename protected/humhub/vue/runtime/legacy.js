/**
 * The runtime's access to the legacy `humhub.module()` world (humhub.core.js), resolved per call.
 *
 * The runtime is an ES module: it runs after the page is parsed, when every legacy module of the page is registered.
 * They are initialised (their `init()` has run, they have their logger) only from `humhub:ready` on: see `ready()`.
 */
export const legacy = (id) => window.humhub.require(id);

export const jQuery = () => window.jQuery;

// The pjax navigation under way: the promise islands wait for, and what resolves it (null once its `humhub:ready` came)
let navigation = null;
let finish = null;

/**
 * Resolves once the legacy modules of the first page are initialised (`humhub:ready`). During a pjax navigation, once
 * it is done: see `watchNavigations()`.
 */
export const ready = () => (window.humhub.initialized
    ? (navigation || Promise.resolve())
    : new Promise((resolve) => {
        jQuery()(document).one('humhub:ready', () => resolve());
    }));

/**
 * Islands of a pjax navigation's content mount as those of the first page: once its legacy modules are initialised
 * again (its `humhub:ready`) and the module scripts it brought are evaluated, e.g. the bundle of a module whose picker
 * source an island uses. jQuery runs such a script through a copy with the same URL, so `import()` of it resolves once
 * that copy is evaluated.
 */
export const watchNavigations = () => {
    jQuery()(document).on('pjax:send', () => {
        if (!finish) {
            navigation = new Promise((resolve) => {
                finish = resolve;
            });
        }
    }).on('humhub:ready', (event, isPjax) => {
        if (!isPjax || !finish) {
            return;
        }

        const resolve = finish;
        const current = navigation;
        finish = null;

        const scripts = Array.from(document.querySelectorAll('body script[type="module"][src]'));
        // A script that fails reports it itself
        Promise.all(scripts.map((script) => import(/* @vite-ignore */ script.src).catch(() => null))).then(() => {
            if (navigation === current) {
                navigation = null;
            }
            resolve();
        });
    });
};
