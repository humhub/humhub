/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { f as fieldMixin } from "./fieldMixin-CmkOwleu.js";
import __hhComponent$1 from "./PickerInput-D_4VFRSv.js";
import { resolveComponent, openBlock, createElementBlock, normalizeClass, toDisplayString, createCommentVNode, createVNode, mergeProps, Fragment, renderList } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const _sfc_main = {
  name: "PickerField",
  components: { PickerInput: __hhComponent$1 },
  mixins: [fieldMixin],
  inheritAttrs: false,
  props: {
    modelValue: { type: [String, Number, Array], default: "" }
  },
  emits: ["update:modelValue"],
  methods: {
    onUpdate(value) {
      this.clearOwnError();
      this.$emit("update:modelValue", value);
    },
    focus() {
      this.$refs.picker?.$refs.input?.focus();
    }
  }
};
const _hoisted_1 = ["for"];
const _hoisted_2 = ["id"];
const _hoisted_3 = ["id"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_PickerInput = resolveComponent("PickerInput");
  return openBlock(), createElementBlock(
    "div",
    {
      class: normalizeClass(["mb-3", [`field-${_ctx.fieldId}`, { required: _ctx.required }]])
    },
    [
      _ctx.label ? (openBlock(), createElementBlock("label", {
        key: 0,
        for: _ctx.fieldId,
        class: "form-label"
      }, toDisplayString(_ctx.label), 9, _hoisted_1)) : createCommentVNode("v-if", true),
      createVNode(_component_PickerInput, mergeProps({ ref: "picker" }, _ctx.$attrs, {
        id: _ctx.fieldId,
        name: _ctx.fieldName,
        label: _ctx.label || "",
        placeholder: _ctx.placeholder || "",
        required: _ctx.required,
        disabled: _ctx.isDisabled,
        invalid: _ctx.hasError,
        "described-by": _ctx.describedBy,
        "model-value": $props.modelValue,
        "onUpdate:modelValue": $options.onUpdate
      }), null, 16, ["id", "name", "label", "placeholder", "required", "disabled", "invalid", "described-by", "model-value", "onUpdate:modelValue"]),
      _ctx.hint ? (openBlock(), createElementBlock("div", {
        key: 1,
        id: _ctx.hintId,
        class: "form-text text-muted"
      }, toDisplayString(_ctx.hint), 9, _hoisted_2)) : createCommentVNode("v-if", true),
      _ctx.hasError ? (openBlock(), createElementBlock("div", {
        key: 2,
        id: _ctx.errorId,
        class: "invalid-feedback d-block"
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList(_ctx.errorMessages, (message, index) => {
            return openBlock(), createElementBlock(
              "div",
              { key: index },
              toDisplayString(message),
              1
              /* TEXT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ], 8, _hoisted_3)) : createCommentVNode("v-if", true)
    ],
    2
    /* CLASS */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": ["picker-image", "picker-input"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=PickerField-Bp-m5e0t.js.map
