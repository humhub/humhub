/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i as i18n } from "./runtime-CIX9x5Lm.js";
import { p as pageStep } from "./comboboxMixin-D6rypoJr.js";
import { openBlock, createElementBlock, normalizeClass, createElementVNode, toDisplayString, createCommentVNode, Fragment, renderList } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
let uid = 0;
const _sfc_main = {
  name: "FilterSelect",
  props: {
    modelValue: { type: String, default: "" },
    options: { type: Array, default: () => [] },
    placeholder: { type: String, default: "" },
    label: { type: String, default: "" },
    disabled: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    id: { type: String, default: null },
    clearable: { type: Boolean, default: true },
    dropUp: { type: Boolean, default: false }
  },
  emits: ["update:modelValue"],
  data() {
    const key = ++uid;
    return {
      open: false,
      activeIndex: -1,
      listboxId: `filter-select-${key}-listbox`,
      nameId: `filter-select-${key}-name`,
      valueId: `filter-select-${key}-value`,
      fallbackId: `filter-select-${key}`
    };
  },
  computed: {
    buttonId() {
      return this.id || this.fallbackId;
    },
    choices() {
      return this.options.filter((option) => String(option.value) !== "").map((option) => ({ value: String(option.value), label: String(option.label) }));
    },
    placeholderText() {
      if (this.placeholder) {
        return this.placeholder;
      }
      const empty = this.options.find((option) => String(option.value) === "");
      if (empty) {
        return String(empty.label);
      }
      return this.label;
    },
    selected() {
      return this.choices.find((option) => option.value === this.modelValue) || null;
    },
    hasSelection() {
      return this.modelValue !== "" && this.modelValue !== null && this.modelValue !== void 0;
    },
    displayLabel() {
      if (!this.hasSelection) {
        return this.placeholderText;
      }
      return this.selected ? this.selected.label : this.modelValue;
    },
    accessibleName() {
      return this.label || this.placeholderText || null;
    },
    // The toggle's name is the field's name and the text it shows, where that text does not contain the name as
    // words (a chosen option, the rows per page, "All"): what can be read on it is part of its name (WCAG 2.5.3)
    nameIds() {
      const words = (text) => ` ${String(text || "").toLowerCase().split(/[^\p{L}\p{N}]+/u).filter(Boolean).join(" ")} `;
      const shown = words(this.displayLabel);
      return this.accessibleName && shown.trim() && !shown.includes(words(this.accessibleName)) ? `${this.nameId} ${this.valueId}` : null;
    },
    isDisabled() {
      return this.disabled || this.loading;
    },
    clearLabel() {
      return i18n.t("base", "Clear selection");
    },
    loadingLabel() {
      return i18n.t("base", "Loading...");
    },
    emptyLabel() {
      return i18n.t("base", "No options");
    }
  },
  watch: {
    isDisabled(disabled) {
      if (disabled) {
        this.close(false);
      }
    }
  },
  beforeUnmount() {
    this.unbindOutside();
  },
  methods: {
    optionId(index) {
      return `${this.listboxId}-${index}`;
    },
    toggle() {
      if (this.open) {
        this.close(true);
      } else {
        this.show();
      }
    },
    show(activeIndex) {
      if (this.isDisabled || this.open) {
        return;
      }
      const current = this.choices.findIndex((option) => option.value === this.modelValue);
      this.activeIndex = activeIndex !== void 0 ? activeIndex : Math.max(current, 0);
      if (!this.choices.length) {
        this.activeIndex = -1;
      }
      this.open = true;
      this.bindOutside();
      this.$nextTick(() => {
        this.$refs.listbox?.focus();
        this.scrollActiveIntoView();
      });
    },
    close(returnFocus) {
      if (!this.open) {
        return;
      }
      this.open = false;
      this.unbindOutside();
      if (returnFocus) {
        this.$refs.button?.focus();
      }
    },
    select(option) {
      if (this.isDisabled) {
        return;
      }
      this.close(true);
      if (option.value !== this.modelValue) {
        this.$emit("update:modelValue", option.value);
      }
    },
    clear() {
      if (this.isDisabled) {
        return;
      }
      this.close(false);
      this.$refs.button?.focus();
      if (this.hasSelection) {
        this.$emit("update:modelValue", "");
      }
    },
    onButtonKeydown(event) {
      if (["Enter", " ", "ArrowDown", "ArrowUp"].includes(event.key)) {
        event.preventDefault();
        const last = this.choices.length - 1;
        this.show(event.key === "ArrowUp" && !this.hasSelection ? last : void 0);
      }
    },
    onListKeydown(event) {
      const last = this.choices.length - 1;
      switch (event.key) {
        case "ArrowDown":
          event.preventDefault();
          this.moveTo(Math.min(this.activeIndex + 1, last));
          break;
        case "ArrowUp":
          event.preventDefault();
          this.moveTo(Math.max(this.activeIndex - 1, 0));
          break;
        case "PageDown":
        case "PageUp":
          event.preventDefault();
          this.moveTo(Math.min(Math.max(Math.max(this.activeIndex, 0) + (event.key === "PageDown" ? 1 : -1) * pageStep(this.$refs.listbox), 0), last));
          break;
        case "Home":
          event.preventDefault();
          this.moveTo(0);
          break;
        case "End":
          event.preventDefault();
          this.moveTo(last);
          break;
        case "Enter":
        case " ":
          event.preventDefault();
          if (this.choices[this.activeIndex]) {
            this.select(this.choices[this.activeIndex]);
          } else {
            this.close(true);
          }
          break;
        case "Escape":
          event.preventDefault();
          event.stopPropagation();
          this.close(true);
          break;
        case "Tab":
          this.close(false);
          break;
        default:
          if (event.key.length === 1 && /\S/.test(event.key)) {
            this.typeAhead(event.key.toLowerCase());
          }
      }
    },
    moveTo(index) {
      if (index < 0) {
        return;
      }
      this.activeIndex = index;
      this.$nextTick(() => this.scrollActiveIntoView());
    },
    typeAhead(char) {
      const count = this.choices.length;
      for (let step = 1; step <= count; step++) {
        const index = (this.activeIndex + step) % count;
        if (this.choices[index].label.toLowerCase().startsWith(char)) {
          this.moveTo(index);
          return;
        }
      }
    },
    scrollActiveIntoView() {
      const node = this.activeIndex >= 0 ? this.$refs.listbox?.children[this.activeIndex] : null;
      if (node && typeof node.scrollIntoView === "function") {
        node.scrollIntoView({ block: "nearest" });
      }
    },
    bindOutside() {
      if (this.outsideHandler) {
        return;
      }
      this.outsideHandler = (event) => {
        if (this.$refs.root && !this.$refs.root.contains(event.target)) {
          this.close(false);
        }
      };
      document.addEventListener("pointerdown", this.outsideHandler, true);
      document.addEventListener("focusin", this.outsideHandler, true);
    },
    unbindOutside() {
      if (!this.outsideHandler) {
        return;
      }
      document.removeEventListener("pointerdown", this.outsideHandler, true);
      document.removeEventListener("focusin", this.outsideHandler, true);
      this.outsideHandler = null;
    }
  }
};
const _hoisted_1 = ["id", "aria-expanded", "aria-controls", "aria-label", "aria-labelledby", "aria-busy", "aria-disabled"];
const _hoisted_2 = ["id"];
const _hoisted_3 = ["id"];
const _hoisted_4 = ["aria-label"];
const _hoisted_5 = {
  key: 2,
  class: "ti ti-chevron-up select-menu-chevron",
  "aria-hidden": "true"
};
const _hoisted_6 = ["disabled", "aria-hidden", "aria-label", "title"];
const _hoisted_7 = ["id", "aria-label", "aria-activedescendant"];
const _hoisted_8 = ["id", "aria-selected", "onClick", "onMousemove"];
const _hoisted_9 = {
  key: 0,
  class: "dropdown-item-text select-menu-feedback",
  role: "presentation"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "div",
    {
      ref: "root",
      class: normalizeClass(["select-menu", { "is-open": $data.open, "has-selection": $options.hasSelection, "is-disabled": $options.isDisabled, "is-loading": $props.loading, "is-required": !$props.clearable, "is-drop-up": $props.dropUp }])
    },
    [
      createElementVNode("button", {
        id: $options.buttonId,
        ref: "button",
        type: "button",
        class: "form-control select-menu-button",
        "aria-haspopup": "listbox",
        "aria-expanded": $data.open ? "true" : "false",
        "aria-controls": $data.listboxId,
        "aria-label": $options.nameIds ? null : $options.accessibleName,
        "aria-labelledby": $options.nameIds,
        "aria-busy": $props.loading ? "true" : null,
        "aria-disabled": $options.isDisabled ? "true" : null,
        onClick: _cache[0] || (_cache[0] = (...args) => $options.toggle && $options.toggle(...args)),
        onKeydown: _cache[1] || (_cache[1] = (...args) => $options.onButtonKeydown && $options.onButtonKeydown(...args))
      }, [
        createElementVNode("span", {
          id: $data.valueId,
          class: "select-menu-value"
        }, toDisplayString($options.displayLabel), 9, _hoisted_2)
      ], 40, _hoisted_1),
      $options.nameIds ? (openBlock(), createElementBlock("span", {
        key: 0,
        id: $data.nameId,
        hidden: ""
      }, toDisplayString($options.accessibleName), 9, _hoisted_3)) : createCommentVNode("v-if", true),
      $props.loading ? (openBlock(), createElementBlock("span", {
        key: 1,
        class: "spinner-border spinner-border-sm select-menu-spinner",
        role: "status",
        "aria-label": $options.loadingLabel
      }, null, 8, _hoisted_4)) : (openBlock(), createElementBlock("i", _hoisted_5)),
      $props.clearable ? (openBlock(), createElementBlock("button", {
        key: 3,
        type: "button",
        class: "select-menu-clear",
        disabled: !$options.hasSelection || $options.isDisabled,
        "aria-hidden": $options.hasSelection ? null : "true",
        "aria-label": $options.clearLabel,
        title: $options.clearLabel,
        onClick: _cache[2] || (_cache[2] = (...args) => $options.clear && $options.clear(...args))
      }, [..._cache[4] || (_cache[4] = [
        createElementVNode(
          "i",
          {
            class: "ti ti-x",
            "aria-hidden": "true"
          },
          null,
          -1
          /* CACHED */
        )
      ])], 8, _hoisted_6)) : createCommentVNode("v-if", true),
      createElementVNode("ul", {
        id: $data.listboxId,
        ref: "listbox",
        class: normalizeClass(["dropdown-menu select-menu-drawer", { show: $data.open }]),
        "data-bs-popper": "static",
        role: "listbox",
        tabindex: "-1",
        "aria-label": $options.accessibleName,
        "aria-activedescendant": $data.open && $data.activeIndex >= 0 ? $options.optionId($data.activeIndex) : null,
        onKeydown: _cache[3] || (_cache[3] = (...args) => $options.onListKeydown && $options.onListKeydown(...args))
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.choices, (option, index) => {
            return openBlock(), createElementBlock("li", {
              id: $options.optionId(index),
              key: option.value,
              class: normalizeClass(["dropdown-item select-menu-option", { active: option.value === $props.modelValue, "is-focused": index === $data.activeIndex }]),
              role: "option",
              "aria-selected": option.value === $props.modelValue ? "true" : "false",
              onClick: ($event) => $options.select(option),
              onMousemove: ($event) => $data.activeIndex = index
            }, toDisplayString(option.label), 43, _hoisted_8);
          }),
          128
          /* KEYED_FRAGMENT */
        )),
        !$options.choices.length ? (openBlock(), createElementBlock(
          "li",
          _hoisted_9,
          toDisplayString($options.emptyLabel),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true)
      ], 42, _hoisted_7)
    ],
    2
    /* CLASS */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": [] };
export {
  __hhComponent as default
};
//# sourceMappingURL=FilterSelect-BbltSLYF.js.map
