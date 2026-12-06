/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { a as log, b as client, i as i18n } from "./runtime-CIX9x5Lm.js";
import { c as comboboxMixin } from "./comboboxMixin-D6rypoJr.js";
import { T as TEXT_DEBOUNCE_MS } from "./FilterBar-CXe0wkFs.js";
import { openBlock, createElementBlock, normalizeStyle, normalizeClass, createElementVNode, Fragment, createCommentVNode, renderList, renderSlot, toDisplayString, withModifiers } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const SEARCH_DEBOUNCE_MS = TEXT_DEBOUNCE_MS;
const MAX_SUGGESTIONS = 8;
let uid = 0;
const idOf = (value) => value === null || value === void 0 ? "" : String(value);
const ID_PATTERN = /^[1-9]\d*$/;
const _sfc_main = {
  name: "PickerFilterControl",
  mixins: [comboboxMixin],
  props: {
    filter: { type: Object, required: true },
    modelValue: { type: [String, Number, Array], default: "" },
    inputId: { type: String, default: null },
    multiple: { type: Boolean, default: false },
    search: { type: Function, required: true },
    resolve: { type: Function, required: true },
    itemLabel: { type: Function, required: true },
    itemTitle: { type: Function, default: null },
    icon: { type: String, default: null },
    block: { type: String, required: true },
    keepPlaceholder: { type: Boolean, default: false }
  },
  emits: ["update:modelValue"],
  data() {
    return {
      query: "",
      results: [],
      searching: false,
      // The suggestions for an empty field are being loaded
      loadingSuggestions: false,
      resolving: false,
      // Items seen among the suggestions or resolved, by id: a value of them needs no request.
      known: {},
      listboxId: `picker-filter-${++uid}-listbox`
    };
  },
  computed: {
    ids() {
      const value = this.modelValue;
      if (Array.isArray(value)) {
        return value.map(idOf).filter((id2) => id2 !== "");
      }
      const id = idOf(value);
      if (id === "") {
        return [];
      }
      return this.multiple ? id.split(",").filter((part) => part !== "") : [id];
    },
    // The comparable form of the value, watched instead of the (new with every change) array.
    valueKey() {
      return this.ids.join(",");
    },
    hasValue() {
      return this.ids.length > 0;
    },
    chips() {
      return this.ids.map((id) => ({ id, item: this.known[id] || null })).filter((chip) => chip.item || !this.resolving).map((chip) => ({ ...chip, label: chip.item ? this.itemLabel(chip.item) : chip.id }));
    },
    term() {
      return this.query.trim();
    },
    // Where the list's suggestions for an empty field load from (see "Suggestions without a text").
    suggestionsUrl() {
      return this.filter.props?.suggestionsUrl || null;
    },
    placeholder() {
      return this.filter.placeholder || this.filter.label || "";
    },
    // With chips the placeholder stays: the field keeps room for it (`.keeps-placeholder`).
    keepsPlaceholder() {
      return this.keepPlaceholder && this.multiple && this.hasValue && this.placeholder !== "";
    },
    accessibleName() {
      return this.filter.label || this.filter.placeholder || null;
    },
    comboboxOptions() {
      return this.results;
    },
    activeDescendant() {
      return this.open && this.activeIndex >= 0 && this.activeIndex < this.results.length ? this.optionId(this.activeIndex) : null;
    },
    feedback() {
      if (this.results.length) {
        return null;
      }
      return this.searching || this.loadingSuggestions ? i18n.t("base", "Loading...") : i18n.t("base", "No results found!");
    }
  },
  watch: {
    comboboxOptions() {
      this.$nextTick(() => this.placeDrawer());
    },
    valueKey() {
      this.show();
      if (this.pendingFocus) {
        this.pendingFocus = false;
        this.$nextTick(() => {
          this.quietFocus = true;
          (this.$refs.input || this.$refs.remove)?.focus();
          this.quietFocus = false;
        });
      }
    }
  },
  created() {
    this.suggested = null;
    this.suggestSeq = 0;
    this.searchSeq = 0;
    this.resolveSeq = 0;
    this.searchTimer = null;
    this.pendingFocus = false;
    this.quietFocus = false;
    this.show();
  },
  beforeUnmount() {
    clearTimeout(this.searchTimer);
    this.searchSeq++;
    this.resolveSeq++;
    this.suggestSeq++;
  },
  methods: {
    idOf,
    chipTitle(chip) {
      return chip.item && this.itemTitle && this.itemTitle(chip.item) || null;
    },
    removeLabel(label) {
      return i18n.t("base", "Remove {label}", { label });
    },
    emitIds(ids) {
      this.$emit("update:modelValue", this.multiple ? ids : ids[0] ?? "");
    },
    // The items a (new) value names: known, resolved, or dropped.
    show() {
      this.resolveSeq++;
      this.resolving = false;
      const ids = this.ids;
      const valid = ids.filter((id) => ID_PATTERN.test(id));
      if (valid.length !== ids.length) {
        this.emitIds(valid);
        return;
      }
      const unknown = ids.filter((id) => !this.known[id]);
      if (unknown.length) {
        this.resolveIds(ids, unknown);
      }
    },
    resolveIds(ids, unknown) {
      const seq = this.resolveSeq;
      this.resolving = true;
      this.resolve(unknown).then((items) => {
        if (seq !== this.resolveSeq) {
          return;
        }
        (items || []).forEach((item) => this.known[idOf(item.id)] = item);
        const missing = unknown.filter((id) => !this.known[id]);
        if (missing.length) {
          this.emitIds(ids.filter((id) => !missing.includes(id)));
        }
      }).catch((response) => {
        if (seq === this.resolveSeq) {
          log.error(response);
        }
      }).finally(() => {
        if (seq === this.resolveSeq) {
          this.resolving = false;
        }
      });
    },
    onFieldClick() {
      if (!this.resolving) {
        this.$refs.input?.focus();
      }
    },
    onInput(event) {
      this.query = event.target.value;
      this.runSearch();
      if (this.term === "") {
        this.suggest();
      }
    },
    onFocus() {
      if (!this.quietFocus && this.term === "") {
        this.suggest();
      }
    },
    // Lists the suggestions for an empty field, the chosen ones left out (loaded first, when
    // that is still to do); none: closed.
    suggest() {
      if (!this.suggestionsUrl) {
        this.close();
        return;
      }
      if (this.suggested === null) {
        this.loadSuggestions();
        return;
      }
      const chosen = this.ids;
      this.results = this.suggested.filter((item) => !chosen.includes(idOf(item.id)));
      if (!this.results.length) {
        this.close();
        return;
      }
      this.activeIndex = -1;
      this.openListbox();
    },
    loadSuggestions() {
      if (this.loadingSuggestions) {
        return;
      }
      const seq = ++this.suggestSeq;
      this.loadingSuggestions = true;
      this.results = [];
      this.openListbox();
      client.get(this.suggestionsUrl).then((response) => {
        if (seq === this.suggestSeq) {
          this.suggested = response.results || [];
          this.suggested.forEach((item) => this.known[idOf(item.id)] = item);
        }
      }).catch((response) => {
        if (seq === this.suggestSeq) {
          log.error(response);
          this.suggested = [];
        }
      }).finally(() => {
        if (seq !== this.suggestSeq) {
          return;
        }
        this.loadingSuggestions = false;
        if (this.open && this.term === "") {
          this.suggest();
        }
      });
    },
    openListbox() {
      if (!this.open) {
        this.open = true;
        this.bindOutside();
      }
    },
    runSearch() {
      clearTimeout(this.searchTimer);
      const seq = ++this.searchSeq;
      const term = this.term;
      if (term === "") {
        this.searching = false;
        this.results = [];
        this.close();
        return;
      }
      this.searching = true;
      this.searchTimer = setTimeout(() => this.load(term, seq), SEARCH_DEBOUNCE_MS);
    },
    load(term, seq) {
      this.search(term, MAX_SUGGESTIONS).then((items) => {
        if (seq !== this.searchSeq) {
          return;
        }
        const chosen = this.multiple ? this.ids : [];
        this.results = (items || []).filter((item) => !chosen.includes(idOf(item.id)));
        this.results.forEach((item) => this.known[idOf(item.id)] = item);
        this.activeIndex = this.results.length ? 0 : -1;
      }).catch((response) => {
        if (seq !== this.searchSeq) {
          return;
        }
        log.error(response);
        this.results = [];
        this.activeIndex = -1;
      }).finally(() => {
        if (seq === this.searchSeq) {
          this.searching = false;
          this.openList();
        }
      });
    },
    openList() {
      if (this.open) {
        return;
      }
      if (this.term === "") {
        this.suggest();
        return;
      }
      this.open = true;
      this.activeIndex = this.results.length ? 0 : -1;
      this.bindOutside();
    },
    close() {
      if (!this.open) {
        return;
      }
      this.open = false;
      this.activeIndex = -1;
      this.unbindOutside();
    },
    choose(item) {
      clearTimeout(this.searchTimer);
      this.searchSeq++;
      this.searching = false;
      const id = idOf(item.id);
      this.known[id] = item;
      this.query = "";
      this.results = [];
      this.close();
      const ids = this.multiple ? this.ids.includes(id) ? this.ids : [...this.ids, id] : [id];
      this.pendingFocus = ids.join(",") !== this.valueKey;
      this.emitIds(ids);
    },
    remove(id) {
      this.pendingFocus = true;
      this.emitIds(this.ids.filter((entry) => entry !== id));
    },
    // Overrides the mixin's: an index below the first clamps to it instead of being ignored.
    moveTo(index) {
      if (!this.results.length) {
        return;
      }
      this.activeIndex = Math.max(0, Math.min(index, this.results.length - 1));
      this.$nextTick(() => this.scrollActiveIntoView());
    },
    onKeydown(event) {
      const last = this.results.length - 1;
      switch (event.key) {
        case "ArrowDown":
        case "ArrowUp":
          event.preventDefault();
          if (!this.open) {
            this.openList();
            if (event.key === "ArrowUp") {
              this.moveTo(last);
            }
          } else {
            this.moveTo(this.activeIndex + (event.key === "ArrowDown" ? 1 : -1));
          }
          break;
        case "PageDown":
        case "PageUp":
          if (this.open && this.results.length) {
            event.preventDefault();
            this.movePage(event.key === "PageDown" ? 1 : -1);
          }
          break;
        case "Home":
        case "End":
          if (this.open && this.results.length) {
            event.preventDefault();
            this.moveTo(event.key === "Home" ? 0 : last);
          }
          break;
        case "Enter":
          if (this.open) {
            event.preventDefault();
            const active = this.results[this.activeIndex];
            if (active) {
              this.choose(active);
            }
          }
          break;
        case "Escape":
          if (this.open || this.query !== "") {
            event.preventDefault();
            event.stopPropagation();
            if (this.open) {
              this.close();
            } else {
              this.query = "";
              this.runSearch();
            }
          }
          break;
        case "Tab":
          this.close();
          break;
      }
    }
  }
};
const _hoisted_1 = ["data-bs-toggle", "data-bs-title"];
const _hoisted_2 = { class: "picker-chip-label" };
const _hoisted_3 = ["aria-label", "data-bs-title", "onClick"];
const _hoisted_4 = ["data-bs-toggle", "data-bs-title", "aria-label"];
const _hoisted_5 = { class: "picker-chip-label" };
const _hoisted_6 = ["id", "aria-label", "data-bs-title"];
const _hoisted_7 = ["id", "aria-expanded", "aria-controls", "aria-activedescendant", "aria-label", "aria-busy", "placeholder", "value", "disabled"];
const _hoisted_8 = {
  key: 0,
  class: "spinner-border spinner-border-sm select-menu-spinner",
  "aria-hidden": "true"
};
const _hoisted_9 = ["id", "aria-label", "aria-busy"];
const _hoisted_10 = ["id", "aria-selected", "onClick", "onMousemove"];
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
      class: normalizeClass(["select-menu picker picker-filter", [$props.block, { "is-open": _ctx.open, "has-selection": $options.hasValue, "is-disabled": $data.resolving, "is-loading": $data.resolving, "is-multiple": $props.multiple, "keeps-placeholder": $options.keepsPlaceholder, "is-drop-up": _ctx.dropUp }]]),
      style: normalizeStyle($options.keepsPlaceholder ? { "--hh-picker-placeholder-chars": $options.placeholder.length } : null)
    },
    [
      createElementVNode(
        "div",
        {
          ref: "field",
          class: "form-control picker-field",
          onClick: _cache[4] || (_cache[4] = (...args) => $options.onFieldClick && $options.onFieldClick(...args))
        },
        [
          $props.multiple ? (openBlock(), createElementBlock(
            Fragment,
            { key: 0 },
            [
              $props.icon ? (openBlock(), createElementBlock(
                "i",
                {
                  key: 0,
                  class: normalizeClass(["ti picker-filter-icon", [$props.icon, `${$props.block}-icon`]]),
                  "aria-hidden": "true"
                },
                null,
                2
                /* CLASS */
              )) : createCommentVNode("v-if", true),
              (openBlock(true), createElementBlock(
                Fragment,
                null,
                renderList($options.chips, (chip) => {
                  return openBlock(), createElementBlock("span", {
                    key: chip.id,
                    class: normalizeClass(["picker-chip picker-filter-chip", `${$props.block}-chip`]),
                    "data-bs-toggle": $options.chipTitle(chip) ? "tooltip" : null,
                    "data-bs-title": $options.chipTitle(chip)
                  }, [
                    createElementVNode(
                      "span",
                      {
                        class: normalizeClass(["picker-filter-avatar", `${$props.block}-avatar`]),
                        "aria-hidden": "true"
                      },
                      [
                        chip.item ? renderSlot(_ctx.$slots, "chip", {
                          item: chip.item
                        }, void 0, void 0, 0) : createCommentVNode("v-if", true)
                      ],
                      2
                      /* CLASS */
                    ),
                    createElementVNode(
                      "span",
                      _hoisted_2,
                      toDisplayString(chip.label),
                      1
                      /* TEXT */
                    ),
                    createElementVNode("button", {
                      type: "button",
                      class: "picker-chip-remove",
                      "aria-label": $options.removeLabel(chip.label),
                      "data-bs-toggle": "tooltip",
                      "data-bs-title": $options.removeLabel(chip.label),
                      onClick: withModifiers(($event) => $options.remove(chip.id), ["stop"])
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
                    ])], 8, _hoisted_3)
                  ], 10, _hoisted_1);
                }),
                128
                /* KEYED_FRAGMENT */
              ))
            ],
            64
            /* STABLE_FRAGMENT */
          )) : $options.hasValue && !$data.resolving ? (openBlock(), createElementBlock("span", {
            key: 1,
            class: normalizeClass(["picker-chip picker-filter-chip", `${$props.block}-chip`]),
            "data-bs-toggle": $options.chipTitle($options.chips[0]) ? "tooltip" : null,
            "data-bs-title": $options.chipTitle($options.chips[0]),
            role: "group",
            "aria-label": $options.accessibleName
          }, [
            createElementVNode(
              "span",
              {
                class: normalizeClass(["picker-filter-avatar", `${$props.block}-avatar`]),
                "aria-hidden": "true"
              },
              [
                $options.chips[0].item ? renderSlot(_ctx.$slots, "chip", {
                  item: $options.chips[0].item
                }, void 0, void 0, 0) : createCommentVNode("v-if", true)
              ],
              2
              /* CLASS */
            ),
            createElementVNode(
              "span",
              _hoisted_5,
              toDisplayString($options.chips[0].label),
              1
              /* TEXT */
            ),
            createElementVNode("button", {
              id: $props.inputId,
              ref: "remove",
              type: "button",
              class: "picker-chip-remove",
              "aria-label": $options.removeLabel($options.chips[0].label),
              "data-bs-toggle": "tooltip",
              "data-bs-title": $options.removeLabel($options.chips[0].label),
              onClick: _cache[0] || (_cache[0] = withModifiers(($event) => $options.remove($options.chips[0].id), ["stop"]))
            }, [..._cache[7] || (_cache[7] = [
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
            ])], 8, _hoisted_6)
          ], 10, _hoisted_4)) : createCommentVNode("v-if", true),
          !$props.multiple && !($options.hasValue && !$data.resolving) && $props.icon ? (openBlock(), createElementBlock(
            "i",
            {
              key: 2,
              class: normalizeClass(["ti picker-filter-icon", [$props.icon, `${$props.block}-icon`]]),
              "aria-hidden": "true"
            },
            null,
            2
            /* CLASS */
          )) : createCommentVNode("v-if", true),
          $props.multiple || !($options.hasValue && !$data.resolving) ? (openBlock(), createElementBlock("input", {
            key: 3,
            id: $props.inputId,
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
            "aria-busy": $data.resolving || $data.searching || $data.loadingSuggestions ? "true" : null,
            placeholder: $props.multiple && $options.hasValue && !$props.keepPlaceholder ? "" : $options.placeholder,
            value: $data.query,
            disabled: $data.resolving,
            onInput: _cache[1] || (_cache[1] = (...args) => $options.onInput && $options.onInput(...args)),
            onKeydown: _cache[2] || (_cache[2] = (...args) => $options.onKeydown && $options.onKeydown(...args)),
            onFocus: _cache[3] || (_cache[3] = (...args) => $options.onFocus && $options.onFocus(...args))
          }, null, 40, _hoisted_7)) : createCommentVNode("v-if", true)
        ],
        512
        /* NEED_PATCH */
      ),
      $data.resolving ? (openBlock(), createElementBlock("span", _hoisted_8)) : createCommentVNode("v-if", true),
      createElementVNode("ul", {
        id: $data.listboxId,
        ref: "listbox",
        class: normalizeClass(["dropdown-menu select-menu-drawer", { show: _ctx.open }]),
        "data-bs-popper": "static",
        role: "listbox",
        "aria-label": $options.accessibleName,
        "aria-busy": $data.searching || $data.loadingSuggestions ? "true" : null
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($data.results, (result, index) => {
            return openBlock(), createElementBlock("li", {
              id: _ctx.optionId(index),
              key: $options.idOf(result.id),
              class: normalizeClass(["dropdown-item select-menu-option picker-filter-option", [`${$props.block}-option`, { "is-focused": index === _ctx.activeIndex }]]),
              role: "option",
              "aria-selected": index === _ctx.activeIndex ? "true" : "false",
              onPointerdown: _cache[5] || (_cache[5] = withModifiers(() => {
              }, ["prevent"])),
              onClick: ($event) => $options.choose(result),
              onMousemove: ($event) => _ctx.activeIndex = index
            }, [
              createElementVNode(
                "span",
                {
                  class: normalizeClass(["picker-filter-avatar", `${$props.block}-avatar`]),
                  "aria-hidden": "true"
                },
                [
                  renderSlot(_ctx.$slots, "option", { item: result })
                ],
                2
                /* CLASS */
              ),
              createElementVNode(
                "span",
                {
                  class: normalizeClass(["picker-filter-name", `${$props.block}-name`])
                },
                toDisplayString($props.itemLabel(result)),
                3
                /* TEXT, CLASS */
              ),
              _ctx.$slots["option-detail"] ? (openBlock(), createElementBlock(
                "span",
                {
                  key: 0,
                  class: normalizeClass(["picker-filter-detail", `${$props.block}-detail`])
                },
                [
                  _cache[8] || (_cache[8] = createElementVNode(
                    "span",
                    { class: "visually-hidden" },
                    ", ",
                    -1
                    /* CACHED */
                  )),
                  renderSlot(_ctx.$slots, "option-detail", { item: result })
                ],
                2
                /* CLASS */
              )) : createCommentVNode("v-if", true)
            ], 42, _hoisted_10);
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
      ], 10, _hoisted_9),
      createElementVNode(
        "span",
        _hoisted_12,
        toDisplayString(_ctx.open ? $options.feedback || "" : ""),
        1
        /* TEXT */
      )
    ],
    6
    /* CLASS, STYLE */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": ["filter-control", "filter-date-range", "filter-picker", "filter-select"] };
export {
  MAX_SUGGESTIONS,
  SEARCH_DEBOUNCE_MS,
  __hhComponent as default
};
//# sourceMappingURL=PickerFilterControl-B8uF7hZR.js.map
