/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i as i18n } from "./runtime-CIX9x5Lm.js";
import { _ as __hhComponent$1 } from "./DropdownMenu-Wn35iHl5.js";
import { resolveComponent, openBlock, createBlock, Transition, withCtx, createElementVNode, createCommentVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const _sfc_main = {
  name: "SelectionMenu",
  components: { DropdownMenu: __hhComponent$1 },
  props: {
    count: { type: Number, required: true },
    menuId: { type: String, required: true },
    entries: { type: Array, default: () => [] },
    context: { type: Object, default: () => ({}) }
  },
  computed: {
    toggleLabel() {
      return i18n.t("base", "Actions for {count} selected", { count: this.count });
    }
  }
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_DropdownMenu = resolveComponent("DropdownMenu");
  return openBlock(), createBlock(Transition, { name: "selection-menu" }, {
    default: withCtx(() => [
      $props.count > 0 ? (openBlock(), createBlock(_component_DropdownMenu, {
        key: 0,
        "root-class": "nav selection-menu",
        "toggle-class": "btn btn-ghost btn-icon-only selection-menu-toggle",
        "toggle-aria-label": $options.toggleLabel,
        "toggle-title": $options.toggleLabel,
        "menu-id": $props.menuId,
        entries: $props.entries,
        context: $props.context
      }, {
        toggle: withCtx(() => [..._cache[0] || (_cache[0] = [
          createElementVNode(
            "i",
            {
              class: "ti ti-dots-vertical",
              "aria-hidden": "true"
            },
            null,
            -1
            /* CACHED */
          )
        ])]),
        _: 1
        /* STABLE */
      }, 8, ["toggle-aria-label", "toggle-title", "menu-id", "entries", "context"])) : createCommentVNode("v-if", true)
    ]),
    _: 1
    /* STABLE */
  });
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": ["dropdown-menu"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=SelectionMenu-DD0q40Ge.js.map
