/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { _ as __hhComponent$1 } from "./HeaderActions-CzB0ZXh3.js";
import { resolveComponent, openBlock, createBlock, resolveDynamicComponent, withCtx, createElementBlock, createTextVNode, toDisplayString, createCommentVNode, renderSlot, createElementVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
let uid = 0;
const _sfc_main = {
  name: "ContentCard",
  components: { HeaderActions: __hhComponent$1 },
  props: {
    title: { type: String, default: "" },
    titleTag: { type: String, default: "h2" },
    description: { type: String, default: "" },
    actions: { type: Array, default: () => [] },
    menu: { type: Array, default: () => [] }
  },
  data() {
    return {
      titleId: `card-title-${++uid}`
    };
  },
  methods: {
    // A method, not a computed: `$slots` is not reactive, so a computed would keep the answer
    // of the first render and miss a header slot the parent passes later.
    hasHeader() {
      return !!(this.title || this.actions.length || this.menu.length || this.$slots.header || this.$slots.actions);
    }
  }
};
const _hoisted_1 = {
  key: 0,
  class: "card-header"
};
const _hoisted_2 = {
  key: 0,
  class: "card-heading"
};
const _hoisted_3 = {
  key: 0,
  class: "card-subtitle"
};
const _hoisted_4 = { class: "card-body" };
const _hoisted_5 = {
  key: 1,
  class: "card-footer"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_HeaderActions = resolveComponent("HeaderActions");
  return openBlock(), createBlock(resolveDynamicComponent($props.title ? "section" : "div"), {
    class: "card content-card",
    "aria-labelledby": $props.title ? $data.titleId : null
  }, {
    default: withCtx(() => [
      $options.hasHeader() ? (openBlock(), createElementBlock("div", _hoisted_1, [
        $props.title ? (openBlock(), createElementBlock("div", _hoisted_2, [
          (openBlock(), createBlock(resolveDynamicComponent($props.titleTag), {
            id: $data.titleId,
            class: "card-title"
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
          }, 8, ["id"])),
          $props.description ? (openBlock(), createElementBlock(
            "p",
            _hoisted_3,
            toDisplayString($props.description),
            1
            /* TEXT */
          )) : createCommentVNode("v-if", true)
        ])) : createCommentVNode("v-if", true),
        renderSlot(_ctx.$slots, "header"),
        $props.actions.length || $props.menu.length || _ctx.$slots.actions ? (openBlock(), createBlock(_component_HeaderActions, {
          key: 1,
          actions: $props.actions,
          menu: $props.menu,
          "root-class": "card-header-actions",
          "tool-variant": "ghost"
        }, {
          default: withCtx(() => [
            renderSlot(_ctx.$slots, "actions")
          ]),
          _: 3
          /* FORWARDED */
        }, 8, ["actions", "menu"])) : createCommentVNode("v-if", true)
      ])) : createCommentVNode("v-if", true),
      createElementVNode("div", _hoisted_4, [
        renderSlot(_ctx.$slots, "default")
      ]),
      _ctx.$slots.footer ? (openBlock(), createElementBlock("div", _hoisted_5, [
        renderSlot(_ctx.$slots, "footer")
      ])) : createCommentVNode("v-if", true)
    ]),
    _: 3
    /* FORWARDED */
  }, 8, ["aria-labelledby"]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": ["dropdown-menu", "header-actions"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=ContentCard-D6v-pTyt.js.map
