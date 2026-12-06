/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { a as log } from "./runtime-CIX9x5Lm.js";
import { openBlock, createElementBlock, createElementVNode, normalizeClass } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const HEX = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i;
const normalizeHex = (value) => {
  const text = String(value ?? "").trim();
  if (!HEX.test(text)) {
    return null;
  }
  const hex = text.slice(1).toLowerCase();
  return `#${hex.length === 3 ? hex.split("").map((char) => char + char).join("") : hex}`;
};
const _sfc_main = {
  name: "ColorInput",
  props: {
    // Native mode: the id of the text input to mount over
    inputId: { type: String, default: null },
    modelValue: { type: String, default: "" },
    name: { type: String, default: null },
    id: { type: String, default: null },
    label: { type: String, default: null },
    placeholder: { type: String, default: "#rrggbb" },
    disabled: { type: Boolean, default: false },
    invalid: { type: Boolean, default: false },
    describedBy: { type: String, default: null }
  },
  emits: ["update:modelValue", "change"],
  data() {
    return {
      text: "",
      swatch: "#000000",
      nativeDisabled: false,
      nativeInvalid: false,
      nativeDescribedBy: null,
      nativeLabel: null,
      writing: false
    };
  },
  computed: {
    isNative() {
      return !!this.inputId;
    },
    isDisabled() {
      return this.disabled || this.nativeDisabled;
    },
    isInvalid() {
      return this.invalid || this.nativeInvalid;
    },
    isDescribedBy() {
      return this.describedBy || this.nativeDescribedBy || null;
    },
    textId() {
      return this.isNative ? `${this.inputId}-hex` : this.id;
    },
    textName() {
      return this.isNative ? null : this.name;
    },
    textLabel() {
      return this.isNative ? this.nativeLabel : this.label;
    },
    swatchLabel() {
      return this.textLabel;
    }
  },
  watch: {
    modelValue(value) {
      if (!this.isNative) {
        this.setText(value);
      }
    }
  },
  created() {
    if (this.isNative) {
      this.initNative();
    } else {
      this.setText(normalizeHex(this.modelValue) ?? this.modelValue);
    }
  },
  mounted() {
    this.mountNative();
  },
  beforeUnmount() {
    this.unmountNative();
  },
  methods: {
    setText(value) {
      this.text = String(value ?? "");
      const hex = normalizeHex(this.text);
      if (hex) {
        this.swatch = hex;
      }
    },
    // A click into the text field opens the picker too, a click within the focused field only moves the caret;
    // focusing it with the keyboard opens nothing. `showPicker()` needs the click's activation
    onTextMousedown(event) {
      this.textWasFocused = document.activeElement === event.target;
    },
    onTextClick() {
      if (!this.textWasFocused) {
        this.openPicker();
      }
    },
    openPicker() {
      const swatch = this.$refs.swatch;
      if (!swatch || this.isDisabled || typeof swatch.showPicker !== "function") {
        return;
      }
      try {
        swatch.showPicker();
      } catch (e) {
      }
    },
    onType(event) {
      this.setText(event.target.value);
      this.write(false);
    },
    onPick(event) {
      this.setText(event.target.value);
      this.write(false);
    },
    onCommit() {
      const hex = normalizeHex(this.text);
      if (hex) {
        this.text = hex;
      }
      this.write(true);
    },
    // The value goes to the native input, or to the model; while disabled nothing is written
    write(committed) {
      if (this.isDisabled) {
        return;
      }
      if (this.isNative) {
        if (!this.native) {
          return;
        }
        this.writing = true;
        this.native.value = this.text;
        this.native.dispatchEvent(new Event("input", { bubbles: true }));
        if (committed) {
          this.native.dispatchEvent(new Event("change", { bubbles: true }));
        }
        this.writing = false;
        return;
      }
      this.$emit("update:modelValue", this.text);
      if (committed) {
        this.$emit("change", this.text);
      }
    },
    initNative() {
      const native = document.getElementById(this.inputId);
      if (!native) {
        log.error(`ColorInput: no <input id="${this.inputId}">`);
        return;
      }
      this.native = native;
      this.setText(normalizeHex(native.value) ?? native.value);
      this.readNative();
      const label = native.id ? document.querySelector(`label[for="${native.id}"]`) : null;
      if (label) {
        this.labelEl = label;
        this.nativeLabel = label.textContent.trim();
      }
    },
    mountNative() {
      const native = this.native;
      if (!native) {
        return;
      }
      this.nativeAttributes = Object.fromEntries(["tabindex", "aria-hidden"].map((name) => [name, native.getAttribute(name)]));
      native.classList.add("visually-hidden");
      native.setAttribute("tabindex", "-1");
      native.setAttribute("aria-hidden", "true");
      this.onNativeInput = () => {
        if (!this.writing) {
          this.setText(native.value);
        }
      };
      if (window.jQuery) {
        window.jQuery(native).on("input.colorInput change.colorInput", this.onNativeInput);
      } else {
        native.addEventListener("input", this.onNativeInput);
        native.addEventListener("change", this.onNativeInput);
      }
      this.onNativeReset = () => {
        this.resetTimer = setTimeout(() => this.setText(native.value), 0);
      };
      this.nativeForm = native.form;
      this.nativeForm?.addEventListener("reset", this.onNativeReset);
      this.observer = new MutationObserver(() => this.readNative());
      this.observer.observe(native, { attributes: true, attributeFilter: ["disabled", "class", "aria-describedby"] });
      if (this.labelEl) {
        this.onLabelClick = (event) => {
          event.preventDefault();
          this.focus();
        };
        this.labelEl.addEventListener("click", this.onLabelClick);
      }
    },
    readNative() {
      const native = this.native;
      this.nativeDisabled = native.disabled;
      this.nativeInvalid = native.classList.contains("is-invalid");
      this.nativeDescribedBy = native.getAttribute("aria-describedby");
    },
    unmountNative() {
      const native = this.native;
      if (!native) {
        return;
      }
      clearTimeout(this.resetTimer);
      this.observer?.disconnect();
      if (window.jQuery) {
        window.jQuery(native).off(".colorInput");
      } else {
        native.removeEventListener("input", this.onNativeInput);
        native.removeEventListener("change", this.onNativeInput);
      }
      this.nativeForm?.removeEventListener("reset", this.onNativeReset);
      this.labelEl?.removeEventListener("click", this.onLabelClick);
      native.classList.remove("visually-hidden");
      Object.entries(this.nativeAttributes).forEach(([name, value]) => {
        if (value === null) {
          native.removeAttribute(name);
        } else {
          native.setAttribute(name, value);
        }
      });
      this.native = null;
    },
    focus() {
      this.$refs.input?.focus();
    }
  }
};
const _hoisted_1 = {
  ref: "root",
  class: "input-group color-input"
};
const _hoisted_2 = ["value", "disabled", "aria-label", "title"];
const _hoisted_3 = ["id", "name", "value", "placeholder", "readonly", "aria-disabled", "aria-label", "aria-invalid", "aria-describedby"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "div",
    _hoisted_1,
    [
      createElementVNode("input", {
        ref: "swatch",
        type: "color",
        class: "form-control form-control-color",
        value: $data.swatch,
        disabled: $options.isDisabled,
        "aria-label": $options.swatchLabel,
        title: $options.swatchLabel,
        onInput: _cache[0] || (_cache[0] = (...args) => $options.onPick && $options.onPick(...args)),
        onChange: _cache[1] || (_cache[1] = (...args) => $options.onCommit && $options.onCommit(...args))
      }, null, 40, _hoisted_2),
      createElementVNode("input", {
        ref: "input",
        id: $options.textId,
        name: $options.textName,
        type: "text",
        class: normalizeClass(["form-control color-input-hex", { "is-invalid": $options.isInvalid }]),
        value: $data.text,
        placeholder: $props.placeholder,
        readonly: $options.isDisabled,
        "aria-disabled": $options.isDisabled ? "true" : null,
        "aria-label": $options.textLabel,
        "aria-invalid": $options.isInvalid ? "true" : null,
        "aria-describedby": $options.isDescribedBy,
        maxlength: "7",
        spellcheck: "false",
        autocomplete: "off",
        onMousedown: _cache[2] || (_cache[2] = (...args) => $options.onTextMousedown && $options.onTextMousedown(...args)),
        onClick: _cache[3] || (_cache[3] = (...args) => $options.onTextClick && $options.onTextClick(...args)),
        onInput: _cache[4] || (_cache[4] = (...args) => $options.onType && $options.onType(...args)),
        onChange: _cache[5] || (_cache[5] = (...args) => $options.onCommit && $options.onCommit(...args))
      }, null, 42, _hoisted_3)
    ],
    512
    /* NEED_PATCH */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": [], "uses": [] };
export {
  __hhComponent as default,
  normalizeHex
};
//# sourceMappingURL=ColorInput-MtEbDPJY.js.map
