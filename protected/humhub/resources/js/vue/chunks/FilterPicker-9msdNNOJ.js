/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { b as client, a as log, i as i18n } from "./runtime-CIX9x5Lm.js";
import { c as comboboxMixin } from "./comboboxMixin-D6rypoJr.js";
import { openBlock, createElementBlock, normalizeClass, createElementVNode, Fragment, renderList, toDisplayString, withModifiers, createCommentVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const SEARCH_DEBOUNCE_MS = 250;
let uid = 0;
const toValues = (value) => {
  if (Array.isArray(value)) {
    return value.map(String).filter((entry) => entry !== "");
  }
  return value === null || value === void 0 || value === "" ? [] : [String(value)];
};
const normalize = (option) => ({
  value: String(option.value),
  label: String(option.label ?? option.value),
  count: option.count !== void 0 && option.count !== null ? Number(option.count) : null
});
const contains = (label, term) => term === "" || label.toLocaleLowerCase().includes(term.toLocaleLowerCase());
const _sfc_main = {
  name: "FilterPicker",
  mixins: [comboboxMixin],
  props: {
    modelValue: { type: [String, Array], default: "" },
    options: { type: Array, default: () => [] },
    optionsUrl: { type: String, default: null },
    multiple: { type: Boolean, default: false },
    allowCustom: { type: Boolean, default: false },
    placeholder: { type: String, default: "" },
    label: { type: String, default: "" },
    disabled: { type: Boolean, default: false },
    id: { type: String, default: null },
    reloadKey: { type: [Number, String], default: 0 }
  },
  emits: ["update:modelValue"],
  data() {
    const key = ++uid;
    return {
      // The typed text, and (single mode) whether the input shows it instead of the choice.
      query: "",
      editing: false,
      // The last applied answer of `optionsUrl` and the text it answered (`null`: none yet).
      remote: [],
      remoteTerm: null,
      loading: false,
      failed: false,
      // Labels of values once seen among the options, by value.
      labels: {},
      listboxId: `filter-picker-${key}-listbox`,
      fallbackId: `filter-picker-${key}`
    };
  },
  computed: {
    inputId() {
      return this.id || this.fallbackId;
    },
    values() {
      return this.multiple ? toValues(this.modelValue) : toValues(this.modelValue).slice(0, 1);
    },
    hasSelection() {
      return this.values.length > 0;
    },
    term() {
      return this.query.trim();
    },
    staticOptions() {
      return this.options.filter((option) => String(option.value) !== "").map(normalize);
    },
    suggestions() {
      const seen = new Set(this.multiple ? this.values : []);
      const remote = this.remoteTerm === this.term ? this.remote : this.remote.filter((option) => contains(option.label, this.term));
      return [...this.staticOptions.filter((option) => contains(option.label, this.term)), ...remote].filter((option) => {
        if (seen.has(option.value)) {
          return false;
        }
        seen.add(option.value);
        return true;
      });
    },
    // The typed text as a choice of its own (`allowCustom`), unless a suggestion carries it.
    customChoice() {
      if (!this.allowCustom || this.multiple || this.term === "" || this.suggestions.some((option) => option.value === this.term)) {
        return null;
      }
      return { value: this.term, label: this.term, count: null, custom: true };
    },
    comboboxOptions() {
      return this.choices;
    },
    choices() {
      return this.customChoice ? [this.customChoice, ...this.suggestions] : this.suggestions;
    },
    chips() {
      return this.multiple ? this.values.map((value) => ({ value, label: this.labelOf(value) })) : [];
    },
    inputText() {
      if (this.multiple || this.editing) {
        return this.query;
      }
      return this.hasSelection ? this.labelOf(this.values[0]) : "";
    },
    placeholderText() {
      return this.placeholder || this.label;
    },
    inputPlaceholder() {
      if (this.multiple) {
        return this.hasSelection ? "" : this.placeholderText;
      }
      return this.editing && this.hasSelection ? this.labelOf(this.values[0]) : this.placeholderText;
    },
    activeDescendant() {
      return this.open && this.activeIndex >= 0 && this.activeIndex < this.choices.length ? this.optionId(this.activeIndex) : null;
    },
    accessibleName() {
      return this.label || this.placeholder || null;
    },
    feedback() {
      if (this.suggestions.length) {
        return null;
      }
      if (this.loading) {
        return this.loadingLabel;
      }
      return this.term !== "" ? i18n.t("base", "No results found!") : i18n.t("base", "No options");
    },
    statusText() {
      return this.feedback || "";
    },
    clearLabel() {
      return i18n.t("base", "Clear selection");
    },
    loadingLabel() {
      return i18n.t("base", "Loading...");
    }
  },
  watch: {
    disabled(disabled) {
      if (disabled) {
        this.close();
      }
    },
    options: {
      immediate: true,
      handler(options) {
        this.remember(options.map(normalize));
      }
    },
    comboboxOptions() {
      this.$nextTick(() => this.placeDrawer());
    },
    choices(choices) {
      if (this.activeIndex >= choices.length) {
        this.activeIndex = choices.length - 1;
      }
    },
    reloadKey() {
      this.cache.clear();
      this.remote = [];
      this.remoteTerm = null;
      if (this.open) {
        this.load(this.term);
      }
    }
  },
  created() {
    this.cache = /* @__PURE__ */ new Map();
    this.requestSeq = 0;
    this.searchTimer = null;
  },
  beforeUnmount() {
    clearTimeout(this.searchTimer);
  },
  methods: {
    labelOf(value) {
      return this.labels[value] ?? value;
    },
    remember(options) {
      options.forEach((option) => {
        this.labels[option.value] = option.label;
      });
    },
    isChosen(value) {
      return this.values.includes(value);
    },
    customLabel(text) {
      return i18n.t("base", "Use “{text}”", { text });
    },
    removeLabel(label) {
      return i18n.t("base", "Remove {label}", { label });
    },
    requestUrl(term) {
      if (term === "") {
        return this.optionsUrl;
      }
      return `${this.optionsUrl}${this.optionsUrl.includes("?") ? "&" : "?"}q=${encodeURIComponent(term)}`;
    },
    // Loads the suggestions for a text; only the answer to the latest request is applied.
    load(term) {
      if (!this.optionsUrl) {
        return;
      }
      clearTimeout(this.searchTimer);
      const seq = ++this.requestSeq;
      if (this.cache.has(term)) {
        this.remote = this.cache.get(term);
        this.remoteTerm = term;
        this.loading = false;
        this.failed = false;
        return;
      }
      this.loading = true;
      client.get(this.requestUrl(term)).then((response) => {
        if (seq !== this.requestSeq) {
          return;
        }
        const options = (response.results || []).map((result) => normalize({ value: result.id, label: result.name, count: result.count }));
        this.cache.set(term, options);
        this.remember(options);
        this.remote = options;
        this.remoteTerm = term;
        this.failed = false;
      }).catch((response) => {
        if (seq !== this.requestSeq) {
          return;
        }
        this.failed = true;
        log.error(response);
      }).finally(() => {
        if (seq === this.requestSeq) {
          this.loading = false;
        }
      });
    },
    // The first page is fetched once the input gets the focus, before anything is typed.
    onFocus() {
      if (!this.disabled && this.optionsUrl && this.remoteTerm === null && !this.loading) {
        this.load("");
      }
    },
    onFieldClick() {
      if (this.disabled) {
        return;
      }
      this.$refs.input?.focus();
      this.show(-1);
    },
    onInput(event) {
      this.query = event.target.value;
      this.editing = true;
      this.search();
      this.show(0, false);
      this.activeIndex = 0;
    },
    search() {
      if (!this.optionsUrl) {
        return;
      }
      clearTimeout(this.searchTimer);
      const term = this.term;
      if (term === "" || this.cache.has(term)) {
        this.load(term);
        return;
      }
      this.requestSeq++;
      this.loading = true;
      this.searchTimer = setTimeout(() => this.load(term), SEARCH_DEBOUNCE_MS);
    },
    show(activeIndex = -1, load = true) {
      if (this.disabled || this.open) {
        return;
      }
      this.open = true;
      this.activeIndex = activeIndex;
      this.bindOutside();
      if (load && this.optionsUrl && this.remoteTerm !== this.term && !this.loading) {
        this.load(this.term);
      }
    },
    close() {
      clearTimeout(this.searchTimer);
      if (this.loading && this.remoteTerm !== this.term) {
        this.requestSeq++;
        this.loading = false;
      }
      this.query = "";
      this.editing = false;
      if (!this.open) {
        return;
      }
      this.open = false;
      this.activeIndex = -1;
      this.unbindOutside();
    },
    choose(option) {
      this.remember([option]);
      if (this.multiple) {
        this.query = "";
        this.search();
        this.$refs.input?.focus();
        if (!this.values.includes(option.value)) {
          this.emitValue([...this.values, option.value]);
        }
        return;
      }
      this.close();
      if (option.value !== this.values[0]) {
        this.emitValue(option.value);
      }
    },
    // Every change of the value goes through here; while disabled there is none
    emitValue(value) {
      if (!this.disabled) {
        this.$emit("update:modelValue", value);
      }
    },
    remove(value) {
      this.$refs.input?.focus();
      this.emitValue(this.values.filter((entry) => entry !== value));
    },
    clear() {
      this.query = "";
      this.editing = false;
      this.$refs.input?.focus();
      if (this.hasSelection) {
        this.emitValue(this.multiple ? [] : "");
      }
    },
    onKeydown(event) {
      const last = this.choices.length - 1;
      switch (event.key) {
        case "ArrowDown":
          event.preventDefault();
          if (!this.open) {
            this.show(0);
          } else {
            this.moveTo(Math.min(this.activeIndex + 1, last));
          }
          break;
        case "ArrowUp":
          event.preventDefault();
          if (!this.open) {
            this.show(last);
          } else {
            this.moveTo(Math.max(this.activeIndex - 1, 0));
          }
          break;
        case "PageDown":
        case "PageUp":
          if (this.open && this.choices.length) {
            event.preventDefault();
            this.movePage(event.key === "PageDown" ? 1 : -1);
          }
          break;
        case "Home":
        case "End":
          if (this.open && this.choices.length) {
            event.preventDefault();
            this.moveTo(event.key === "Home" ? 0 : last);
          }
          break;
        case "Enter":
          if (this.open || this.customChoice) {
            event.preventDefault();
            const active = this.open ? this.choices[this.activeIndex] : null;
            if (active || this.customChoice) {
              this.choose(active || this.customChoice);
            }
          }
          break;
        case "Escape":
          if (this.open || this.query !== "") {
            event.preventDefault();
            event.stopPropagation();
            if (this.open) {
              this.open = false;
              this.activeIndex = -1;
              this.unbindOutside();
            } else {
              this.close();
            }
          }
          break;
        case "Backspace":
          if (this.multiple && this.query === "" && this.hasSelection) {
            event.preventDefault();
            this.remove(this.values[this.values.length - 1]);
          }
          break;
        case "Tab":
          this.close();
          break;
      }
    }
  }
};
const _hoisted_1 = { class: "picker-chip-label" };
const _hoisted_2 = ["aria-label", "data-bs-title", "onClick"];
const _hoisted_3 = ["id", "aria-expanded", "aria-controls", "aria-activedescendant", "aria-label", "aria-busy", "placeholder", "value", "readonly", "aria-disabled"];
const _hoisted_4 = {
  key: 0,
  class: "spinner-border spinner-border-sm select-menu-spinner",
  "aria-hidden": "true"
};
const _hoisted_5 = {
  key: 1,
  class: "ti ti-chevron-up select-menu-chevron",
  "aria-hidden": "true"
};
const _hoisted_6 = ["disabled", "aria-hidden", "aria-label", "title"];
const _hoisted_7 = ["id", "aria-label", "aria-multiselectable", "aria-busy"];
const _hoisted_8 = ["id", "aria-selected", "onClick", "onMousemove"];
const _hoisted_9 = { class: "picker-option-label" };
const _hoisted_10 = {
  key: 0,
  class: "picker-option-count"
};
const _hoisted_11 = {
  key: 0,
  class: "dropdown-item-text select-menu-feedback",
  role: "presentation"
};
const _hoisted_12 = {
  class: "visually-hidden",
  role: "status"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "div",
    {
      ref: "root",
      class: normalizeClass(["select-menu picker", { "is-open": _ctx.open, "has-selection": $options.hasSelection, "is-disabled": $props.disabled, "is-loading": $data.loading, "is-multiple": $props.multiple, "is-drop-up": _ctx.dropUp }])
    },
    [
      createElementVNode(
        "div",
        {
          ref: "field",
          class: "form-control picker-field",
          onClick: _cache[3] || (_cache[3] = (...args) => $options.onFieldClick && $options.onFieldClick(...args))
        },
        [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.chips, (chip) => {
              return openBlock(), createElementBlock("span", {
                key: chip.value,
                class: "picker-chip"
              }, [
                createElementVNode(
                  "span",
                  _hoisted_1,
                  toDisplayString(chip.label),
                  1
                  /* TEXT */
                ),
                !$props.disabled ? (openBlock(), createElementBlock("button", {
                  key: 0,
                  type: "button",
                  class: "picker-chip-remove",
                  "aria-label": $options.removeLabel(chip.label),
                  "data-bs-toggle": "tooltip",
                  "data-bs-title": $options.removeLabel(chip.label),
                  onClick: withModifiers(($event) => $options.remove(chip.value), ["stop"])
                }, [..._cache[6] || (_cache[6] = [
                  createElementVNode(
                    "i",
                    {
                      class: "ti ti-circle-x",
                      "aria-hidden": "true"
                    },
                    null,
                    -1
                    /* CACHED */
                  )
                ])], 8, _hoisted_2)) : createCommentVNode("v-if", true)
              ]);
            }),
            128
            /* KEYED_FRAGMENT */
          )),
          createElementVNode("input", {
            id: $options.inputId,
            ref: "input",
            type: "text",
            class: "picker-input",
            role: "combobox",
            autocomplete: "off",
            spellcheck: "false",
            autocapitalize: "off",
            "aria-autocomplete": "list",
            "aria-expanded": _ctx.open ? "true" : "false",
            "aria-controls": $data.listboxId,
            "aria-activedescendant": $options.activeDescendant,
            "aria-label": $options.accessibleName,
            "aria-busy": $data.loading ? "true" : null,
            placeholder: $options.inputPlaceholder,
            value: $options.inputText,
            readonly: $props.disabled,
            "aria-disabled": $props.disabled ? "true" : null,
            onInput: _cache[0] || (_cache[0] = (...args) => $options.onInput && $options.onInput(...args)),
            onKeydown: _cache[1] || (_cache[1] = (...args) => $options.onKeydown && $options.onKeydown(...args)),
            onFocus: _cache[2] || (_cache[2] = (...args) => $options.onFocus && $options.onFocus(...args))
          }, null, 40, _hoisted_3)
        ],
        512
        /* NEED_PATCH */
      ),
      $data.loading ? (openBlock(), createElementBlock("span", _hoisted_4)) : (openBlock(), createElementBlock("i", _hoisted_5)),
      createElementVNode("button", {
        type: "button",
        class: "select-menu-clear",
        disabled: !$options.hasSelection || $props.disabled,
        "aria-hidden": $options.hasSelection ? null : "true",
        "aria-label": $options.clearLabel,
        title: $options.clearLabel,
        onClick: _cache[4] || (_cache[4] = withModifiers((...args) => $options.clear && $options.clear(...args), ["stop"]))
      }, [..._cache[7] || (_cache[7] = [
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
      ])], 8, _hoisted_6),
      createElementVNode("ul", {
        id: $data.listboxId,
        ref: "listbox",
        class: normalizeClass(["dropdown-menu select-menu-drawer", { show: _ctx.open }]),
        "data-bs-popper": "static",
        role: "listbox",
        "aria-label": $options.accessibleName,
        "aria-multiselectable": $props.multiple ? "true" : null,
        "aria-busy": $data.loading ? "true" : null
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.choices, (option, index) => {
            return openBlock(), createElementBlock("li", {
              id: _ctx.optionId(index),
              key: option.custom ? `custom:${option.value}` : option.value,
              class: normalizeClass(["dropdown-item select-menu-option", { active: !option.custom && $options.isChosen(option.value), "is-focused": index === _ctx.activeIndex, "is-custom": option.custom }]),
              role: "option",
              "aria-selected": !option.custom && $options.isChosen(option.value) ? "true" : "false",
              onPointerdown: _cache[5] || (_cache[5] = withModifiers(() => {
              }, ["prevent"])),
              onClick: ($event) => $options.choose(option),
              onMousemove: ($event) => _ctx.activeIndex = index
            }, [
              createElementVNode(
                "span",
                _hoisted_9,
                toDisplayString(option.custom ? $options.customLabel(option.value) : option.label),
                1
                /* TEXT */
              ),
              option.count !== null ? (openBlock(), createElementBlock(
                "span",
                _hoisted_10,
                toDisplayString(option.count),
                1
                /* TEXT */
              )) : createCommentVNode("v-if", true)
            ], 42, _hoisted_8);
          }),
          128
          /* KEYED_FRAGMENT */
        )),
        $options.feedback ? (openBlock(), createElementBlock(
          "li",
          _hoisted_11,
          toDisplayString($options.feedback),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true)
      ], 10, _hoisted_7),
      createElementVNode(
        "span",
        _hoisted_12,
        toDisplayString(_ctx.open ? $options.statusText : ""),
        1
        /* TEXT */
      )
    ],
    2
    /* CLASS */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": [] };
export {
  SEARCH_DEBOUNCE_MS,
  __hhComponent as default
};
//# sourceMappingURL=FilterPicker-9msdNNOJ.js.map
