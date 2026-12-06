/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i as i18n, b as client, a as log, k as getFilterType, f as isRegistered } from "./runtime-CIX9x5Lm.js";
import { openBlock, createElementBlock, toDisplayString, createCommentVNode, createElementVNode, resolveComponent, createBlock, Fragment, renderList, normalizeClass, resolveDynamicComponent, withModifiers, renderSlot, createVNode, Transition, withCtx, withKeys } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
import __hhComponent$4 from "./FilterPicker-9msdNNOJ.js";
import __hhComponent$3 from "./FilterSelect-BbltSLYF.js";
const SINGLE_VALUE_TYPES = ["text", "select", "checkbox", "daterange"];
const DATE_RANGE_PATTERN = /^(\d{4}-\d{2}-\d{2})?\.\.(\d{4}-\d{2}-\d{2})?$/;
const parseDateRange = (value) => {
  const match = DATE_RANGE_PATTERN.exec(String(value ?? ""));
  return match ? { from: match[1] || "", to: match[2] || "" } : { from: "", to: "" };
};
const serializeDateRange = ({ from, to }) => from || to ? `${from || ""}..${to || ""}` : "";
const isMultiple = (filter) => filter.multiple === true && !SINGLE_VALUE_TYPES.includes(filter.type);
const toArray = (value) => Array.isArray(value) ? value.map(String) : String(value).split(",").filter((part) => part !== "");
const defaultValue = (filter) => {
  if (filter.default !== void 0 && filter.default !== null) {
    if (filter.type === "checkbox") {
      return filter.default === true || filter.default === 1 || filter.default === "1";
    }
    return isMultiple(filter) ? toArray(filter.default) : String(filter.default);
  }
  if (filter.type === "checkbox") {
    return false;
  }
  return isMultiple(filter) ? [] : "";
};
const defaultValues = (filters) => Object.fromEntries(filters.map((filter) => [filter.key, defaultValue(filter)]));
const parseValue = (filter, raw) => {
  if (filter.type === "checkbox") {
    return raw === "1" || raw === "true";
  }
  return isMultiple(filter) ? toArray(raw) : String(raw);
};
const serializeValue = (filter, value) => {
  if (filter.type === "checkbox") {
    return value ? "1" : "0";
  }
  return Array.isArray(value) ? value.join(",") : String(value ?? "");
};
const isDefault = (filter, value) => serializeValue(filter, value) === serializeValue(filter, defaultValue(filter));
const sanitizeValue = (filter, value) => {
  if (filter.type === "daterange") {
    return serializeDateRange(parseDateRange(value));
  }
  if (!["select", "picker", "tags"].includes(filter.type) || filter.optionsUrl || !Array.isArray(filter.options)) {
    return value;
  }
  const known = new Set(filter.options.map((option) => String(option.value)));
  if (isMultiple(filter)) {
    return toArray(value ?? []).filter((entry) => known.has(entry));
  }
  const serialized = String(value ?? "");
  return serialized === "" || known.has(serialized) ? value : defaultValue(filter);
};
const sanitizeValues = (filters, values) => {
  const sanitized = { ...values };
  for (const filter of filters) {
    if (filter.key in sanitized) {
      sanitized[filter.key] = sanitizeValue(filter, sanitized[filter.key]);
    }
  }
  return sanitized;
};
const readValues = (filters, search, base = defaultValues(filters)) => {
  const params = new URLSearchParams(search);
  const values = { ...base };
  for (const filter of filters) {
    if (params.has(filter.key)) {
      const raw = isMultiple(filter) ? params.getAll(filter.key).join(",") : params.get(filter.key);
      values[filter.key] = sanitizeValue(filter, parseValue(filter, raw));
    }
  }
  return values;
};
const writeQuery = (filters, values, search) => {
  const params = new URLSearchParams(search);
  for (const filter of filters) {
    const value = values[filter.key];
    if (isDefault(filter, value)) {
      params.delete(filter.key);
    } else {
      params.set(filter.key, serializeValue(filter, value));
    }
  }
  const query = params.toString();
  return query === "" ? "" : `?${query}`;
};
const serializeFixed = (value) => {
  if (typeof value === "boolean") {
    return value ? "1" : "0";
  }
  return Array.isArray(value) ? value.join(",") : String(value ?? "");
};
const fixedSignature = (fixed) => JSON.stringify(Object.keys(fixed || {}).sort().map((key) => [key, serializeFixed(fixed[key])]));
const requestParams = (filters, values, fixed = {}) => {
  const params = {};
  for (const filter of filters) {
    const serialized = serializeValue(filter, values[filter.key]);
    if (filter.type === "checkbox" || serialized !== "") {
      params[filter.key] = serialized;
    }
  }
  for (const [key, value] of Object.entries(fixed || {})) {
    params[key] = serializeFixed(value);
  }
  return params;
};
const _sfc_main$2 = {
  name: "FilterDateRange",
  props: {
    filter: { type: Object, required: true },
    modelValue: { type: String, default: "" },
    inputId: { type: String, required: true }
  },
  emits: ["update:modelValue"],
  computed: {
    range() {
      return parseDateRange(this.modelValue);
    },
    labels() {
      return {
        from: i18n.t("base", "From"),
        to: i18n.t("base", "To")
      };
    }
  },
  methods: {
    title(part) {
      return this.filter.label ? `${this.filter.label}: ${part}` : part;
    },
    change(event, end) {
      if (!event.target.validity.valid) {
        return;
      }
      const { from, to } = { ...this.range, [end]: event.target.value };
      const swap = from && to && from > to;
      this.$emit("update:modelValue", serializeDateRange(swap ? { from: to, to: from } : { from, to }));
    }
  }
};
const _hoisted_1$2 = ["aria-label"];
const _hoisted_2$2 = {
  key: 0,
  class: "filter-date-range-label",
  "aria-hidden": "true"
};
const _hoisted_3$2 = { class: "filter-date-range-fields" };
const _hoisted_4$2 = ["for"];
const _hoisted_5$2 = ["id", "value", "title"];
const _hoisted_6$2 = ["for"];
const _hoisted_7$2 = ["id", "value", "title"];
function _sfc_render$2(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("div", {
    class: "filter-date-range",
    role: "group",
    "aria-label": $props.filter.label || null
  }, [
    $props.filter.label ? (openBlock(), createElementBlock(
      "span",
      _hoisted_2$2,
      toDisplayString($props.filter.label),
      1
      /* TEXT */
    )) : createCommentVNode("v-if", true),
    createElementVNode("span", _hoisted_3$2, [
      createElementVNode("label", {
        class: "visually-hidden",
        for: $props.inputId
      }, toDisplayString($options.labels.from), 9, _hoisted_4$2),
      createElementVNode("input", {
        id: $props.inputId,
        type: "date",
        class: "form-control filter-date-range-input",
        value: $options.range.from,
        min: "1000-01-01",
        max: "9999-12-31",
        title: $options.title($options.labels.from),
        onChange: _cache[0] || (_cache[0] = ($event) => $options.change($event, "from"))
      }, null, 40, _hoisted_5$2),
      _cache[2] || (_cache[2] = createElementVNode(
        "span",
        {
          class: "filter-date-range-separator",
          "aria-hidden": "true"
        },
        "–",
        -1
        /* CACHED */
      )),
      createElementVNode("label", {
        class: "visually-hidden",
        for: `${$props.inputId}-to`
      }, toDisplayString($options.labels.to), 9, _hoisted_6$2),
      createElementVNode("input", {
        id: `${$props.inputId}-to`,
        type: "date",
        class: "form-control filter-date-range-input",
        value: $options.range.to,
        min: "1000-01-01",
        max: "9999-12-31",
        title: $options.title($options.labels.to),
        onChange: _cache[1] || (_cache[1] = ($event) => $options.change($event, "to"))
      }, null, 40, _hoisted_7$2)
    ])
  ], 8, _hoisted_1$2);
}
const __hhComponent$2 = /* @__PURE__ */ _export_sfc(_sfc_main$2, [["render", _sfc_render$2]]);
__hhComponent$2.__hhMeta = { "i18n": ["base"], "uses": [] };
const _sfc_main$1 = {
  name: "FilterControl",
  components: { FilterDateRange: __hhComponent$2, FilterPicker: __hhComponent$4, FilterSelect: __hhComponent$3 },
  props: {
    filter: { type: Object, required: true },
    modelValue: { type: [String, Array, Boolean, Number], default: "" },
    inputId: { type: String, required: true },
    options: { type: Array, default: () => [] },
    loading: { type: Boolean, default: false },
    component: { type: String, default: null },
    // Changed by the bar's `reloadOptions()`: a picker drops the suggestions it loaded.
    reloadKey: { type: Number, default: 0 }
  },
  emits: ["update:modelValue"],
  methods: {
    isTagActive(value) {
      if (this.filter.multiple === true) {
        return value === "" ? this.modelValue.length === 0 : this.modelValue.includes(value);
      }
      return this.modelValue === value;
    },
    toggleTag(value) {
      const current = this.modelValue;
      if (this.filter.multiple !== true) {
        this.$emit("update:modelValue", current === value ? "" : value);
        return;
      }
      if (value === "") {
        this.$emit("update:modelValue", []);
        return;
      }
      this.$emit("update:modelValue", current.includes(value) ? current.filter((v) => v !== value) : [...current, value]);
    }
  }
};
const _hoisted_1$1 = {
  key: 0,
  class: "search-field"
};
const _hoisted_2$1 = ["id", "value", "placeholder", "aria-label"];
const _hoisted_3$1 = ["aria-label"];
const _hoisted_4$1 = {
  key: 0,
  class: "filter-tags-label",
  "aria-hidden": "true"
};
const _hoisted_5$1 = ["aria-pressed", "onClick"];
const _hoisted_6$1 = {
  key: 4,
  class: "filter-check form-check"
};
const _hoisted_7$1 = ["id", "checked"];
const _hoisted_8$1 = ["for"];
function _sfc_render$1(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_FilterSelect = resolveComponent("FilterSelect");
  const _component_FilterPicker = resolveComponent("FilterPicker");
  const _component_FilterDateRange = resolveComponent("FilterDateRange");
  return $props.filter.type === "text" ? (openBlock(), createElementBlock("div", _hoisted_1$1, [
    _cache[6] || (_cache[6] = createElementVNode(
      "i",
      {
        class: "ti ti-search search-field-icon",
        "aria-hidden": "true"
      },
      null,
      -1
      /* CACHED */
    )),
    createElementVNode("input", {
      id: $props.inputId,
      type: "text",
      class: "form-control search-field-input",
      autocomplete: "off",
      value: $props.modelValue,
      placeholder: $props.filter.placeholder || $props.filter.label || "",
      "aria-label": $props.filter.label || $props.filter.placeholder || null,
      onInput: _cache[0] || (_cache[0] = ($event) => _ctx.$emit("update:modelValue", $event.target.value))
    }, null, 40, _hoisted_2$1)
  ])) : $props.filter.type === "select" ? (openBlock(), createBlock(_component_FilterSelect, {
    key: 1,
    id: $props.inputId,
    "model-value": String($props.modelValue ?? ""),
    options: $props.options,
    placeholder: $props.filter.placeholder || "",
    label: $props.filter.label || "",
    loading: $props.loading,
    "onUpdate:modelValue": _cache[1] || (_cache[1] = ($event) => _ctx.$emit("update:modelValue", $event))
  }, null, 8, ["id", "model-value", "options", "placeholder", "label", "loading"])) : $props.filter.type === "picker" ? (openBlock(), createBlock(_component_FilterPicker, {
    key: 2,
    id: $props.inputId,
    "model-value": $props.filter.multiple === true ? Array.isArray($props.modelValue) ? $props.modelValue : [] : String($props.modelValue ?? ""),
    multiple: $props.filter.multiple === true,
    "allow-custom": $props.filter.custom === true,
    options: $props.options,
    "options-url": $props.filter.optionsUrl || null,
    placeholder: $props.filter.placeholder || "",
    label: $props.filter.label || "",
    "reload-key": $props.reloadKey,
    "onUpdate:modelValue": _cache[2] || (_cache[2] = ($event) => _ctx.$emit("update:modelValue", $event))
  }, null, 8, ["id", "model-value", "multiple", "allow-custom", "options", "options-url", "placeholder", "label", "reload-key"])) : $props.filter.type === "tags" ? (openBlock(), createElementBlock("div", {
    key: 3,
    class: "filter-tags",
    role: "group",
    "aria-label": $props.filter.label
  }, [
    $props.filter.label ? (openBlock(), createElementBlock(
      "span",
      _hoisted_4$1,
      toDisplayString($props.filter.label),
      1
      /* TEXT */
    )) : createCommentVNode("v-if", true),
    (openBlock(true), createElementBlock(
      Fragment,
      null,
      renderList($props.options, (option) => {
        return openBlock(), createElementBlock("button", {
          key: option.value,
          type: "button",
          class: normalizeClass(["btn btn-light btn-sm rounded-pill filter-tags-tag", { active: $options.isTagActive(option.value) }]),
          "aria-pressed": $options.isTagActive(option.value) ? "true" : "false",
          onClick: ($event) => $options.toggleTag(option.value)
        }, toDisplayString(option.label), 11, _hoisted_5$1);
      }),
      128
      /* KEYED_FRAGMENT */
    ))
  ], 8, _hoisted_3$1)) : $props.filter.type === "checkbox" ? (openBlock(), createElementBlock("div", _hoisted_6$1, [
    createElementVNode("input", {
      id: $props.inputId,
      class: "form-check-input",
      type: "checkbox",
      checked: $props.modelValue,
      onChange: _cache[3] || (_cache[3] = ($event) => _ctx.$emit("update:modelValue", $event.target.checked))
    }, null, 40, _hoisted_7$1),
    createElementVNode("label", {
      class: "form-check-label",
      for: $props.inputId
    }, toDisplayString($props.filter.label), 9, _hoisted_8$1)
  ])) : $props.filter.type === "daterange" ? (openBlock(), createBlock(_component_FilterDateRange, {
    key: 5,
    filter: $props.filter,
    "model-value": String($props.modelValue ?? ""),
    "input-id": $props.inputId,
    "onUpdate:modelValue": _cache[4] || (_cache[4] = ($event) => _ctx.$emit("update:modelValue", $event))
  }, null, 8, ["filter", "model-value", "input-id"])) : $props.component ? (openBlock(), createBlock(resolveDynamicComponent($props.component), {
    key: 6,
    filter: $props.filter,
    "model-value": $props.modelValue,
    "input-id": $props.inputId,
    "onUpdate:modelValue": _cache[5] || (_cache[5] = ($event) => _ctx.$emit("update:modelValue", $event))
  }, null, 8, ["filter", "model-value", "input-id"])) : createCommentVNode("v-if", true);
}
const __hhComponent$1 = /* @__PURE__ */ _export_sfc(_sfc_main$1, [["render", _sfc_render$1]]);
__hhComponent$1.__hhMeta = { "i18n": ["base"], "uses": ["filter-date-range", "filter-picker", "filter-select"] };
const TEXT_DEBOUNCE_MS = 300;
const ANIMATION_MS = 300;
const CORE_TYPES = ["text", "select", "picker", "tags", "checkbox", "daterange"];
let uid = 0;
const reducedMotion = () => {
  const motion = document.documentElement.getAttribute("data-hh-motion");
  return motion ? motion === "reduce" : typeof window.matchMedia === "function" && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
};
const same = (keys, a, b) => keys.every((key) => JSON.stringify(a?.[key]) === JSON.stringify(b?.[key]));
const keysOf = (filters, fixed) => [.../* @__PURE__ */ new Set([...filters.map((filter) => filter.key), ...Object.keys(fixed || {})])];
const isPanel = (filter) => filter.placement === "panel";
const keySlug = (filter) => String(filter.key).replace(/[^A-Za-z0-9_-]+/g, "-").replace(/^-+|-+$/g, "");
const _sfc_main = {
  name: "FilterBar",
  components: { FilterControl: __hhComponent$1 },
  props: {
    filters: { type: Array, required: true },
    modelValue: { type: Object, default: () => ({}) },
    syncUrl: { type: Boolean, default: true },
    idPrefix: { type: String, default: "filter" },
    /**
     * Values set by the embedding page or component: sent, not rendered, not URL-synced.
     * @since 1.20
     */
    fixed: { type: Object, default: () => ({}) }
  },
  emits: ["update:modelValue"],
  data() {
    const own = this.filters.filter((filter) => !Object.hasOwn(this.fixed, filter.key));
    const base = sanitizeValues(own, { ...defaultValues(this.filters), ...this.modelValue });
    const initial = { ...this.syncUrl ? readValues(own, window.location.search, base) : base, ...this.fixed };
    return {
      draft: initial,
      remoteOptions: {},
      loading: {},
      // Counted up by `reloadOptions()`: the pickers drop the suggestions they loaded.
      optionsVersion: 0,
      // A panel filter set on load opens the panel.
      open: own.some((filter) => isPanel(filter) && !filter.hidden && !isDefault(filter, initial[filter.key])),
      collapsing: false,
      animating: false,
      barId: `filter-bar-${++uid}`
    };
  },
  computed: {
    // The filters the bar owns: every definition whose key is not fixed.
    ownFilters() {
      return this.filters.filter((filter) => !Object.hasOwn(this.fixed, filter.key));
    },
    visibleFilters() {
      return this.ownFilters.filter((filter) => !filter.hidden);
    },
    primaryFilters() {
      return this.visibleFilters.filter((filter) => !isPanel(filter));
    },
    panelFilters() {
      return this.visibleFilters.filter(isPanel);
    },
    hasPanel() {
      return this.panelFilters.length > 0;
    },
    panelId() {
      return `${this.barId}-panel`;
    },
    // The item that stays visible while the bar is collapsed: the first search field.
    keepIndex() {
      return this.primaryFilters.findIndex((filter) => filter.type === "text");
    },
    collapsible() {
      return this.hasPanel || this.primaryFilters.length > (this.keepIndex === -1 ? 0 : 1);
    },
    // The row: the primary filters and the toggle, which follows the kept search field (or
    // leads the row without one).
    rowEntries() {
      const entries = this.primaryFilters.map((filter, index) => ({ key: `filter-${filter.key}`, filter, keep: index === this.keepIndex }));
      if (this.collapsible) {
        entries.splice(Math.max(this.keepIndex, 0) + 1, 0, { key: "toggle", filter: null });
      }
      return entries;
    },
    resettable() {
      return this.visibleFilters.some((filter) => !isDefault(filter, this.draft[filter.key]));
    },
    activePanelCount() {
      return this.panelFilters.filter((filter) => !isDefault(filter, this.draft[filter.key])).length;
    },
    resetLabel() {
      return i18n.t("base", "Clear all filters");
    },
    toggleLabel() {
      return this.open ? i18n.t("base", "Hide filters") : i18n.t("base", "Show filters");
    },
    panelLabel() {
      return i18n.t("base", "Filters");
    },
    activePanelCountLabel() {
      return i18n.t("base", "{count} active", { count: this.activePanelCount });
    }
  },
  watch: {
    draft: "onDraftChange",
    modelValue(value) {
      if (!same(keysOf(this.filters, this.fixed), { ...value, ...this.fixed }, this.applied)) {
        clearTimeout(this.debounceTimer);
        this.applied = { ...sanitizeValues(this.ownFilters, { ...defaultValues(this.filters), ...value }), ...this.fixed };
        this.draft = { ...this.applied };
        this.writeUrl();
        if (!same(keysOf(this.filters, this.fixed), { ...value, ...this.fixed }, this.applied)) {
          this.$emit("update:modelValue", { ...this.applied });
        }
      }
    },
    fixed: {
      deep: true,
      handler(value) {
        const signature = fixedSignature(value);
        if (signature === this.fixedSignature) {
          return;
        }
        const removed = Object.keys(this.appliedFixed).filter((key) => !Object.hasOwn(value, key));
        this.fixedSignature = signature;
        this.appliedFixed = { ...value };
        const draft = { ...this.draft, ...value };
        removed.forEach((key) => {
          const filter = this.filters.find((candidate) => candidate.key === key);
          if (filter) {
            draft[key] = defaultValue(filter);
          } else {
            delete draft[key];
          }
        });
        this.draft = draft;
        this.apply();
      }
    }
  },
  created() {
    this.debounceTimer = null;
    this.applyNow = false;
    this.reportedTypes = /* @__PURE__ */ new Set();
    this.fixedSignature = fixedSignature(this.fixed);
    this.appliedFixed = { ...this.fixed };
    this.applied = { ...this.draft };
    if (!same(keysOf(this.filters, this.fixed), this.applied, this.modelValue)) {
      this.$emit("update:modelValue", { ...this.applied });
    }
    this.reloadOptions();
  },
  mounted() {
    if (typeof ResizeObserver === "function") {
      this.resizeObserver = new ResizeObserver(() => this.sync());
      this.resizeObserver.observe(this.$refs.bar);
    }
  },
  beforeUnmount() {
    clearTimeout(this.debounceTimer);
    clearTimeout(this.settleTimer);
    clearTimeout(this.flipTimer);
    this.resizeObserver?.disconnect();
  },
  methods: {
    setFilter(key, value, { add = false } = {}) {
      const filter = this.ownFilters.find((candidate) => candidate.key === key);
      if (!filter) {
        return false;
      }
      if (add && Array.isArray(this.draft[key])) {
        const current = this.draft[key];
        const added = (Array.isArray(value) ? value : [value]).map(String).filter((entry) => entry !== "" && !current.includes(entry));
        value = [...current, ...added];
      }
      this.applyNow = true;
      this.update(key, sanitizeValue(filter, value));
      return true;
    },
    reset() {
      this.applyNow = true;
      this.draft = { ...defaultValues(this.filters), ...this.fixed };
    },
    reloadOptions() {
      this.ownFilters.filter((filter) => filter.optionsUrl && filter.type !== "picker").forEach((filter) => this.loadOptions(filter));
      this.optionsVersion++;
    },
    inputId(filter) {
      return `${this.idPrefix}-${keySlug(filter)}`;
    },
    itemClass(filter) {
      return ["filter-bar-item", `filter-bar-item-${filter.type}`, `form-search-filter-${keySlug(filter)}`, { "filter-bar-item-wide": filter.wide }];
    },
    // The component registered for a filter's type, once both halves of the registration
    // are there (read from the reactive registry, so a late registration re-renders the bar).
    customType(filter) {
      if (CORE_TYPES.includes(filter.type)) {
        return null;
      }
      const name = getFilterType(filter.type);
      return name && isRegistered(name) ? name : null;
    },
    // `$slots` is not reactive, so this is called from the template, not a computed.
    hasControl(filter) {
      if (CORE_TYPES.includes(filter.type) || this.$slots[`filter-${filter.key}`] || this.customType(filter)) {
        return true;
      }
      if (!this.reportedTypes.has(filter.type)) {
        this.reportedTypes.add(filter.type);
        log.debug(`FilterBar: no component is registered for the filter type "${filter.type}" (filter "${filter.key}") — not rendered`);
      }
      return false;
    },
    loadOptions(filter) {
      this.loading[filter.key] = true;
      client.get(filter.optionsUrl).then((response) => {
        this.remoteOptions[filter.key] = (response.results || []).map((option) => ({
          value: String(option.id),
          label: option.count !== void 0 && option.count !== null ? `${option.name} (${option.count})` : option.name
        }));
      }).catch((response) => {
        log.error(response);
      }).finally(() => {
        this.loading[filter.key] = false;
      });
    },
    isLoading(filter) {
      return this.loading[filter.key] === true;
    },
    optionsOf(filter) {
      return [...filter.options || [], ...this.remoteOptions[filter.key] || []];
    },
    update(key, value) {
      this.draft = { ...this.draft, [key]: value };
    },
    onDraftChange(values) {
      clearTimeout(this.debounceTimer);
      const changed = keysOf(this.filters, this.fixed).filter((key) => JSON.stringify(values[key]) !== JSON.stringify(this.applied[key]));
      if (!changed.length) {
        this.applyNow = false;
        return;
      }
      const changedFilters = this.ownFilters.filter((filter) => changed.includes(filter.key));
      if (changedFilters.some((filter) => !filter.hidden)) {
        const stale = this.ownFilters.filter((filter) => filter.hidden && !isDefault(filter, values[filter.key]));
        if (stale.length) {
          this.draft = { ...values, ...Object.fromEntries(stale.map((filter) => [filter.key, defaultValue(filter)])) };
          return;
        }
      }
      if (!this.applyNow && changedFilters.length === changed.length && changedFilters.every((filter) => filter.type === "text")) {
        this.debounceTimer = setTimeout(() => this.apply(), TEXT_DEBOUNCE_MS);
      } else {
        this.applyNow = false;
        this.apply();
      }
    },
    apply() {
      clearTimeout(this.debounceTimer);
      this.applied = { ...this.draft };
      this.writeUrl();
      this.$emit("update:modelValue", { ...this.applied });
    },
    writeUrl() {
      if (!this.syncUrl) {
        return;
      }
      const { pathname, search, hash } = window.location;
      const path = pathname + writeQuery(this.ownFilters, this.applied, search) + hash;
      window.history.replaceState(this.nextHistoryState(path), "", path);
    },
    // PJAX (jquery.pjax.modified.js) keeps its own state object in `history.state`
    // (`{id, url, title, container, fragment, timeout}`) and compares `state.url` against
    // the current location on `popstate` to detect a same-page navigation - replacing the
    // URL without refreshing that `url` field would leave it pointing at the filter values
    // from before this change. Any other kind of state (none, or a plain object without a
    // `url` string) is passed through unchanged - it is none of this component's business.
    nextHistoryState(path) {
      const state = window.history.state;
      if (!state || typeof state !== "object" || typeof state.url !== "string") {
        return state;
      }
      return { ...state, url: window.location.origin + path };
    },
    toggleElement() {
      const toggle = this.$refs.toggle;
      return Array.isArray(toggle) ? toggle[0] : toggle;
    },
    // CSS owns the breakpoint (a container query), so "does the bar collapse right now?" is
    // answered by whether it shows the funnel toggle, not by a width kept in step with the
    // SCSS. A bar with a panel always opens and closes (the "Filters" toggle is always shown).
    collapsesNow() {
      if (this.hasPanel) {
        return true;
      }
      const toggle = this.toggleElement();
      return Boolean(toggle) && window.getComputedStyle(toggle).display !== "none";
    },
    onToggle() {
      if (this.collapsesNow()) {
        this.setOpen(!this.open);
      }
    },
    onPanelEscape() {
      if (this.open) {
        this.setOpen(false);
        this.toggleElement()?.focus();
      }
    },
    setOpen(open, animate = !reducedMotion()) {
      const bar = this.$refs.bar;
      const from = bar.getBoundingClientRect().height;
      const clear = this.$refs.clear || null;
      const flipping = animate && clear && clear.getClientRects().length > 0;
      const clearFrom = flipping ? clear.getBoundingClientRect() : null;
      const focused = document.activeElement;
      this.collapsing = false;
      this.animating = false;
      this.open = open;
      bar.classList.remove("is-collapsing", "is-animating");
      bar.classList.toggle("is-open", open);
      bar.style.maxHeight = "none";
      const to = bar.getBoundingClientRect().height;
      const clearTo = flipping ? clear.getBoundingClientRect() : null;
      if (!open && focused && bar.contains(focused) && focused.closest(".filter-bar-panel, .filter-bar-item:not([data-filter-bar-keep])")) {
        this.toggleElement()?.focus();
      }
      clearTimeout(this.settleTimer);
      if (!animate) {
        bar.style.maxHeight = open ? "none" : "";
        return;
      }
      this.collapsing = !open;
      this.animating = true;
      bar.classList.toggle("is-collapsing", !open);
      bar.classList.add("is-animating");
      if (flipping) {
        this.flipClear(clear, clearFrom, clearTo, open);
      }
      bar.style.maxHeight = `${from}px`;
      void bar.offsetHeight;
      bar.style.maxHeight = `${to}px`;
      this.settleTimer = setTimeout(() => {
        bar.style.maxHeight = open ? "none" : "";
        this.collapsing = false;
        this.animating = false;
      }, ANIMATION_MS);
    },
    // FLIP the clear X between the row it has when expanded (after the last filter) and the
    // one beside the toggle when collapsed, instead of letting it jump there.
    flipClear(clear, from, to, opening) {
      const dx = from.left - to.left;
      const dy = from.top - to.top;
      if (!dx && !dy) {
        return;
      }
      clear.classList.add("is-flipping");
      clear.style.transform = opening ? `translate(${dx}px, ${dy}px)` : "";
      void clear.offsetHeight;
      clear.style.transform = opening ? "" : `translate(${-dx}px, ${-dy}px)`;
      clearTimeout(this.flipTimer);
      this.flipTimer = setTimeout(() => {
        clear.classList.remove("is-flipping");
        clear.style.transform = "";
      }, ANIMATION_MS);
    },
    // A bar that stops collapsing (grown past the container breakpoint) drops its open state
    // and any inline height, so it cannot be stranded half-open. A bar with a panel keeps
    // it: open means "the panel is shown" at every width.
    sync() {
      if (this.collapsesNow() || !this.open && !this.collapsing) {
        return;
      }
      clearTimeout(this.settleTimer);
      this.setOpen(false, false);
    }
  }
};
const _hoisted_1 = { class: "filter-bar" };
const _hoisted_2 = ["id"];
const _hoisted_3 = ["data-filter-bar-keep"];
const _hoisted_4 = ["aria-expanded", "aria-controls", "aria-label", "title"];
const _hoisted_5 = { class: "filter-bar-toggle-label" };
const _hoisted_6 = {
  key: 0,
  class: "badge rounded-pill filter-bar-count",
  "aria-hidden": "true"
};
const _hoisted_7 = {
  key: 1,
  class: "visually-hidden"
};
const _hoisted_8 = ["aria-label", "title"];
const _hoisted_9 = ["id", "aria-label"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_FilterControl = resolveComponent("FilterControl");
  return openBlock(), createElementBlock("div", _hoisted_1, [
    createElementVNode("form", {
      id: $data.barId,
      ref: "bar",
      class: normalizeClass(["filter-bar-body", { "is-open": $data.open, "is-collapsing": $data.collapsing, "is-animating": $data.animating, "has-panel": $options.hasPanel }]),
      role: "search",
      onSubmit: _cache[3] || (_cache[3] = withModifiers(() => {
      }, ["prevent"]))
    }, [
      (openBlock(true), createElementBlock(
        Fragment,
        null,
        renderList($options.rowEntries, (entry) => {
          return openBlock(), createElementBlock(
            Fragment,
            {
              key: entry.key
            },
            [
              entry.filter && $options.hasControl(entry.filter) ? (openBlock(), createElementBlock("div", {
                key: 0,
                class: normalizeClass($options.itemClass(entry.filter)),
                "data-filter-bar-keep": entry.keep ? "" : null
              }, [
                renderSlot(_ctx.$slots, `filter-${entry.filter.key}`, {
                  filter: entry.filter,
                  value: $data.draft[entry.filter.key],
                  update: (value) => $options.update(entry.filter.key, value)
                }, () => [
                  createVNode(_component_FilterControl, {
                    filter: entry.filter,
                    "model-value": $data.draft[entry.filter.key],
                    "input-id": $options.inputId(entry.filter),
                    options: $options.optionsOf(entry.filter),
                    loading: $options.isLoading(entry.filter),
                    component: $options.customType(entry.filter),
                    "reload-key": $data.optionsVersion,
                    "onUpdate:modelValue": ($event) => $options.update(entry.filter.key, $event)
                  }, null, 8, ["filter", "model-value", "input-id", "options", "loading", "component", "reload-key", "onUpdate:modelValue"])
                ])
              ], 10, _hoisted_3)) : !entry.filter ? (openBlock(), createElementBlock("button", {
                key: 1,
                ref_for: true,
                ref: "toggle",
                type: "button",
                class: normalizeClass(["btn btn-ghost btn-icon-only filter-bar-toggle", { "is-active": $data.open, "filter-bar-toggle-labeled": $options.hasPanel }]),
                "data-filter-bar-toggle": "",
                "aria-expanded": $data.open ? "true" : "false",
                "aria-controls": $options.hasPanel ? $options.panelId : $data.barId,
                "aria-label": $options.hasPanel ? null : $options.toggleLabel,
                title: $options.toggleLabel,
                onClick: _cache[0] || (_cache[0] = (...args) => $options.onToggle && $options.onToggle(...args))
              }, [
                _cache[4] || (_cache[4] = createElementVNode(
                  "i",
                  {
                    class: "ti ti-filter",
                    "aria-hidden": "true"
                  },
                  null,
                  -1
                  /* CACHED */
                )),
                $options.hasPanel ? (openBlock(), createElementBlock(
                  Fragment,
                  { key: 0 },
                  [
                    createElementVNode(
                      "span",
                      _hoisted_5,
                      toDisplayString($options.panelLabel),
                      1
                      /* TEXT */
                    ),
                    $options.activePanelCount ? (openBlock(), createElementBlock(
                      "span",
                      _hoisted_6,
                      toDisplayString($options.activePanelCount),
                      1
                      /* TEXT */
                    )) : createCommentVNode("v-if", true),
                    $options.activePanelCount ? (openBlock(), createElementBlock(
                      "span",
                      _hoisted_7,
                      toDisplayString($options.activePanelCountLabel),
                      1
                      /* TEXT */
                    )) : createCommentVNode("v-if", true)
                  ],
                  64
                  /* STABLE_FRAGMENT */
                )) : createCommentVNode("v-if", true)
              ], 10, _hoisted_4)) : createCommentVNode("v-if", true)
            ],
            64
            /* STABLE_FRAGMENT */
          );
        }),
        128
        /* KEYED_FRAGMENT */
      )),
      createVNode(Transition, { name: "filter-bar-clear" }, {
        default: withCtx(() => [
          $options.resettable ? (openBlock(), createElementBlock("button", {
            key: 0,
            ref: "clear",
            type: "button",
            class: "btn btn-ghost btn-icon-only filter-bar-clear",
            "data-filter-bar-keep": "",
            "data-filter-bar-clear": "",
            "aria-label": $options.resetLabel,
            title: $options.resetLabel,
            onClick: _cache[1] || (_cache[1] = (...args) => $options.reset && $options.reset(...args))
          }, [..._cache[5] || (_cache[5] = [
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
          ])], 8, _hoisted_8)) : createCommentVNode("v-if", true)
        ]),
        _: 1
        /* STABLE */
      }),
      $options.hasPanel ? (openBlock(), createElementBlock("div", {
        key: 0,
        id: $options.panelId,
        ref: "panel",
        class: "filter-bar-panel",
        role: "group",
        "aria-label": $options.panelLabel,
        onKeydown: _cache[2] || (_cache[2] = withKeys((...args) => $options.onPanelEscape && $options.onPanelEscape(...args), ["esc"]))
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.panelFilters, (filter) => {
            return openBlock(), createElementBlock(
              Fragment,
              {
                key: filter.key
              },
              [
                $options.hasControl(filter) ? (openBlock(), createElementBlock(
                  "div",
                  {
                    key: 0,
                    class: normalizeClass($options.itemClass(filter))
                  },
                  [
                    renderSlot(_ctx.$slots, `filter-${filter.key}`, {
                      filter,
                      value: $data.draft[filter.key],
                      update: (value) => $options.update(filter.key, value)
                    }, () => [
                      createVNode(_component_FilterControl, {
                        filter,
                        "model-value": $data.draft[filter.key],
                        "input-id": $options.inputId(filter),
                        options: $options.optionsOf(filter),
                        loading: $options.isLoading(filter),
                        component: $options.customType(filter),
                        "reload-key": $data.optionsVersion,
                        "onUpdate:modelValue": ($event) => $options.update(filter.key, $event)
                      }, null, 8, ["filter", "model-value", "input-id", "options", "loading", "component", "reload-key", "onUpdate:modelValue"])
                    ])
                  ],
                  2
                  /* CLASS */
                )) : createCommentVNode("v-if", true)
              ],
              64
              /* STABLE_FRAGMENT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ], 40, _hoisted_9)) : createCommentVNode("v-if", true)
    ], 42, _hoisted_2)
  ]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": ["filter-control", "filter-date-range", "filter-picker", "filter-select"] };
const FilterBar = /* @__PURE__ */ Object.freeze(/* @__PURE__ */ Object.defineProperty({
  __proto__: null,
  TEXT_DEBOUNCE_MS,
  default: __hhComponent
}, Symbol.toStringTag, { value: "Module" }));
export {
  FilterBar as F,
  TEXT_DEBOUNCE_MS as T,
  __hhComponent as _,
  defaultValues as d,
  fixedSignature as f,
  isDefault as i,
  requestParams as r
};
//# sourceMappingURL=FilterBar-CXe0wkFs.js.map
