/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { openBlock, createElementBlock, withModifiers, createElementVNode, Fragment, renderList, toDisplayString, createCommentVNode, renderSlot, computed } from "vue";
import { F as FORM_CONTEXT_KEY } from "./formContext-BVYe76sz.js";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const _sfc_main = {
  props: {
    modelName: { type: String, default: "" },
    busy: { type: Boolean, default: false }
  },
  emits: ["submit"],
  data() {
    return {
      // Mutated in place, never reassigned — see the class docblock's
      // "Reactivity note" section.
      errors: {}
    };
  },
  provide() {
    return {
      [FORM_CONTEXT_KEY]: {
        modelName: computed(() => this.modelName),
        busy: computed(() => this.busy),
        errors: computed(() => this.errors),
        clearError: this.clearError,
        registerField: this.registerField,
        unregisterField: this.unregisterField
      }
    };
  },
  created() {
    this._fields = [];
  },
  computed: {
    // Messages for attributes that currently have an error but no registered field to
    // show it on — see the class docblock's "Form-level fallback for unowned errors"
    // section. Excludes every attribute `this._fields` (registerField()/unregisterField(),
    // see `form/fieldMixin.js`) knows about, so a field's own inline `invalid-feedback`
    // never gets a duplicate here.
    unownedErrorMessages() {
      const ownedAttributes = new Set(this._fields.map((field) => field.attribute));
      const messages = [];
      Object.keys(this.errors).forEach((attribute) => {
        if (ownedAttributes.has(attribute)) {
          return;
        }
        const attributeMessages = this.errors[attribute];
        if (Array.isArray(attributeMessages)) {
          messages.push(...attributeMessages);
        }
      });
      return messages;
    }
  },
  methods: {
    onSubmit() {
      this.$emit("submit");
    },
    setErrors(payload) {
      const source = payload || {};
      let unwrapped = source;
      if (source.errors && typeof source.errors === "object") {
        unwrapped = source.errors;
      } else if (source.error && source.error.errors && typeof source.error.errors === "object") {
        unwrapped = source.error.errors;
      }
      this.clearErrors();
      if (!unwrapped || typeof unwrapped !== "object" || Array.isArray(unwrapped)) {
        return;
      }
      Object.assign(this.errors, unwrapped);
    },
    clearErrors() {
      Object.keys(this.errors).forEach((attribute) => {
        delete this.errors[attribute];
      });
    },
    clearError(attribute) {
      if (Object.prototype.hasOwnProperty.call(this.errors, attribute)) {
        delete this.errors[attribute];
      }
    },
    registerField(attribute, instance) {
      this._fields.push({ attribute, instance });
    },
    unregisterField(attribute, instance) {
      const index = this._fields.findIndex((entry) => entry.instance === instance);
      if (index !== -1) {
        this._fields.splice(index, 1);
      }
    },
    /**
     * Focuses this form's first focusable field — what a form opened in a dialog wants on
     * the modal's `opened`, so the user can start typing without reaching for the mouse.
     *
     * Fields register on mount, so "first" is the first one in the template, which is the
     * first one the user sees. A field without a `focus()` method is skipped rather than
     * ending the search.
     */
    focusFirstField() {
      const entry = this._fields.find((field) => typeof field.instance.focus === "function");
      if (entry) {
        entry.instance.focus();
      }
    },
    focusFirstError() {
      const entry = this._fields.find((field) => {
        const messages = this.errors[field.attribute];
        return Array.isArray(messages) && messages.length > 0;
      });
      if (entry && typeof entry.instance.focus === "function") {
        entry.instance.focus();
      }
    }
  }
};
const _hoisted_1 = {
  key: 0,
  class: "alert alert-danger error-summary"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "form",
    {
      onSubmit: _cache[0] || (_cache[0] = withModifiers((...args) => $options.onSubmit && $options.onSubmit(...args), ["prevent"]))
    },
    [
      $options.unownedErrorMessages.length ? (openBlock(), createElementBlock("div", _hoisted_1, [
        createElementVNode("ul", null, [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.unownedErrorMessages, (message, index) => {
              return openBlock(), createElementBlock(
                "li",
                { key: index },
                toDisplayString(message),
                1
                /* TEXT */
              );
            }),
            128
            /* KEYED_FRAGMENT */
          ))
        ])
      ])) : createCommentVNode("v-if", true),
      renderSlot(_ctx.$slots, "default")
    ],
    32
    /* NEED_HYDRATION */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": [], "uses": [] };
export {
  __hhComponent as default
};
//# sourceMappingURL=HumHubForm-Cp2XdAKc.js.map
