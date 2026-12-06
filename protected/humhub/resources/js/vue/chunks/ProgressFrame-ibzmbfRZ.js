/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { openBlock, createElementBlock, normalizeClass, createElementVNode, normalizeStyle } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const _sfc_main = {
  name: "ProgressFrame",
  props: {
    value: { type: Number, default: 0 },
    label: { type: String, default: null },
    indeterminate: { type: Boolean, default: false }
  },
  computed: {
    clamped() {
      return Math.min(100, Math.max(0, Math.round(this.value)));
    }
  }
};
const _hoisted_1 = ["aria-valuenow", "aria-label"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("svg", {
    class: normalizeClass(["progress-frame", { "is-indeterminate": $props.indeterminate }]),
    role: "progressbar",
    "aria-valuemin": "0",
    "aria-valuemax": "100",
    "aria-valuenow": $props.indeterminate ? null : $options.clamped,
    "aria-label": $props.label
  }, [
    _cache[0] || (_cache[0] = createElementVNode(
      "rect",
      {
        class: "progress-frame-track",
        width: "100%",
        height: "100%",
        rx: "6",
        pathLength: "100"
      },
      null,
      -1
      /* CACHED */
    )),
    createElementVNode(
      "rect",
      {
        class: "progress-frame-bar",
        width: "100%",
        height: "100%",
        rx: "6",
        pathLength: "100",
        style: normalizeStyle($props.indeterminate ? null : { strokeDashoffset: 100 - $options.clamped })
      },
      null,
      4
      /* STYLE */
    )
  ], 10, _hoisted_1);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": [], "uses": [] };
export {
  __hhComponent as default
};
//# sourceMappingURL=ProgressFrame-ibzmbfRZ.js.map
