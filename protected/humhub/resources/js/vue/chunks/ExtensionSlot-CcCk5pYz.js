/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { openBlock, createElementBlock, Fragment, renderList, createBlock, resolveDynamicComponent, mergeProps, readonly } from "vue";
import { d as getSlotComponents, f as isRegistered } from "./runtime-CIX9x5Lm.js";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const _sfc_main = {
  name: "ExtensionSlot",
  props: {
    name: { type: String, required: true },
    context: { type: Object, default: () => ({}) }
  },
  computed: {
    readonlyContext() {
      return readonly(this.context);
    },
    visibleEntries() {
      return getSlotComponents(this.name).filter((entry) => isRegistered(entry.component));
    }
  }
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(true), createElementBlock(
    Fragment,
    null,
    renderList($options.visibleEntries, (entry) => {
      return openBlock(), createBlock(
        resolveDynamicComponent(entry.component),
        mergeProps({
          key: entry.id
        }, { ref_for: true }, $options.readonlyContext),
        null,
        16
        /* FULL_PROPS */
      );
    }),
    128
    /* KEYED_FRAGMENT */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": [], "uses": [] };
export {
  __hhComponent as default
};
//# sourceMappingURL=ExtensionSlot-CcCk5pYz.js.map
