/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { openBlock, createElementBlock, Fragment, renderList, createElementVNode, normalizeClass, toDisplayString } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
let uid = 0;
const _sfc_main = {
  name: "ViewSwitch",
  props: {
    modelValue: { type: String, required: true },
    options: { type: Array, required: true },
    label: { type: String, default: null }
  },
  emits: ["update:modelValue"],
  data() {
    return {
      uid: `view-switch-${++uid}`
    };
  },
  methods: {
    choose(value) {
      if (value !== this.modelValue) {
        this.$emit("update:modelValue", value);
      }
    }
  }
};
const _hoisted_1 = ["aria-label"];
const _hoisted_2 = ["id", "name", "value", "checked", "onChange"];
const _hoisted_3 = ["for", "title"];
const _hoisted_4 = { class: "visually-hidden" };
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("div", {
    class: "btn-group view-switch",
    role: "group",
    "aria-label": $props.label
  }, [
    (openBlock(true), createElementBlock(
      Fragment,
      null,
      renderList($props.options, (option) => {
        return openBlock(), createElementBlock(
          Fragment,
          {
            key: option.value
          },
          [
            createElementVNode("input", {
              id: `${$data.uid}-${option.value}`,
              type: "radio",
              class: "btn-check",
              name: $data.uid,
              value: option.value,
              checked: option.value === $props.modelValue,
              autocomplete: "off",
              onChange: ($event) => $options.choose(option.value)
            }, null, 40, _hoisted_2),
            createElementVNode("label", {
              class: "btn btn-ghost btn-icon-only",
              for: `${$data.uid}-${option.value}`,
              title: option.label
            }, [
              createElementVNode(
                "i",
                {
                  class: normalizeClass("ti ti-" + option.icon),
                  "aria-hidden": "true"
                },
                null,
                2
                /* CLASS */
              ),
              createElementVNode(
                "span",
                _hoisted_4,
                toDisplayString(option.label),
                1
                /* TEXT */
              )
            ], 8, _hoisted_3)
          ],
          64
          /* STABLE_FRAGMENT */
        );
      }),
      128
      /* KEYED_FRAGMENT */
    ))
  ], 8, _hoisted_1);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": [], "uses": [] };
export {
  __hhComponent as default
};
//# sourceMappingURL=ViewSwitch-Bm2YeAL-.js.map
