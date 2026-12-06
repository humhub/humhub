/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { f as fieldMixin } from "./fieldMixin-CmkOwleu.js";
import { openBlock, createElementBlock, normalizeClass, createElementVNode, withDirectives, vModelCheckbox, toDisplayString, createCommentVNode, Fragment, renderList } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const _sfc_main = {
  mixins: [fieldMixin],
  props: {
    modelValue: { type: Boolean, default: false }
  },
  emits: ["update:modelValue"],
  computed: {
    internalValue: {
      get() {
        return this.modelValue;
      },
      set(value) {
        if (this.refuseWhileDisabled()) {
          return;
        }
        this.$emit("update:modelValue", value);
        this.clearOwnError();
      }
    }
  },
  methods: {
    // A disabled checkbox keeps its state: the cancelled click neither toggles it nor fires `change`
    onClick(event) {
      if (this.isDisabled) {
        event.preventDefault();
      }
    },
    focus() {
      if (this.$refs.input) {
        this.$refs.input.focus();
      }
    }
  }
};
const _hoisted_1 = { class: "form-check" };
const _hoisted_2 = ["id", "name", "aria-disabled", "aria-required", "aria-invalid", "aria-describedby"];
const _hoisted_3 = ["for"];
const _hoisted_4 = ["id"];
const _hoisted_5 = ["id"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "div",
    {
      class: normalizeClass(["mb-3", [`field-${_ctx.fieldId}`, { required: _ctx.required }]])
    },
    [
      createElementVNode("div", _hoisted_1, [
        withDirectives(createElementVNode("input", {
          ref: "input",
          id: _ctx.fieldId,
          name: _ctx.fieldName,
          type: "checkbox",
          class: normalizeClass(["form-check-input", { "is-invalid": _ctx.hasError }]),
          value: "1",
          "aria-disabled": _ctx.isDisabled ? "true" : null,
          "aria-required": _ctx.required ? "true" : null,
          "aria-invalid": _ctx.hasError ? "true" : null,
          "aria-describedby": _ctx.describedBy,
          "onUpdate:modelValue": _cache[0] || (_cache[0] = ($event) => $options.internalValue = $event),
          onClick: _cache[1] || (_cache[1] = (...args) => $options.onClick && $options.onClick(...args))
        }, null, 10, _hoisted_2), [
          [vModelCheckbox, $options.internalValue]
        ]),
        _ctx.label ? (openBlock(), createElementBlock("label", {
          key: 0,
          for: _ctx.fieldId,
          class: "form-check-label"
        }, toDisplayString(_ctx.label), 9, _hoisted_3)) : createCommentVNode("v-if", true),
        _ctx.hasError ? (openBlock(), createElementBlock("div", {
          key: 1,
          id: _ctx.errorId,
          class: "invalid-feedback"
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
        ], 8, _hoisted_4)) : createCommentVNode("v-if", true),
        _ctx.hint ? (openBlock(), createElementBlock("div", {
          key: 2,
          id: _ctx.hintId,
          class: "form-text text-muted"
        }, toDisplayString(_ctx.hint), 9, _hoisted_5)) : createCommentVNode("v-if", true)
      ])
    ],
    2
    /* CLASS */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": [], "uses": [] };
export {
  __hhComponent as default
};
//# sourceMappingURL=CheckboxField-BD-nAUuU.js.map
