/**
 * The log of the `vue` module (`humhub.modules.vue.log`), resolved per call.
 */
const target = () => window.humhub.modules.vue.log;

export const log = {
    error: (...args) => target().error(...args),
    warn: (...args) => target().warn(...args),
    info: (...args) => target().info(...args),
    debug: (...args) => target().debug(...args),
};
