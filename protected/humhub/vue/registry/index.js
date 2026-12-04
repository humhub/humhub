/**
 * What modules registered through `@humhub/vue` (`registerSlotComponent()`, `registerMenuEntry()`,
 * `registerFilterType()`, `registerPickerSource()`, `registerPickerImage()`), for the core components that render
 * it. These getters are not part of `@humhub/vue`: a module registers, the core components read. They are those of
 * humhub.vueInternal.registry.js, a part of the `vue` module loaded before it (see humhub.vue.js); resolved per
 * call, as `@humhub/vue` is.
 */
const registry = () => window.humhub.modules.vueInternal.registry;

export const getSlotComponents = (...args) => registry().getSlotComponents(...args);
export const getMenuEntries = (...args) => registry().getMenuEntries(...args);
export const getFilterType = (...args) => registry().getFilterType(...args);
export const getPickerSource = (...args) => registry().getPickerSource(...args);
export const getPickerImage = (...args) => registry().getPickerImage(...args);
