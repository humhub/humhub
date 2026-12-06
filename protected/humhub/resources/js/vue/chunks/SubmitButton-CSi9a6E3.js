/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { s as status, i as i18n } from "./runtime-CIX9x5Lm.js";
import { F as FORM_CONTEXT_KEY } from "./formContext-BVYe76sz.js";
import { openBlock, createElementBlock, normalizeClass, createElementVNode, toDisplayString, renderSlot } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const _sfc_main = {
  inject: {
    humhubForm: { from: FORM_CONTEXT_KEY, default: null }
  },
  props: {
    disabled: { type: Boolean, default: false },
    loader: { type: Boolean, default: true },
    waiting: { type: String, default: null }
  },
  computed: {
    formBusy() {
      return this.humhubForm ? this.humhubForm.busy.value : false;
    },
    isDisabled() {
      return this.disabled || this.formBusy;
    },
    showLoader() {
      return this.loader && this.formBusy;
    },
    loadingText() {
      return i18n.t("base", "Loading...");
    }
  },
  methods: {
    // Before the caller's own `@click` (merged after this one, which it stops)
    onClick(event) {
      if (this.waiting) {
        event.preventDefault();
        event.stopImmediatePropagation();
        status("info", this.waiting);
      }
    }
  }
};
const _hoisted_1 = ["disabled", "aria-disabled"];
const _hoisted_2 = {
  key: 0,
  class: "hh-loader text-center"
};
const _hoisted_3 = {
  role: "status",
  class: "visually-hidden"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("button", {
    type: "submit",
    disabled: $options.isDisabled,
    class: normalizeClass({ disabled: !!$props.waiting }),
    "aria-disabled": $props.waiting ? "true" : null,
    onClick: _cache[0] || (_cache[0] = (...args) => $options.onClick && $options.onClick(...args))
  }, [
    $options.showLoader ? (openBlock(), createElementBlock("span", _hoisted_2, [
      _cache[1] || (_cache[1] = createElementVNode(
        "span",
        {
          class: "spinner-border spinner-border-sm",
          "aria-hidden": "true"
        },
        null,
        -1
        /* CACHED */
      )),
      createElementVNode(
        "span",
        _hoisted_3,
        toDisplayString($options.loadingText),
        1
        /* TEXT */
      )
    ])) : renderSlot(_ctx.$slots, "default", {}, void 0, void 0, 1)
  ], 10, _hoisted_1);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": [] };
export {
  __hhComponent as default
};
//# sourceMappingURL=SubmitButton-CSi9a6E3.js.map
