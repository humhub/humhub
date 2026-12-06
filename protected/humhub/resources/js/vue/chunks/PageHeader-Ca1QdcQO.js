/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i as i18n } from "./runtime-CIX9x5Lm.js";
import { _ as __hhComponent$1 } from "./HeaderActions-CzB0ZXh3.js";
import { resolveComponent, openBlock, createElementBlock, createElementVNode, createCommentVNode, createBlock, resolveDynamicComponent, withCtx, createTextVNode, toDisplayString, renderSlot } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
let uid = 0;
const _sfc_main = {
  name: "PageHeader",
  components: { HeaderActions: __hhComponent$1 },
  props: {
    title: { type: String, default: "" },
    titleTag: { type: String, default: "h1" },
    actions: { type: Array, default: () => [] },
    menu: { type: Array, default: () => [] },
    backUrl: { type: String, default: "" }
  },
  data() {
    return {
      titleId: `page-header-title-${++uid}`
    };
  },
  computed: {
    backLabel() {
      return i18n.t("base", "Back");
    }
  }
};
const _hoisted_1 = ["aria-labelledby"];
const _hoisted_2 = {
  key: 0,
  class: "page-header-bar"
};
const _hoisted_3 = ["href", "aria-label", "title"];
const _hoisted_4 = {
  key: 1,
  class: "page-header-body"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_HeaderActions = resolveComponent("HeaderActions");
  return openBlock(), createElementBlock("section", {
    class: "page-header",
    "aria-labelledby": $props.title ? $data.titleId : null
  }, [
    $props.title || $props.actions.length || $props.menu.length || _ctx.$slots.actions ? (openBlock(), createElementBlock("div", _hoisted_2, [
      $props.backUrl ? (openBlock(), createElementBlock("a", {
        key: 0,
        href: $props.backUrl,
        class: "page-header-back btn btn-ghost btn-icon-only",
        "aria-label": $options.backLabel,
        title: $options.backLabel
      }, [..._cache[0] || (_cache[0] = [
        createElementVNode(
          "i",
          {
            class: "ti ti-arrow-left",
            "aria-hidden": "true"
          },
          null,
          -1
          /* CACHED */
        )
      ])], 8, _hoisted_3)) : createCommentVNode("v-if", true),
      $props.title ? (openBlock(), createBlock(resolveDynamicComponent($props.titleTag), {
        key: 1,
        id: $data.titleId,
        class: "page-header-title"
      }, {
        default: withCtx(() => [
          createTextVNode(
            toDisplayString($props.title),
            1
            /* TEXT */
          )
        ]),
        _: 1
        /* STABLE */
      }, 8, ["id"])) : createCommentVNode("v-if", true),
      $props.actions.length || $props.menu.length || _ctx.$slots.actions ? (openBlock(), createBlock(_component_HeaderActions, {
        key: 2,
        actions: $props.actions,
        menu: $props.menu,
        "root-class": "page-header-actions"
      }, {
        default: withCtx(() => [
          renderSlot(_ctx.$slots, "actions")
        ]),
        _: 3
        /* FORWARDED */
      }, 8, ["actions", "menu"])) : createCommentVNode("v-if", true)
    ])) : createCommentVNode("v-if", true),
    _ctx.$slots.default ? (openBlock(), createElementBlock("div", _hoisted_4, [
      renderSlot(_ctx.$slots, "default")
    ])) : createCommentVNode("v-if", true)
  ], 8, _hoisted_1);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": ["dropdown-menu", "header-actions"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=PageHeader-Ca1QdcQO.js.map
