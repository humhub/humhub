/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { a as log, n as getPickerImage, o as getPickerSource, b as client, i as i18n } from "./runtime-CIX9x5Lm.js";
import { c as comboboxMixin } from "./comboboxMixin-D6rypoJr.js";
import { openBlock, createElementBlock, normalizeClass, normalizeStyle, createBlock, resolveDynamicComponent, normalizeProps, mergeProps, createCommentVNode, resolveComponent, createElementVNode, Fragment, renderList, toDisplayString, withModifiers, createTextVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const toImage = (value) => {
  if (value === null || value === void 0 || value === "") {
    return null;
  }
  if (typeof value === "object") {
    return typeof value.type === "string" && value.type !== "" ? value : null;
  }
  const text = String(value).trim();
  if (text === "") {
    return null;
  }
  if (text.startsWith("{")) {
    try {
      return toImage(JSON.parse(text));
    } catch (error) {
      return null;
    }
  }
  if (text.includes("<")) {
    log.warn("Picker item image given as HTML is not rendered — give an image description instead", text);
    return null;
  }
  if (text.startsWith("/") || text.startsWith("http")) {
    return { type: "url", url: text };
  }
  if (text.startsWith("#")) {
    return { type: "color", color: text };
  }
  if (text.startsWith("ti-")) {
    return { type: "icon", name: text.slice(3) };
  }
  return { type: "icon", name: text };
};
const NUMBERS = ["maxSelection", "suggested", "minInput", "maxInput", "maxResults", "search"];
const BOOLEANS = ["allowNew", "allowClear", "listed", "required"];
const STRINGS = ["source", "url", "itemKey", "placeholder", "placeholderMore", "label", "newPrefix"];
const camel = (name) => name.replace(/-([a-z])/g, (all, letter) => letter.toUpperCase());
const readBoolean = (value) => value === "" || value === "true" || value === "1";
const readNumber = (value) => {
  if (value === null || value === void 0 || String(value).trim() === "") {
    return void 0;
  }
  const number = Number(value);
  return Number.isNaN(number) ? void 0 : number;
};
const labelOf = (select) => {
  const labels = [...select.labels || []];
  return labels.find((label) => !label.contains(select)) || labels[0] || select.closest("label");
};
const labelText = (label, select) => {
  if (!label.contains(select)) {
    return label.textContent.trim();
  }
  const copy = label.cloneNode(true);
  copy.querySelectorAll("select, .picker-host").forEach((node) => node.remove());
  return copy.textContent.replace(/\s+/g, " ").trim();
};
const readOption = (option) => {
  const image = option.dataset.image ?? (option.dataset.color ? { type: "color", color: option.dataset.color } : null);
  return {
    id: option.value,
    text: option.dataset.text ?? option.textContent.trim(),
    subText: option.dataset.subText ?? null,
    image: typeof image === "string" && image.trim().startsWith("{") ? toImage(image) : image,
    disabled: option.disabled,
    locked: option.hasAttribute("data-locked"),
    group: option.parentElement && option.parentElement.tagName === "OPTGROUP" ? option.parentElement.label : null
  };
};
const readSelection = (select) => [...select.options].filter((option) => option.selected && option.value !== "").map(readOption);
const readConfig = (select) => {
  const config = {};
  let json = {};
  try {
    json = select.dataset.pickerConfig ? JSON.parse(select.dataset.pickerConfig) : {};
  } catch (error) {
    json = {};
  }
  Object.assign(config, json);
  const minimumResultsForSearch = readNumber(select.getAttribute("data-minimum-results-for-search"));
  if (minimumResultsForSearch !== void 0) {
    config.search = minimumResultsForSearch;
  }
  if (select.hasAttribute("data-ui-select2-allow-new")) {
    config.allowNew = true;
  }
  Object.keys(select.dataset).forEach((key) => {
    if (!key.startsWith("picker") || key === "pickerConfig" || key === "pickerBound") {
      return;
    }
    const name = camel(key.slice("picker".length).replace(/^./, (letter) => letter.toLowerCase()));
    const value = select.dataset[key];
    if (NUMBERS.includes(name)) {
      const number = readNumber(value);
      if (number !== void 0) {
        config[name] = number;
      }
    } else if (BOOLEANS.includes(name)) {
      config[name] = readBoolean(value);
    } else if (STRINGS.includes(name)) {
      config[name] = value;
    }
  });
  const hasSource = !!(config.source || config.url);
  const selection = readSelection(select);
  const label = labelOf(select);
  config.multiple = select.multiple;
  config.disabled = select.disabled;
  config.invalid = select.classList.contains("is-invalid");
  config.required = config.required || select.required || select.getAttribute("aria-required") === "true";
  config.autofocus = select.autofocus;
  config.label = config.label || (label ? labelText(label, select) : "") || select.getAttribute("aria-label") || "";
  config.options = hasSource ? [] : [...select.options].map(readOption);
  config.initialItems = selection;
  config.modelValue = select.multiple ? selection.map((item) => item.id) : selection[0]?.id ?? "";
  config.allowClear = config.allowClear ?? [...select.options].some((option) => option.value === "");
  config.name = null;
  return config;
};
const pruneAfterReset = (select, initialValues) => {
  [...select.options].filter((option) => !option.selected && !option.defaultSelected).forEach((option) => option.remove());
  const position = (option) => {
    const index = initialValues.indexOf(option.value);
    return index < 0 ? initialValues.length : index;
  };
  [...select.options].sort((a, b) => position(a) - position(b)).forEach((option) => select.appendChild(option));
};
const describeImage = (image) => image && typeof image === "object" ? JSON.stringify(image) : null;
const writeSelection = (select, items, { prune }) => {
  const ids = items.map((item) => item.id);
  const before = [...select.selectedOptions].map((option) => option.value).join("\n");
  const byValue = new Map([...select.options].map((option) => [option.value, option]));
  items.forEach((item) => {
    let option = byValue.get(item.id);
    if (!option) {
      option = select.ownerDocument.createElement("option");
      option.value = item.id;
      option.textContent = item.text;
      option.dataset.text = item.text;
      if (item.subText) {
        option.dataset.subText = item.subText;
      }
      const image = describeImage(item.image);
      if (image) {
        option.dataset.image = image;
      }
    }
    if (prune || !option.parentNode) {
      select.appendChild(option);
    }
  });
  [...select.options].forEach((option) => {
    const chosen = ids.includes(option.value);
    if (!chosen && prune && !option.defaultSelected && option.value !== "") {
      option.remove();
      return;
    }
    option.selected = chosen;
  });
  if (!select.multiple && ids.length === 0) {
    let empty = [...select.options].find((option) => option.value === "");
    if (!empty) {
      empty = select.ownerDocument.createElement("option");
      empty.value = "";
      select.prepend(empty);
    }
    empty.selected = true;
  }
  if ([...select.selectedOptions].map((option) => option.value).join("\n") !== before) {
    select.dispatchEvent(new Event("change", { bubbles: true }));
  }
};
const _sfc_main$1 = {
  name: "PickerImage",
  props: {
    image: { type: Object, default: null },
    size: { type: Number, default: 24 }
  },
  computed: {
    registered() {
      return this.image ? getPickerImage(this.image.type) : null;
    },
    kind() {
      if (!this.image) {
        return null;
      }
      if (["icon", "color", "url"].includes(this.image.type)) {
        return this.image.type;
      }
      return this.registered ? "registered" : null;
    },
    iconClass() {
      const name = String(this.image.name || "");
      return name.startsWith("fa-") ? ["fa", name] : ["ti", `ti-${name}`];
    }
  }
};
const _hoisted_1$1 = ["src", "width", "height"];
function _sfc_render$1(_ctx, _cache, $props, $setup, $data, $options) {
  return $options.kind === "icon" ? (openBlock(), createElementBlock(
    "i",
    {
      key: 0,
      class: normalizeClass($options.iconClass),
      "aria-hidden": "true"
    },
    null,
    2
    /* CLASS */
  )) : $options.kind === "color" ? (openBlock(), createElementBlock(
    "span",
    {
      key: 1,
      class: "picker-color",
      style: normalizeStyle({ backgroundColor: $props.image.color }),
      "aria-hidden": "true"
    },
    null,
    4
    /* STYLE */
  )) : $options.kind === "url" ? (openBlock(), createElementBlock("img", {
    key: 2,
    src: $props.image.url,
    width: $props.size,
    height: $props.size,
    class: "rounded",
    alt: ""
  }, null, 8, _hoisted_1$1)) : $options.kind === "registered" ? (openBlock(), createBlock(
    resolveDynamicComponent($options.registered.component),
    normalizeProps(mergeProps({ key: 3 }, $options.registered.toProps($props.image, $props.size))),
    null,
    16
    /* FULL_PROPS */
  )) : createCommentVNode("v-if", true);
}
const __hhComponent$1 = /* @__PURE__ */ _export_sfc(_sfc_main$1, [["render", _sfc_render$1]]);
__hhComponent$1.__hhMeta = { "i18n": [], "uses": [] };
const fold = (text) => String(text).normalize("NFD").replace(/\p{M}/gu, "").toLocaleLowerCase();
const matches = (text, term) => term === "" || fold(text).includes(fold(term));
const normalizeItem = (raw, itemKey = "id") => ({
  id: String(raw[itemKey] ?? raw.id),
  text: String(raw.text ?? raw.title ?? raw.displayName ?? raw.name ?? raw.id),
  subText: raw.subText ?? raw.displayNameSub ?? null,
  image: toImage(raw.image),
  disabled: raw.disabled === true,
  locked: raw.locked === true
});
const hasKey = (raw, itemKey) => !!raw && (raw[itemKey] ?? raw.id) !== void 0 && (raw[itemKey] ?? raw.id) !== null;
const staticSource = (items) => {
  const all = items.map((item) => normalizeItem(item));
  return {
    remote: false,
    newImage: null,
    search: (term) => Promise.resolve(all.filter((item) => matches(item.text, term)))
  };
};
const answerList = (response) => {
  if (Array.isArray(response)) {
    return response;
  }
  if (response && Array.isArray(response.data)) {
    return response.data;
  }
  if (response && Array.isArray(response.results)) {
    return response.results;
  }
  return [];
};
const legacySource = (url, itemKey = "id") => ({
  remote: true,
  newImage: null,
  search: (term) => client.get(`${url}${url.includes("?") ? "&" : "?"}keyword=${encodeURIComponent(term)}`).then((response) => answerList(response).filter((raw) => hasKey(raw, itemKey)).map((raw) => normalizeItem(raw, itemKey)))
});
const createSource = ({ source = null, url = null, options = [], itemKey = "id", params = {} } = {}) => {
  if (source) {
    const factory = getPickerSource(source);
    if (factory) {
      const named = factory({ itemKey, params });
      return {
        remote: true,
        newImage: named.newImage ?? null,
        search: (term) => Promise.resolve(named.search(term)).then((items) => (Array.isArray(items) ? items : []).filter((item) => hasKey(item, itemKey)).map((item) => normalizeItem(item, itemKey)))
      };
    }
    log.warn(`Picker source "${source}" is not registered — the picker offers its static options only`);
    return staticSource(options);
  }
  return url ? legacySource(url, itemKey) : staticSource(options);
};
const SEARCH_DEBOUNCE_MS = 250;
const DEFAULT_REMOTE_RESULTS = 8;
const RENDER_STEP = 200;
let uid = 0;
const toIds = (value) => (Array.isArray(value) ? value : [value]).filter((id) => id !== null && id !== void 0).map(String).filter((id) => id !== "");
const sameIds = (a, b) => a.length === b.length && a.every((id, index) => id === b[index]);
const format = (text, params) => String(text).replace(/\{(\w+)\}/g, (all, name) => params[name] ?? all);
const DEFAULT_MESSAGES = {
  noResults: () => i18n.t("base", "No results found!"),
  inputTooShort: ({ n }) => i18n.t("base", "Please enter at least {n} characters.", { n }),
  maximumSelected: ({ n }) => i18n.t("base", "You cannot choose more than {n}.", { n }),
  loading: () => i18n.t("base", "Loading..."),
  error: () => i18n.t("base", "The results could not be loaded."),
  locked: () => i18n.t("base", "You are not allowed to remove this item."),
  add: ({ text }) => i18n.t("base", "Add: “{text}”", { text }),
  remove: ({ label }) => i18n.t("base", "Remove {label}", { label }),
  clear: () => i18n.t("base", "Clear selection")
};
const _sfc_main = {
  name: "PickerInput",
  components: { PickerImage: __hhComponent$1 },
  mixins: [comboboxMixin],
  props: {
    modelValue: { type: [String, Number, Array], default: "" },
    multiple: { type: Boolean, default: false },
    maxSelection: { type: Number, default: 0 },
    source: { type: String, default: null },
    url: { type: String, default: null },
    sourceParams: { type: Object, default: () => ({}) },
    itemKey: { type: String, default: "id" },
    options: { type: Array, default: () => [] },
    initialItems: { type: Array, default: () => [] },
    defaultResults: { type: Array, default: () => [] },
    suggested: { type: Number, default: 0 },
    minInput: { type: Number, default: 0 },
    maxInput: { type: Number, default: 0 },
    maxResults: { type: Number, default: null },
    search: { type: Number, default: 5 },
    allowNew: { type: Boolean, default: false },
    newPrefix: { type: String, default: "" },
    allowClear: { type: Boolean, default: true },
    listed: { type: Boolean, default: false },
    lockedIds: { type: Array, default: () => [] },
    disabledIds: { type: Array, default: () => [] },
    placeholder: { type: String, default: "" },
    placeholderMore: { type: String, default: "" },
    label: { type: String, default: "" },
    describedBy: { type: String, default: null },
    disabled: { type: Boolean, default: false },
    required: { type: Boolean, default: false },
    invalid: { type: Boolean, default: false },
    autofocus: { type: Boolean, default: false },
    messages: { type: Object, default: () => ({}) },
    id: { type: String, default: null },
    name: { type: String, default: null },
    selectId: { type: String, default: null }
  },
  emits: ["update:modelValue"],
  data() {
    const key = ++uid;
    return {
      chosen: [],
      renderLimit: RENDER_STEP,
      query: "",
      editing: false,
      results: [],
      // The term the current `results` answer (`null`: none).
      resultsTerm: null,
      loading: false,
      failed: false,
      remote: false,
      // Native mode: the config read from the `<select>`, and its live state.
      nativeConfig: null,
      nativeDisabled: false,
      nativeInvalid: false,
      nativeDescribedBy: null,
      select: null,
      listboxId: `picker-input-${key}-listbox`,
      fallbackId: `picker-input-${key}`
    };
  },
  computed: {
    // The effective settings: the props, overridden by what a native `<select>` says.
    cfg() {
      return this.nativeConfig ? { ...this.$props, ...this.nativeConfig } : this.$props;
    },
    inputId() {
      return this.cfg.id || this.fallbackId;
    },
    hasSource() {
      return !!(this.cfg.source || this.cfg.url);
    },
    mode() {
      if (this.cfg.multiple && this.cfg.maxSelection !== 1) {
        return "multiple";
      }
      return this.hasSource || this.cfg.multiple ? "single" : "select";
    },
    isDisabled() {
      return this.cfg.disabled || this.nativeDisabled;
    },
    isInvalid() {
      return this.cfg.invalid || this.nativeInvalid;
    },
    staticItems() {
      return this.cfg.options.filter((option) => String(option.id) !== "").map((option) => this.withFlags({ ...normalizeItem(option), group: option.group ?? null }));
    },
    // The text of an empty option (`prompt`) of an enhanced select, its placeholder.
    emptyText() {
      const empty = this.cfg.options.find((option) => String(option.id) === "");
      return empty ? String(empty.text ?? "") : "";
    },
    searchable() {
      if (this.mode !== "select") {
        return true;
      }
      if (this.cfg.search < 0) {
        return false;
      }
      return this.staticItems.length >= this.cfg.search;
    },
    term() {
      return this.query.trim();
    },
    chosenIds() {
      return this.chosen.map((item) => item.id);
    },
    limitReached() {
      return this.mode === "multiple" && this.cfg.maxSelection > 0 && this.chosen.length >= this.cfg.maxSelection;
    },
    staticLimit() {
      return this.cfg.maxResults ?? 0;
    },
    offered() {
      if (this.limitReached) {
        return [];
      }
      let list = this.remote ? this.results : this.staticItems.filter((item) => matches(item.text, this.editing ? this.term : ""));
      if (this.mode === "multiple") {
        list = list.filter((item) => !this.chosenIds.includes(item.id));
      }
      const limit = this.remote ? this.remoteLimit(this.resultsTerm) : this.staticLimit;
      return limit > 0 ? list.slice(0, limit) : list;
    },
    newChoice() {
      if (!this.cfg.allowNew || this.limitReached || this.term.length < Math.max(this.cfg.minInput, 1)) {
        return null;
      }
      const text = this.term.toLocaleLowerCase();
      if ([...this.offered, ...this.chosen].some((item) => item.text.toLocaleLowerCase() === text)) {
        return null;
      }
      return {
        id: `${this.cfg.newPrefix}${this.term}`,
        text: this.term,
        subText: null,
        image: { type: "icon", name: "circle-plus" },
        disabled: false,
        locked: false,
        isNew: true
      };
    },
    choices() {
      return this.newChoice ? [...this.offered, this.newChoice] : this.offered;
    },
    comboboxOptions() {
      return this.choices;
    },
    // One size per list: larger once an option has a sub text (two lines).
    optionImageSize() {
      return this.choices.some((item) => item.subText) ? 40 : 32;
    },
    rows() {
      const rows = [];
      let group = null;
      this.choices.forEach((item, index) => {
        if (index >= this.renderLimit) {
          return;
        }
        if (item.group && item.group !== group) {
          group = item.group;
          rows.push({ key: `group:${group}`, header: group });
        }
        rows.push({ key: `${item.isNew ? "new" : "item"}:${item.id}`, item, index });
      });
      return rows;
    },
    feedback() {
      if (this.limitReached) {
        return this.msg("maximumSelected", { n: this.cfg.maxSelection });
      }
      if (this.choices.length) {
        return null;
      }
      if (this.loading) {
        return this.msg("loading");
      }
      if (this.failed) {
        return this.msg("error");
      }
      if (this.remote && this.term.length < this.cfg.minInput) {
        return this.msg("inputTooShort", { n: this.cfg.minInput });
      }
      if (this.remote && this.term === "") {
        return null;
      }
      return this.msg("noResults");
    },
    inputText() {
      if (this.mode === "multiple" || this.editing) {
        return this.query;
      }
      return this.chosen.length ? this.chosen[0].text : "";
    },
    inputPlaceholder() {
      if (this.mode === "multiple") {
        return this.chosen.length ? this.cfg.placeholderMore : this.cfg.placeholder || this.emptyText;
      }
      if (this.editing && this.chosen.length) {
        return this.chosen[0].text;
      }
      return this.cfg.placeholder || this.emptyText;
    },
    accessibleName() {
      return this.cfg.label || this.cfg.placeholder || null;
    },
    activeDescendant() {
      return this.open && this.activeIndex >= 0 && this.activeIndex < this.choices.length ? this.optionId(this.activeIndex) : null;
    },
    clearable() {
      if (this.isDisabled || !this.chosen.some((item) => !item.locked)) {
        return false;
      }
      return this.mode !== "select" || this.cfg.allowClear;
    },
    hiddenName() {
      return this.cfg.multiple && this.chosen.length ? `${this.cfg.name}[]` : this.cfg.name;
    },
    hiddenValues() {
      return this.chosen.length ? this.chosenIds : [""];
    },
    rootClass() {
      return {
        "is-open": this.open,
        "has-selection": this.chosen.length > 0,
        "is-disabled": this.isDisabled,
        "is-loading": this.loading,
        "is-multiple": this.mode === "multiple",
        "is-single": this.mode === "single",
        "is-select": this.mode === "select",
        "is-listed": this.cfg.listed,
        "is-required": this.cfg.required,
        "is-drop-up": this.dropUp,
        "is-editing": this.editing
      };
    }
  },
  watch: {
    modelValue(value) {
      if (this.select) {
        return;
      }
      const ids = toIds(value).slice(0, this.mode === "multiple" ? void 0 : 1);
      if (!sameIds(ids, this.chosenIds)) {
        this.chosen = this.lockedFirst(this.itemsFor(ids));
      }
    },
    isDisabled(disabled) {
      if (disabled) {
        this.close();
      }
    },
    activeIndex(index) {
      if (index >= this.renderLimit) {
        this.renderLimit = index + RENDER_STEP;
      }
    },
    term() {
      this.renderLimit = RENDER_STEP;
    },
    choices(choices) {
      if (this.activeIndex >= choices.length) {
        this.activeIndex = choices.length - 1;
      }
      if (this.open && this.editing && this.activeIndex < 0 && choices.length) {
        this.activeIndex = 0;
      }
    },
    comboboxOptions() {
      this.$nextTick(() => this.placeDrawer());
    },
    feedback() {
      this.$nextTick(() => this.placeDrawer());
    }
  },
  created() {
    this.known = /* @__PURE__ */ new Map();
    this.pendingEnter = null;
    this.cache = /* @__PURE__ */ new Map();
    this.seq = 0;
    this.timer = null;
    this.initNative();
    this.sourceImpl = createSource({
      source: this.cfg.source,
      url: this.cfg.url,
      options: this.cfg.options,
      itemKey: this.cfg.itemKey,
      params: this.cfg.sourceParams
    });
    this.remote = this.sourceImpl.remote;
    this.remember(this.staticItems);
    this.remember(this.cfg.initialItems.map((item) => this.withFlags(normalizeItem(item))));
    this.remember(this.cfg.defaultResults.map((item) => this.withFlags(normalizeItem(item))));
    if (!this.select) {
      const ids = toIds(this.modelValue).slice(0, this.mode === "multiple" ? void 0 : 1);
      this.chosen = this.lockedFirst(this.itemsFor(ids));
    }
  },
  mounted() {
    this.mountNative();
    if (this.cfg.autofocus) {
      this.$refs.input?.focus();
    }
  },
  beforeUnmount() {
    clearTimeout(this.timer);
    this.unmountNative();
  },
  methods: {
    // Native mode: binds to the `<select>` of `selectId` (picker/nativeSelect.js). Runs in
    // `created()` before the source is created, so `cfg` holds the select's settings there.
    initNative() {
      if (!this.selectId) {
        return;
      }
      this.select = document.getElementById(this.selectId);
      if (!this.select) {
        log.error(`PickerInput: no <select id="${this.selectId}">`);
        return;
      }
      const { modelValue, initialItems, disabled, invalid, ...config } = readConfig(this.select);
      this.nativeConfig = config;
      this.initialValues = [...this.select.options].map((option) => option.value);
      this.nativeDisabled = this.select.disabled;
      this.nativeInvalid = this.select.classList.contains("is-invalid");
      this.nativeDescribedBy = this.select.getAttribute("aria-describedby");
      this.chosen = this.nativeItems(initialItems);
    },
    // The items read from the `<select>`, their images as descriptions.
    nativeItems(items) {
      return this.lockedFirst(items.map((item) => this.withFlags({ ...item, image: toImage(item.image) })));
    },
    mountNative() {
      const select = this.select;
      if (!select) {
        return;
      }
      this.nativeAttributes = Object.fromEntries(["tabindex", "aria-hidden", "autofocus"].map((name) => [name, select.getAttribute(name)]));
      select.classList.add("visually-hidden");
      select.setAttribute("tabindex", "-1");
      select.setAttribute("aria-hidden", "true");
      select.removeAttribute("autofocus");
      this.onNativeChange = () => {
        if (this.writing) {
          return;
        }
        if (!this.hasSource) {
          this.nativeConfig = { ...this.nativeConfig, options: [...select.options].map(readOption) };
          this.remember(this.staticItems);
        }
        this.chosen = this.nativeItems(readSelection(select));
        this.remember(this.chosen);
      };
      this.onNativeReset = () => {
        this.resetTimer = setTimeout(() => {
          if (this.hasSource) {
            pruneAfterReset(select, this.initialValues);
          }
          this.onNativeChange();
        }, 0);
      };
      if (window.jQuery) {
        window.jQuery(select).on("change.picker", this.onNativeChange);
      } else {
        select.addEventListener("change", this.onNativeChange);
      }
      this.nativeForm = select.form;
      this.nativeForm?.addEventListener("reset", this.onNativeReset);
      this.observer = new MutationObserver((mutations) => {
        this.nativeDisabled = select.disabled;
        this.nativeInvalid = select.classList.contains("is-invalid");
        this.nativeDescribedBy = select.getAttribute("aria-describedby");
        if (mutations.some((mutation) => mutation.type === "childList")) {
          this.followNativeOptions();
        }
      });
      this.observer.observe(select, { attributes: true, attributeFilter: ["disabled", "class", "aria-describedby"], childList: true, subtree: true });
      const label = labelOf(select);
      if (label) {
        this.labelEl = label;
        this.onLabelClick = (event) => {
          event.preventDefault();
          if (!this.$refs.root?.contains(event.target)) {
            this.$refs.input?.focus();
          }
        };
        label.addEventListener("click", this.onLabelClick);
      }
    },
    unmountNative() {
      const select = this.select;
      if (!select) {
        return;
      }
      if (window.jQuery) {
        window.jQuery(select).off("change.picker", this.onNativeChange);
      } else {
        select.removeEventListener("change", this.onNativeChange);
      }
      this.nativeForm?.removeEventListener("reset", this.onNativeReset);
      clearTimeout(this.resetTimer);
      this.observer?.disconnect();
      this.labelEl?.removeEventListener("click", this.onLabelClick);
      if (select.isConnected) {
        select.classList.remove("visually-hidden");
        Object.entries(this.nativeAttributes).forEach(([name, value]) => value === null ? select.removeAttribute(name) : select.setAttribute(name, value));
        delete select.dataset.pickerBound;
      }
    },
    followNativeOptions() {
      if (!this.select || this.writing) {
        return;
      }
      if (!this.hasSource) {
        this.nativeConfig = { ...this.nativeConfig, options: [...this.select.options].map(readOption) };
        this.remember(this.staticItems);
      }
      this.followNativeSelection();
    },
    // Reads the selection of the `<select>` when it differs from the chosen items as a set (an
    // enhanced select keeps its option order, the chips the chosen one).
    followNativeSelection() {
      const items = readSelection(this.select);
      if (items.length !== this.chosenIds.length || items.some((item) => !this.chosenIds.includes(item.id))) {
        this.chosen = this.nativeItems(items);
        this.remember(this.chosen);
      }
    },
    writeNative(items) {
      if (!this.select) {
        return;
      }
      this.writing = true;
      try {
        writeSelection(this.select, items, { prune: this.hasSource });
      } finally {
        this.writing = false;
      }
      this.followNativeSelection();
    },
    msg(key, params = {}) {
      const given = this.cfg.messages[key];
      return typeof given === "string" && given !== "" ? format(given, params) : DEFAULT_MESSAGES[key](params);
    },
    withFlags(item) {
      return {
        ...item,
        locked: item.locked || this.cfg.lockedIds.map(String).includes(item.id),
        disabled: item.disabled || this.cfg.disabledIds.map(String).includes(item.id)
      };
    },
    remember(items) {
      items.forEach((item) => this.known.set(item.id, item));
    },
    itemsFor(ids) {
      return ids.map((id) => this.known.get(id) || this.chosen.find((item) => item.id === id) || this.withFlags(normalizeItem({ id, text: id })));
    },
    lockedFirst(items) {
      return [...items.filter((item) => item.locked), ...items.filter((item) => !item.locked)];
    },
    isChosen(id) {
      return this.chosenIds.includes(id);
    },
    highlight(item) {
      if (item.isNew) {
        return [{ text: this.msg("add", { text: item.text }), match: false }];
      }
      const term = this.editing ? this.term : "";
      const at = term === "" ? -1 : item.text.toLocaleLowerCase().indexOf(term.toLocaleLowerCase());
      if (at < 0) {
        return [{ text: item.text, match: false }];
      }
      return [
        { text: item.text.slice(0, at), match: false },
        { text: item.text.slice(at, at + term.length), match: true },
        { text: item.text.slice(at + term.length), match: false }
      ].filter((part) => part.text !== "");
    },
    commit(items) {
      if (this.isDisabled) {
        return;
      }
      this.chosen = items;
      this.remember(items);
      this.writeNative(items);
      this.$emit("update:modelValue", this.cfg.multiple ? [...this.chosenIds] : this.chosenIds[0] ?? "");
    },
    choose(item) {
      if (!item || item.disabled) {
        return;
      }
      const chosenItem = item.isNew ? { ...item, isNew: false, image: this.sourceImpl?.newImage ?? null } : item;
      if (this.mode === "multiple") {
        if (!this.isChosen(item.id)) {
          this.commit([...this.chosen, chosenItem]);
        }
        this.query = "";
        this.runSearch();
        this.$refs.input?.focus();
        return;
      }
      this.close();
      if (this.chosenIds[0] !== item.id && !this.chosen[0]?.locked) {
        this.commit([chosenItem]);
      }
    },
    remove(id) {
      const item = this.chosen.find((entry) => entry.id === id);
      if (!item || item.locked || this.isDisabled) {
        return;
      }
      this.commit(this.chosen.filter((entry) => entry.id !== id));
      this.$refs.input?.focus();
    },
    clear() {
      this.query = "";
      this.editing = false;
      this.commit(this.chosen.filter((item) => item.locked));
      this.$refs.input?.focus();
    },
    runSearch() {
      if (!this.remote) {
        return;
      }
      clearTimeout(this.timer);
      this.failed = false;
      const term = this.term;
      if (term === "") {
        this.suggest();
        return;
      }
      if (term.length < this.cfg.minInput) {
        this.seq++;
        this.loading = false;
        this.setResults(null, []);
        return;
      }
      if (this.cache.has(term)) {
        this.seq++;
        this.loading = false;
        this.setResults(term, this.cache.get(term));
        return;
      }
      const seq = ++this.seq;
      this.loading = true;
      this.setResults(null, []);
      this.timer = setTimeout(() => this.load(term, seq), SEARCH_DEBOUNCE_MS);
    },
    // What the list shows before anything is typed (remote sources).
    suggest() {
      this.seq++;
      this.loading = false;
      if (this.cfg.defaultResults.length) {
        this.setResults("", this.cfg.defaultResults.map((item) => this.withFlags(normalizeItem(item))));
        return;
      }
      if (this.remoteLimit("") === 0) {
        this.setResults("", []);
        return;
      }
      if (this.cache.has("")) {
        this.setResults("", this.cache.get(""));
        return;
      }
      this.load("", ++this.seq);
    },
    // How many items of the answer to `term` are listed: the suggestions for the empty term
    // (`suggested`, else the remote limit when no input is required), `maxResults` (8) else.
    remoteLimit(term) {
      const max = this.cfg.maxResults ?? DEFAULT_REMOTE_RESULTS;
      if (term !== "") {
        return max;
      }
      if (this.cfg.defaultResults.length) {
        return Infinity;
      }
      if (this.cfg.suggested > 0) {
        return this.cfg.suggested;
      }
      return this.cfg.minInput === 0 ? max : 0;
    },
    // Enter pressed on the new item before the answer came: an offered item of the typed
    // name is chosen, else the new item.
    chooseTypedText() {
      this.pendingEnter = null;
      const text = this.term.toLocaleLowerCase();
      this.choose(this.offered.find((item) => item.text.toLocaleLowerCase() === text) ?? this.newChoice);
    },
    setResults(term, list) {
      this.resultsTerm = term;
      this.results = list;
    },
    load(term, seq) {
      this.loading = true;
      new Promise((resolve) => {
        resolve(this.sourceImpl.search(term));
      }).then((items) => {
        if (seq !== this.seq) {
          return;
        }
        const list = items.map((item) => this.withFlags(item));
        this.cache.set(term, list);
        this.remember(list);
        this.setResults(term, list);
        if (this.pendingEnter === term) {
          this.chooseTypedText();
        }
      }).catch((error) => {
        if (seq !== this.seq) {
          return;
        }
        this.failed = true;
        this.setResults(null, []);
        log.error(error);
        if (this.pendingEnter === term) {
          this.chooseTypedText();
        }
      }).finally(() => {
        if (seq === this.seq) {
          this.loading = false;
        }
      });
    },
    // Whether the listed results answer another term than the current one.
    resultsStale() {
      return this.remote && this.resultsTerm !== this.term && !this.loading;
    },
    // Near the end of the rendered rows: the next ones.
    onListScroll(event) {
      const list = event.target;
      if (this.renderLimit < this.choices.length && list.scrollTop + list.clientHeight >= list.scrollHeight - 100) {
        this.renderLimit += RENDER_STEP;
      }
    },
    onFocus() {
      if (!this.isDisabled && this.resultsStale()) {
        this.runSearch();
      }
    },
    // The input of a single picker / searchable select shows the chosen label: typing
    // replaces it instead of being appended to it — the browser inserts into an emptied input.
    onBeforeInput(event) {
      if (this.mode !== "multiple" && this.searchable && !this.editing && event.target.value !== "") {
        event.target.value = "";
      }
    },
    // Leaving the closed control drops typed text (after Escape, say) — the value shows again.
    onBlur() {
      if (!this.open) {
        this.close();
      }
    },
    onFieldClick() {
      if (this.isDisabled) {
        return;
      }
      this.$refs.input?.focus();
      if (this.open && this.mode === "select") {
        this.hide();
        return;
      }
      this.show(-1);
    },
    onInput(event) {
      this.pendingEnter = null;
      this.query = event.target.value;
      this.editing = true;
      this.runSearch();
      this.show(0);
      this.activeIndex = 0;
    },
    show(activeIndex = -1) {
      if (this.isDisabled || this.open) {
        return;
      }
      this.open = true;
      this.activeIndex = activeIndex;
      this.bindOutside();
      if (this.resultsStale()) {
        this.runSearch();
      }
    },
    hide() {
      if (!this.open) {
        return;
      }
      this.open = false;
      this.activeIndex = -1;
      this.unbindOutside();
    },
    close() {
      this.pendingEnter = null;
      clearTimeout(this.timer);
      if (this.loading) {
        this.seq++;
        this.loading = false;
      }
      this.query = "";
      this.editing = false;
      this.hide();
    },
    typeAhead(char) {
      const count = this.choices.length;
      if (!count) {
        return;
      }
      if (!this.open) {
        this.show(-1);
      }
      for (let step = 1; step <= count; step++) {
        const index = (this.activeIndex + step + count) % count;
        if (this.choices[index].text.toLocaleLowerCase().startsWith(char.toLocaleLowerCase())) {
          this.moveTo(index);
          return;
        }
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
          event.preventDefault();
          if (!this.open) {
            this.show(0);
          } else {
            const item = this.choices[this.activeIndex];
            if (item?.isNew && this.remote && !this.failed && this.resultsTerm !== this.term) {
              this.pendingEnter = this.term;
              break;
            }
            this.choose(item);
          }
          break;
        case "Escape":
          if (this.open || this.query !== "") {
            event.preventDefault();
            event.stopPropagation();
            if (this.open) {
              this.hide();
            } else {
              this.close();
            }
          }
          break;
        case "Backspace":
          if (this.mode === "multiple" && this.query === "") {
            const lastRemovable = [...this.chosen].reverse().find((item) => !item.locked);
            if (lastRemovable) {
              event.preventDefault();
              this.remove(lastRemovable.id);
            }
          }
          break;
        case "Tab":
          this.close();
          break;
        default:
          if (!this.searchable && event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
            this.typeAhead(event.key);
          }
      }
    }
  }
};
const _hoisted_1 = ["data-value", "title"];
const _hoisted_2 = { class: "picker-chip-label" };
const _hoisted_3 = ["aria-label", "title", "onClick"];
const _hoisted_4 = ["id", "aria-expanded", "aria-controls", "aria-activedescendant", "aria-label", "aria-describedby", "aria-busy", "aria-invalid", "aria-required", "placeholder", "value", "readonly", "aria-disabled", "autofocus", "maxlength"];
const _hoisted_5 = {
  key: 0,
  class: "spinner-border spinner-border-sm select-menu-spinner",
  "aria-hidden": "true"
};
const _hoisted_6 = {
  key: 1,
  class: "ti ti-chevron-down select-menu-chevron",
  "aria-hidden": "true"
};
const _hoisted_7 = ["aria-label", "title"];
const _hoisted_8 = ["id", "aria-label", "aria-multiselectable", "aria-busy"];
const _hoisted_9 = {
  key: 0,
  class: "dropdown-header",
  role: "presentation"
};
const _hoisted_10 = ["id", "aria-selected", "aria-disabled", "onClick", "onMousemove"];
const _hoisted_11 = { class: "picker-option-text" };
const _hoisted_12 = { class: "picker-option-label" };
const _hoisted_13 = { key: 0 };
const _hoisted_14 = {
  key: 0,
  class: "picker-option-subtext"
};
const _hoisted_15 = {
  key: 0,
  class: "dropdown-item-text select-menu-feedback",
  role: "presentation"
};
const _hoisted_16 = {
  key: 3,
  class: "list-unstyled picker-list"
};
const _hoisted_17 = ["data-value", "title"];
const _hoisted_18 = { class: "picker-list-item-text" };
const _hoisted_19 = { class: "picker-list-item-label" };
const _hoisted_20 = {
  key: 0,
  class: "picker-list-item-subtext"
};
const _hoisted_21 = ["aria-label", "title", "onClick"];
const _hoisted_22 = ["name", "value"];
const _hoisted_23 = {
  class: "visually-hidden",
  role: "status"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_PickerImage = resolveComponent("PickerImage");
  return openBlock(), createElementBlock(
    "div",
    {
      ref: "root",
      class: normalizeClass(["select-menu picker", $options.rootClass])
    },
    [
      createElementVNode(
        "div",
        {
          ref: "field",
          class: normalizeClass(["form-control picker-field", { "is-invalid": $options.isInvalid }]),
          onClick: _cache[5] || (_cache[5] = (...args) => $options.onFieldClick && $options.onFieldClick(...args))
        },
        [
          $options.mode === "multiple" && !$options.cfg.listed ? (openBlock(true), createElementBlock(
            Fragment,
            { key: 0 },
            renderList($data.chosen, (item) => {
              return openBlock(), createElementBlock("span", {
                key: item.id,
                class: normalizeClass(["picker-chip", { "is-locked": item.locked }]),
                "data-value": item.id,
                title: item.locked ? $options.msg("locked") : null
              }, [
                item.image ? (openBlock(), createBlock(_component_PickerImage, {
                  key: 0,
                  class: "picker-chip-image",
                  image: item.image,
                  size: 22
                }, null, 8, ["image"])) : createCommentVNode("v-if", true),
                createElementVNode(
                  "span",
                  _hoisted_2,
                  toDisplayString(item.text),
                  1
                  /* TEXT */
                ),
                !item.locked && !$options.isDisabled ? (openBlock(), createElementBlock("button", {
                  key: 1,
                  type: "button",
                  class: "picker-chip-remove",
                  "aria-label": $options.msg("remove", { label: item.text }),
                  title: $options.msg("remove", { label: item.text }),
                  onClick: withModifiers(($event) => $options.remove(item.id), ["stop"])
                }, [..._cache[9] || (_cache[9] = [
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
                ])], 8, _hoisted_3)) : createCommentVNode("v-if", true)
              ], 10, _hoisted_1);
            }),
            128
            /* KEYED_FRAGMENT */
          )) : createCommentVNode("v-if", true),
          $options.mode !== "multiple" && $data.chosen.length && !$data.editing && $data.chosen[0].image ? (openBlock(), createBlock(_component_PickerImage, {
            key: 1,
            class: "picker-value-image",
            image: $data.chosen[0].image,
            size: 24
          }, null, 8, ["image"])) : createCommentVNode("v-if", true),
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
            "aria-describedby": $data.select ? $data.nativeDescribedBy : $props.describedBy,
            "aria-busy": $data.loading ? "true" : null,
            "aria-invalid": $options.isInvalid ? "true" : null,
            "aria-required": $options.cfg.required ? "true" : null,
            placeholder: $options.inputPlaceholder,
            value: $options.inputText,
            readonly: !$options.searchable || $options.isDisabled,
            "aria-disabled": $options.isDisabled ? "true" : null,
            autofocus: $options.cfg.autofocus || null,
            maxlength: $options.cfg.maxInput > 0 ? $options.cfg.maxInput : null,
            onBeforeinput: _cache[0] || (_cache[0] = (...args) => $options.onBeforeInput && $options.onBeforeInput(...args)),
            onInput: _cache[1] || (_cache[1] = (...args) => $options.onInput && $options.onInput(...args)),
            onKeydown: _cache[2] || (_cache[2] = (...args) => $options.onKeydown && $options.onKeydown(...args)),
            onFocus: _cache[3] || (_cache[3] = (...args) => $options.onFocus && $options.onFocus(...args)),
            onBlur: _cache[4] || (_cache[4] = (...args) => $options.onBlur && $options.onBlur(...args))
          }, null, 40, _hoisted_4)
        ],
        2
        /* CLASS */
      ),
      $data.loading ? (openBlock(), createElementBlock("span", _hoisted_5)) : $options.mode === "select" ? (openBlock(), createElementBlock("i", _hoisted_6)) : createCommentVNode("v-if", true),
      $options.clearable ? (openBlock(), createElementBlock("button", {
        key: 2,
        type: "button",
        class: "select-menu-clear",
        "aria-label": $options.msg("clear"),
        title: $options.msg("clear"),
        onClick: _cache[6] || (_cache[6] = withModifiers((...args) => $options.clear && $options.clear(...args), ["stop"]))
      }, [..._cache[10] || (_cache[10] = [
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
      ])], 8, _hoisted_7)) : createCommentVNode("v-if", true),
      createElementVNode("ul", {
        id: $data.listboxId,
        ref: "listbox",
        class: normalizeClass(["dropdown-menu select-menu-drawer", { show: _ctx.open }]),
        "data-bs-popper": "static",
        role: "listbox",
        "aria-label": $options.accessibleName,
        "aria-multiselectable": $options.mode === "multiple" ? "true" : null,
        "aria-busy": $data.loading ? "true" : null,
        onScroll: _cache[8] || (_cache[8] = (...args) => $options.onListScroll && $options.onListScroll(...args))
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.rows, (row) => {
            return openBlock(), createElementBlock(
              Fragment,
              {
                key: row.key
              },
              [
                row.header ? (openBlock(), createElementBlock(
                  "li",
                  _hoisted_9,
                  toDisplayString(row.header),
                  1
                  /* TEXT */
                )) : (openBlock(), createElementBlock("li", {
                  key: 1,
                  id: _ctx.optionId(row.index),
                  class: normalizeClass(["dropdown-item select-menu-option picker-option", { active: $options.isChosen(row.item.id), "is-focused": row.index === _ctx.activeIndex, disabled: row.item.disabled, "is-new": row.item.isNew }]),
                  role: "option",
                  "aria-selected": $options.isChosen(row.item.id) ? "true" : "false",
                  "aria-disabled": row.item.disabled ? "true" : null,
                  onPointerdown: _cache[7] || (_cache[7] = withModifiers(() => {
                  }, ["prevent"])),
                  onClick: ($event) => $options.choose(row.item),
                  onMousemove: ($event) => _ctx.activeIndex = row.index
                }, [
                  row.item.image ? (openBlock(), createBlock(_component_PickerImage, {
                    key: 0,
                    class: "picker-option-image",
                    image: row.item.image,
                    size: $options.optionImageSize
                  }, null, 8, ["image", "size"])) : createCommentVNode("v-if", true),
                  createElementVNode("span", _hoisted_11, [
                    createElementVNode("span", _hoisted_12, [
                      (openBlock(true), createElementBlock(
                        Fragment,
                        null,
                        renderList($options.highlight(row.item), (part, index) => {
                          return openBlock(), createElementBlock(
                            Fragment,
                            { key: index },
                            [
                              part.match ? (openBlock(), createElementBlock(
                                "mark",
                                _hoisted_13,
                                toDisplayString(part.text),
                                1
                                /* TEXT */
                              )) : (openBlock(), createElementBlock(
                                Fragment,
                                { key: 1 },
                                [
                                  createTextVNode(
                                    toDisplayString(part.text),
                                    1
                                    /* TEXT */
                                  )
                                ],
                                64
                                /* STABLE_FRAGMENT */
                              ))
                            ],
                            64
                            /* STABLE_FRAGMENT */
                          );
                        }),
                        128
                        /* KEYED_FRAGMENT */
                      ))
                    ]),
                    row.item.subText ? (openBlock(), createElementBlock(
                      "span",
                      _hoisted_14,
                      toDisplayString(row.item.subText),
                      1
                      /* TEXT */
                    )) : createCommentVNode("v-if", true)
                  ])
                ], 42, _hoisted_10))
              ],
              64
              /* STABLE_FRAGMENT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        )),
        $options.feedback ? (openBlock(), createElementBlock(
          "li",
          _hoisted_15,
          toDisplayString($options.feedback),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true)
      ], 42, _hoisted_8),
      $options.cfg.listed && $data.chosen.length ? (openBlock(), createElementBlock("ul", _hoisted_16, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($data.chosen, (item) => {
            return openBlock(), createElementBlock("li", {
              key: item.id,
              class: "picker-list-item",
              "data-value": item.id,
              title: item.locked ? $options.msg("locked") : null
            }, [
              item.image ? (openBlock(), createBlock(_component_PickerImage, {
                key: 0,
                class: "picker-list-item-image",
                image: item.image,
                size: 24
              }, null, 8, ["image"])) : createCommentVNode("v-if", true),
              createElementVNode("span", _hoisted_18, [
                createElementVNode(
                  "span",
                  _hoisted_19,
                  toDisplayString(item.text),
                  1
                  /* TEXT */
                ),
                item.subText ? (openBlock(), createElementBlock(
                  "span",
                  _hoisted_20,
                  toDisplayString(item.subText),
                  1
                  /* TEXT */
                )) : createCommentVNode("v-if", true)
              ]),
              !item.locked && !$options.isDisabled ? (openBlock(), createElementBlock("button", {
                key: 1,
                type: "button",
                class: "picker-list-item-remove",
                "aria-label": $options.msg("remove", { label: item.text }),
                title: $options.msg("remove", { label: item.text }),
                onClick: ($event) => $options.remove(item.id)
              }, [..._cache[11] || (_cache[11] = [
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
              ])], 8, _hoisted_21)) : createCommentVNode("v-if", true)
            ], 8, _hoisted_17);
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ])) : createCommentVNode("v-if", true),
      $options.cfg.name && !$data.select ? (openBlock(true), createElementBlock(
        Fragment,
        { key: 4 },
        renderList($options.hiddenValues, (value, index) => {
          return openBlock(), createElementBlock("input", {
            key: index,
            type: "hidden",
            name: $options.hiddenName,
            value
          }, null, 8, _hoisted_22);
        }),
        128
        /* KEYED_FRAGMENT */
      )) : createCommentVNode("v-if", true),
      createElementVNode(
        "span",
        _hoisted_23,
        toDisplayString(_ctx.open ? $options.feedback || "" : ""),
        1
        /* TEXT */
      )
    ],
    2
    /* CLASS */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": ["picker-image"] };
export {
  DEFAULT_REMOTE_RESULTS,
  RENDER_STEP,
  SEARCH_DEBOUNCE_MS,
  __hhComponent as default
};
//# sourceMappingURL=PickerInput-D_4VFRSv.js.map
