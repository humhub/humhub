/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i as i18n } from "./runtime-CIX9x5Lm.js";
import __hhComponent$3 from "./UiModal-B4ffNqko.js";
import __hhComponent$2 from "./HumHubForm-Cp2XdAKc.js";
import __hhComponent$1 from "./TextField-BGtyJ86D.js";
import { resolveComponent, openBlock, createBlock, createSlots, withCtx, createElementBlock, createCommentVNode, createVNode, createElementVNode, toDisplayString } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const _sfc_main = {
  name: "ImageAltTextModal",
  components: { UiModal: __hhComponent$3, HumHubForm: __hhComponent$2, TextField: __hhComponent$1 },
  props: {
    src: { type: String, default: null },
    required: { type: Boolean, default: false },
    editing: { type: Boolean, default: false },
    value: { type: String, default: "" }
  },
  emits: ["save", "cancel"],
  data() {
    return {
      show: false,
      alt: this.value || "",
      saved: false
    };
  },
  computed: {
    titleLabel() {
      return i18n.t("ContentModule.richtexteditor", "Describe the image");
    },
    altLabel() {
      return i18n.t("ContentModule.richtexteditor", "Alternative text");
    },
    // Only an image being inserted must be described or removed
    dismissible() {
      return this.editing || !this.required;
    },
    dismissLabel() {
      if (this.editing) {
        return i18n.t("base", "Cancel");
      }
      return this.required ? this.removeLabel : this.skipLabel;
    },
    // An attachment is no decoration: without a text it is named by its file name
    hintLabel() {
      return this.required || this.editing ? i18n.t("ContentModule.richtexteditor", "Describe the image for people who cannot see it.") : i18n.t("ContentModule.richtexteditor", "Describe the image for people who cannot see it. Leave it empty if the image is purely decorative.");
    },
    requiredMessage() {
      return i18n.t("ContentModule.richtexteditor", "Please describe the image.");
    },
    skipLabel() {
      return i18n.t("ContentModule.richtexteditor", "Skip");
    },
    removeLabel() {
      return i18n.t("ContentModule.richtexteditor", "Remove image");
    },
    saveLabel() {
      return i18n.t("base", "Save");
    }
  },
  mounted() {
    this.show = true;
  },
  methods: {
    focusInput() {
      this.$refs.field?.$refs.input?.focus();
    },
    save() {
      if (this.required && this.alt.trim() === "") {
        this.$refs.form.setErrors({ alt: [this.requiredMessage] });
        this.focusInput();
        return;
      }
      this.saved = true;
      this.show = false;
    },
    onClosed() {
      const event = this.saved ? new CustomEvent("altText:save", { bubbles: true, detail: { alt: this.alt.trim() } }) : new CustomEvent("altText:cancel", { bubbles: true });
      this.$el.dispatchEvent(event);
      if (this.saved) {
        this.$emit("save", this.alt.trim());
      } else {
        this.$emit("cancel");
      }
    }
  }
};
const _hoisted_1 = ["id"];
const _hoisted_2 = ["src"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_TextField = resolveComponent("TextField");
  const _component_HumHubForm = resolveComponent("HumHubForm");
  const _component_UiModal = resolveComponent("UiModal");
  return openBlock(), createBlock(_component_UiModal, {
    show: $data.show,
    "onUpdate:show": _cache[3] || (_cache[3] = ($event) => $data.show = $event),
    title: $options.titleLabel,
    "backdrop-close": $options.dismissible,
    keyboard: $options.dismissible,
    onOpened: $options.focusInput,
    onClosed: $options.onClosed
  }, createSlots({
    footer: withCtx(() => [
      createElementVNode(
        "button",
        {
          type: "button",
          class: "btn btn-light",
          onClick: _cache[1] || (_cache[1] = ($event) => $data.show = false)
        },
        toDisplayString($options.dismissLabel),
        1
        /* TEXT */
      ),
      createElementVNode(
        "button",
        {
          type: "button",
          class: "btn btn-primary",
          onClick: _cache[2] || (_cache[2] = (...args) => $options.save && $options.save(...args))
        },
        toDisplayString($options.saveLabel),
        1
        /* TEXT */
      )
    ]),
    default: withCtx(() => [
      $props.src ? (openBlock(), createElementBlock("img", {
        key: 0,
        src: $props.src,
        alt: "",
        class: "image-alt-text-preview"
      }, null, 8, _hoisted_2)) : createCommentVNode("v-if", true),
      createVNode(_component_HumHubForm, {
        ref: "form",
        "model-name": "ImageAltText",
        onSubmit: $options.save
      }, {
        default: withCtx(() => [
          createVNode(_component_TextField, {
            ref: "field",
            attribute: "alt",
            label: $options.altLabel,
            hint: $options.hintLabel,
            required: $props.required,
            modelValue: $data.alt,
            "onUpdate:modelValue": _cache[0] || (_cache[0] = ($event) => $data.alt = $event)
          }, null, 8, ["label", "hint", "required", "modelValue"])
        ]),
        _: 1
        /* STABLE */
      }, 8, ["onSubmit"])
    ]),
    _: 2
    /* DYNAMIC */
  }, [
    !$options.dismissible ? {
      name: "header",
      fn: withCtx(({ titleId }) => [
        createElementVNode("h5", {
          class: "modal-title",
          id: titleId
        }, toDisplayString($options.titleLabel), 9, _hoisted_1)
      ]),
      key: "0"
    } : void 0
  ]), 1032, ["show", "title", "backdrop-close", "keyboard", "onOpened", "onClosed"]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["ContentModule.richtexteditor", "base"], "uses": ["hum-hub-form", "text-field", "ui-modal"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=ImageAltTextModal-BvmtIgod.js.map
