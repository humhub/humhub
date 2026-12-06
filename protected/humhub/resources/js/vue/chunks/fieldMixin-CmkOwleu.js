/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { F as FORM_CONTEXT_KEY, t as toInputId } from "./formContext-BVYe76sz.js";
const fieldMixin = {
  inject: {
    humhubForm: { from: FORM_CONTEXT_KEY, default: null }
  },
  props: {
    attribute: { type: String, required: true },
    label: { type: String, default: null },
    hint: { type: String, default: null },
    placeholder: { type: String, default: null },
    // Visual marker only (a "required" wrapper class + aria-required on the
    // input) — see each field's own docblock. Validation stays server-side (Yii
    // model rules are the single source of truth); this prop never blocks
    // submission client-side.
    required: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false }
  },
  computed: {
    formModelName() {
      return this.humhubForm ? this.humhubForm.modelName.value : "";
    },
    formErrors() {
      return this.humhubForm ? this.humhubForm.errors.value : {};
    },
    formBusy() {
      return this.humhubForm ? this.humhubForm.busy.value : false;
    },
    fieldName() {
      return this.formModelName ? `${this.formModelName}[${this.attribute}]` : this.attribute;
    },
    fieldId() {
      return toInputId(this.fieldName);
    },
    hintId() {
      return this.hint ? `${this.fieldId}-hint` : null;
    },
    errorId() {
      return this.hasError ? `${this.fieldId}-error` : null;
    },
    describedBy() {
      return [this.hintId, this.errorId].filter(Boolean).join(" ") || null;
    },
    errorMessages() {
      const messages = this.formErrors[this.attribute];
      return Array.isArray(messages) ? messages : [];
    },
    hasError() {
      return this.errorMessages.length > 0;
    },
    isDisabled() {
      return this.disabled || this.formBusy;
    }
  },
  methods: {
    refuseWhileDisabled() {
      if (!this.isDisabled) {
        return false;
      }
      const input = this.$refs.input;
      if (input?.type === "checkbox") {
        input.checked = !!this.modelValue;
      } else if (input) {
        input.value = this.modelValue ?? "";
      }
      return true;
    },
    clearOwnError() {
      if (this.hasError && this.humhubForm) {
        this.humhubForm.clearError(this.attribute);
      }
    }
  },
  mounted() {
    if (this.humhubForm) {
      this.humhubForm.registerField(this.attribute, this);
    }
  },
  beforeUnmount() {
    if (this.humhubForm) {
      this.humhubForm.unregisterField(this.attribute, this);
    }
  }
};
export {
  fieldMixin as f
};
//# sourceMappingURL=fieldMixin-CmkOwleu.js.map
