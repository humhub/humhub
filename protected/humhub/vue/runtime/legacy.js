/**
 * The runtime's access to the legacy `humhub.module()` world (humhub.core.js), resolved per call.
 *
 * The runtime is an ES module: it runs after the page is parsed, when every legacy module of the page is there.
 */
export const legacy = (id) => window.humhub.require(id);

export const jQuery = () => window.jQuery;
