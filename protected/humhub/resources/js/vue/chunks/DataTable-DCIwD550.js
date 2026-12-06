/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i as i18n, c as colorContrast, b as client, s as status, a as log, m as modal, e as events, g as getMenuEntries } from "./runtime-CIX9x5Lm.js";
import { _ as __hhComponent$6, i as isFocusLost, f as focusFirst, r as resolveMenuEntries } from "./DropdownMenu-Wn35iHl5.js";
import { _ as __hhComponent$5, r as requestParams, i as isDefault, d as defaultValues } from "./FilterBar-CXe0wkFs.js";
import __hhComponent$4 from "./FilterSelect-BbltSLYF.js";
import { _ as __hhComponent$3 } from "./HeaderActions-CzB0ZXh3.js";
import { openBlock, createElementBlock, normalizeStyle, normalizeClass, createElementVNode, toDisplayString, createCommentVNode, Fragment, renderList, withModifiers, resolveComponent, createBlock, resolveDynamicComponent, withCtx, createTextVNode, createVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
import __hhComponent$2 from "./UiModal-B4ffNqko.js";
const _sfc_main$1 = {
  name: "TableCell",
  props: {
    column: { type: Object, required: true },
    cell: { type: [Object, Array], required: true }
  },
  emits: ["filter"],
  computed: {
    chips() {
      return Array.isArray(this.cell) ? this.cell : [this.cell];
    },
    // The icon or the initials on the record's colour: in white or black, whichever is readable (WCAG 1.4.3)
    tileStyle() {
      return this.cell.color ? { backgroundColor: this.cell.color, color: colorContrast(this.cell.color) || void 0 } : null;
    }
  },
  methods: {
    filterLabel(chip) {
      return i18n.t("base", "Filter by {value}", { value: chip.text });
    }
  }
};
const _hoisted_1$1 = {
  key: 0,
  class: "data-table-main"
};
const _hoisted_2$1 = ["src"];
const _hoisted_3$1 = { class: "data-table-main-text" };
const _hoisted_4$1 = ["href"];
const _hoisted_5$1 = {
  key: 1,
  class: "data-table-main-name"
};
const _hoisted_6$1 = {
  key: 2,
  class: "data-table-main-subtitle"
};
const _hoisted_7$1 = {
  key: 1,
  class: "data-table-chips"
};
const _hoisted_8$1 = ["data-bs-title", "aria-label", "onClick"];
const _hoisted_9$1 = ["datetime", "title"];
const _hoisted_10$1 = ["title"];
function _sfc_render$1(_ctx, _cache, $props, $setup, $data, $options) {
  return $props.column.type === "main" ? (openBlock(), createElementBlock("div", _hoisted_1$1, [
    $props.cell.image ? (openBlock(), createElementBlock("img", {
      key: 0,
      src: $props.cell.image,
      class: "data-table-main-image",
      alt: "",
      "aria-hidden": "true"
    }, null, 8, _hoisted_2$1)) : $props.cell.icon ? (openBlock(), createElementBlock(
      "span",
      {
        key: 1,
        class: normalizeClass(["data-table-main-image data-table-main-icon", { "has-color": !!$props.cell.color }]),
        style: normalizeStyle($options.tileStyle),
        "aria-hidden": "true"
      },
      [
        createElementVNode(
          "i",
          {
            class: normalizeClass("ti ti-" + $props.cell.icon)
          },
          null,
          2
          /* CLASS */
        )
      ],
      6
      /* CLASS, STYLE */
    )) : $props.cell.initials ? (openBlock(), createElementBlock(
      "span",
      {
        key: 2,
        class: "data-table-main-image data-table-main-initials",
        style: normalizeStyle($options.tileStyle),
        "aria-hidden": "true"
      },
      toDisplayString($props.cell.initials),
      5
      /* TEXT, STYLE */
    )) : createCommentVNode("v-if", true),
    createElementVNode("span", _hoisted_3$1, [
      $props.cell.url ? (openBlock(), createElementBlock("a", {
        key: 0,
        href: $props.cell.url,
        class: "data-table-main-name"
      }, toDisplayString($props.cell.text), 9, _hoisted_4$1)) : (openBlock(), createElementBlock(
        "span",
        _hoisted_5$1,
        toDisplayString($props.cell.text),
        1
        /* TEXT */
      )),
      $props.cell.subtitle ? (openBlock(), createElementBlock(
        "span",
        _hoisted_6$1,
        toDisplayString($props.cell.subtitle),
        1
        /* TEXT */
      )) : createCommentVNode("v-if", true)
    ])
  ])) : $props.column.type === "chip" ? (openBlock(), createElementBlock("span", _hoisted_7$1, [
    (openBlock(true), createElementBlock(
      Fragment,
      null,
      renderList($options.chips, (chip) => {
        return openBlock(), createElementBlock(
          Fragment,
          {
            key: chip.value || chip.text
          },
          [
            $props.column.filter && chip.value !== void 0 ? (openBlock(), createElementBlock("button", {
              key: 0,
              type: "button",
              class: normalizeClass(["badge", chip.tone ? `badge-${chip.tone}` : null]),
              "data-bs-toggle": "tooltip",
              "data-bs-title": $options.filterLabel(chip),
              "aria-label": $options.filterLabel(chip),
              onClick: withModifiers(($event) => _ctx.$emit("filter", $props.column.filter, chip.value), ["stop"])
            }, toDisplayString(chip.text), 11, _hoisted_8$1)) : (openBlock(), createElementBlock(
              "span",
              {
                key: 1,
                class: normalizeClass(["badge", chip.tone ? `badge-${chip.tone}` : null])
              },
              toDisplayString(chip.text),
              3
              /* TEXT, CLASS */
            ))
          ],
          64
          /* STABLE_FRAGMENT */
        );
      }),
      128
      /* KEYED_FRAGMENT */
    ))
  ])) : $props.column.type === "date" && $props.cell.value ? (openBlock(), createElementBlock("time", {
    key: 2,
    datetime: $props.cell.value,
    title: $props.cell.title
  }, toDisplayString($props.cell.text), 9, _hoisted_9$1)) : (openBlock(), createElementBlock("span", {
    key: 3,
    title: $props.cell.title || null
  }, toDisplayString($props.cell.text), 9, _hoisted_10$1));
}
const __hhComponent$1 = /* @__PURE__ */ _export_sfc(_sfc_main$1, [["render", _sfc_render$1]]);
__hhComponent$1.__hhMeta = { "i18n": ["base"], "uses": [] };
const COLUMN_WIDTHS = { main: 240, chip: 160, date: 120, number: 90, text: 150 };
const SIDE_COLUMN_WIDTH = 48;
const REFRESH_EVENT = "humhub:data-table:refresh";
const ROW_ACTION_EVENT = "humhub:data-table:row-action";
const FOLD_HYSTERESIS = 32;
const PAGE_SIZES = [25, 50, 100];
const SELECT_KEY = "_select";
let uid = 0;
const _sfc_main = {
  name: "DataTable",
  components: { DropdownMenu: __hhComponent$6, FilterBar: __hhComponent$5, FilterSelect: __hhComponent$4, HeaderActions: __hhComponent$3, TableCell: __hhComponent$1, UiModal: __hhComponent$2 },
  props: {
    tableId: { type: String, required: true },
    label: { type: String, required: true },
    title: { type: String, default: "" },
    url: { type: String, required: true },
    columns: { type: Array, required: true },
    actions: { type: Array, default: () => [] },
    filters: { type: Array, default: () => [] },
    headerActions: { type: Array, default: () => [] },
    headerMenu: { type: Array, default: () => [] },
    labels: { type: Object, default: () => ({}) },
    syncUrl: { type: Boolean, default: true },
    skeletonCount: { type: Number, default: 5 },
    /**
     * The keys of the optional columns the user chose (`null`: the columns' defaults), the
     * endpoint saving a new choice (`PUT`, `{columns}`) and the most optional columns shown
     * at once (0: no limit).
     */
    columnChoice: { type: Array, default: null },
    columnsUrl: { type: String, default: "" },
    maxColumns: { type: Number, default: 0 },
    /**
     * Inside another card (e.g. below its tabs): no card of its own, an `h3` title.
     */
    embedded: { type: Boolean, default: false },
    /**
     * The checkboxes of the bulk actions shown until the user chooses otherwise (e.g. lists
     * mostly worked through in bulk, like pending invitations).
     */
    selectByDefault: { type: Boolean, default: false },
    /**
     * The back arrow before the title of a sub-page, and its label ("Back to overview").
     */
    backUrl: { type: String, default: "" },
    backLabel: { type: String, default: "" }
  },
  data() {
    return {
      values: defaultValues(this.filters),
      sortKey: "",
      sortDescending: false,
      page: 1,
      pageSize: this.storedPageSize(),
      rows: [],
      total: 0,
      pages: 0,
      loading: true,
      error: null,
      expanded: {},
      busy: {},
      foldedKeys: [],
      // The table's width, measured with the folding, for the main column's width
      tableWidth: 0,
      pageSizes: PAGE_SIZES,
      chosenKeys: this.initialChoice(),
      chooserOpen: false,
      draftKeys: [],
      // The selected rows by id (their rows, for the actions they offer), or every row of
      // the list's filters (`allSelected`).
      selected: {},
      allSelected: false,
      lastSelectedIndex: null
    };
  },
  computed: {
    titleId() {
      return `${this.tableId}-title`;
    },
    texts() {
      return {
        actions: i18n.t("base", "Actions"),
        details: i18n.t("base", "Details"),
        retry: i18n.t("base", "Retry"),
        empty: i18n.t("base", "No results found!"),
        clearFilters: i18n.t("base", "Clear filters"),
        rowsPerPage: i18n.t("base", "Rows per page"),
        back: i18n.t("base", "Back"),
        pages: i18n.t("base", "Pages"),
        previous: i18n.t("base", "Previous page"),
        next: i18n.t("base", "Next page"),
        columns: i18n.t("base", "Columns"),
        hiddenAtWidth: i18n.t("base", "Hidden at this width"),
        reset: i18n.t("base", "Reset"),
        save: i18n.t("base", "Save"),
        bulkSelect: i18n.t("base", "Bulk select"),
        selectPage: i18n.t("base", "Select all on this page"),
        clearSelection: i18n.t("base", "Clear selection")
      };
    },
    bulkActions() {
      return this.actions.filter((action) => action.bulkUrl);
    },
    hasBulk() {
      return this.bulkActions.length > 0;
    },
    // The checkbox column: for tables with a bulk action, while chosen in the columns chooser.
    showSelect() {
      return this.hasBulk && this.chosenKeys.includes(SELECT_KEY);
    },
    selectedCount() {
      return this.allSelected ? this.total : Object.keys(this.selected).length;
    },
    selectionLabel() {
      return i18n.t("base", "{count} selected", { count: this.selectedCount });
    },
    // `all`, `some` or `none` of the rows on this page selected (the header checkbox).
    pageSelected() {
      const count = this.rows.filter((row) => this.isSelected(row)).length;
      if (count === 0) {
        return "none";
      }
      return count === this.rows.length ? "all" : "some";
    },
    // The selection menu: each bulk action with the selected rows it applies to, then
    // "Select all" (across pages) and "Clear selection".
    bulkEntries() {
      const entries = [];
      this.bulkActions.forEach((action, index) => {
        const count = this.allSelected ? null : Object.values(this.selected).filter((row) => (row.actions || []).some((rowAction) => rowAction.id === action.id)).length;
        if (count === 0) {
          return;
        }
        entries.push({
          id: `bulk-${action.id}`,
          label: count === null ? action.label : `${action.label} (${count})`,
          sortOrder: index * 10,
          htmlOptions: action.destructive ? { class: "dropdown-item-danger" } : {},
          onClick: () => this.runBulk(action, count)
        });
      });
      entries.push({ id: "bulk-divider", divider: true, sortOrder: 900 });
      if (!this.allSelected && this.total > this.selectedCount) {
        entries.push({
          id: "bulk-select-all",
          label: i18n.t("base", "Select all {count}", { count: this.total }),
          sortOrder: 910,
          onClick: () => {
            this.allSelected = true;
          }
        });
      }
      entries.push({
        id: "bulk-clear",
        label: this.texts.clearSelection,
        sortOrder: 920,
        // The selection menu goes with the focus in it
        onClick: () => {
          this.clearSelection();
          this.$nextTick(() => this.handOverFocus());
        }
      });
      return entries;
    },
    optionalColumns() {
      return this.columns.filter((column) => column.type !== "main");
    },
    defaultKeys() {
      const keys = this.optionalColumns.filter((column) => column.visible !== false).map((column) => column.key);
      return this.selectByDefault && this.hasBulk ? [SELECT_KEY, ...keys] : keys;
    },
    // What the columns chooser offers: "Bulk select" (the checkbox column), then the optional
    // columns.
    choosableColumns() {
      return [
        ...this.hasBulk ? [{ key: SELECT_KEY, label: this.texts.bulkSelect }] : [],
        ...this.optionalColumns
      ];
    },
    // A chooser only with something to choose: "Bulk select", a column hidden by default, or
    // more columns than may be shown at once.
    hasChooser() {
      return this.hasBulk || this.optionalColumns.some((column) => column.visible === false) || this.maxColumns > 0 && this.optionalColumns.length > this.maxColumns;
    },
    // The main column and the chosen optional ones (without a chooser: the defaults), in the
    // columns' order.
    activeColumns() {
      const keys = this.hasChooser ? this.chosenKeys : this.defaultKeys;
      return this.columns.filter((column) => column.type === "main" || keys.includes(column.key));
    },
    atLimit() {
      return this.maxColumns > 0 && this.draftKeys.length >= this.maxColumns;
    },
    draftDiffersFromDefault() {
      return [...this.draftKeys].sort().join() !== [...this.defaultKeys].sort().join();
    },
    limitText() {
      return i18n.t("base", "Choose up to {count} columns.", { count: this.maxColumns });
    },
    // The main column twice as wide as each of the others (`table-layout: fixed`); alone, it
    // takes the table's width.
    // Narrow columns (`narrow`) have a fixed width; with only those, the main column takes the
    // rest.
    mainColumnStyle() {
      const others = this.shownColumns.filter((column) => column.type !== "main" && !column.narrow).length;
      if (others === 0) {
        return null;
      }
      const fixed = this.shownColumns.filter((column) => column.narrow).length * this.cssWidth("--hh-data-table-narrow-column-width") + ((this.showSelect ? 1 : 0) + (this.hasDetails ? 1 : 0)) * this.cssWidth("--hh-data-table-side-column-width") + (this.hasActionsColumn ? this.cssWidth("--hh-data-table-actions-column-width") : 0);
      if (!this.tableWidth || this.tableWidth <= fixed) {
        return { width: `${(200 / (others + 2)).toFixed(4)}%` };
      }
      return { width: `${Math.floor((this.tableWidth - fixed) * 2 / (others + 2))}px` };
    },
    // The row menu's id: modules add entries to it client-side (`registerMenuEntry()`)
    rowMenuId() {
      return `${this.tableId}.row`;
    },
    // A column for the row menus: the table has row actions, or a module registered entries
    hasActionsColumn() {
      return this.actions.length > 0 || getMenuEntries(this.rowMenuId).entries.length > 0;
    },
    pageSizeOptions() {
      return this.pageSizes.map((size) => ({ value: String(size), label: String(size) }));
    },
    // The filters of the chosen columns (a column's `filter`), and those of no column (e.g. the
    // search): a hidden column's filter goes with it.
    shownFilters() {
      const columnFilters = this.columns.map((column) => column.filter).filter(Boolean);
      const chosenFilters = this.activeColumns.map((column) => column.filter).filter(Boolean);
      return this.filters.filter((filter) => !columnFilters.includes(filter.key) || chosenFilters.includes(filter.key));
    },
    actionsById() {
      return Object.fromEntries(this.actions.map((action) => [action.id, action]));
    },
    shownColumns() {
      return this.activeColumns.filter((column) => !this.foldedKeys.includes(column.key));
    },
    foldedColumns() {
      return this.activeColumns.filter((column) => this.foldedKeys.includes(column.key));
    },
    hasDetails() {
      return this.foldedKeys.length > 0;
    },
    colspan() {
      return this.shownColumns.length + (this.showSelect ? 1 : 0) + (this.hasDetails ? 1 : 0) + (this.hasActionsColumn ? 1 : 0);
    },
    filtered() {
      return this.filters.some((filter) => !isDefault(filter, this.values[filter.key]));
    },
    sortParam() {
      if (!this.sortKey) {
        return null;
      }
      return this.sortDescending ? `-${this.sortKey}` : this.sortKey;
    },
    countText() {
      if (this.pages <= 1) {
        const template = this.total === 1 ? this.labels.one : this.labels.other;
        return this.format(template || "{count}", { count: this.total });
      }
      const from = (this.page - 1) * this.pageSize + 1;
      const to = Math.min(this.total, this.page * this.pageSize);
      return this.format(this.labels.range || "{from}–{to} / {total}", { from, to, total: this.total });
    },
    // At most five slots: 1 2 3 4 5, 1 2 3 … 12, 1 … 6 … 12, 1 … 10 11 12 (null = gap).
    pagerSlots() {
      const { page, pages } = this;
      if (pages <= 5) {
        return Array.from({ length: pages }, (_, index) => index + 1);
      }
      if (page <= 3) {
        return [1, 2, 3, null, pages];
      }
      if (page >= pages - 2) {
        return [1, null, pages - 2, pages - 1, pages];
      }
      return [1, null, page, null, pages];
    }
  },
  created() {
    this.requestSeq = 0;
    this.started = false;
    this.uid = ++uid;
    this.dialogFocus = null;
  },
  mounted() {
    this.started = true;
    this.fetch();
    if (typeof ResizeObserver !== "undefined" && this.$refs.wrap) {
      this.resizeObserver = new ResizeObserver(() => this.fold());
      this.resizeObserver.observe(this.$refs.wrap);
    }
    this.onRefresh = (evt, data) => {
      if (!data || !data.tableId || data.tableId === this.tableId) {
        const target = this.dialogFocus || { ownDialog: false };
        this.dialogFocus = null;
        this.reloadAfterAction(target);
      }
    };
    events.on(REFRESH_EVENT, this.onRefresh);
  },
  beforeUnmount() {
    this.requestSeq++;
    this.resizeObserver?.disconnect();
    events.off(REFRESH_EVENT, this.onRefresh);
  },
  methods: {
    reload() {
      return this.fetch();
    },
    retry() {
      return this.fetch();
    },
    setFilter(key, value) {
      return this.$refs.filterBar ? this.$refs.filterBar.setFilter(key, value) : false;
    },
    clearFilters() {
      this.$refs.filterBar?.reset();
    },
    onFilterChange(values) {
      this.values = values;
      if (this.started) {
        this.page = 1;
        this.clearSelection();
        this.fetch();
      }
    },
    toggleSort(column) {
      if (this.sortKey !== column.sort) {
        this.sortKey = column.sort;
        this.sortDescending = false;
      } else if (!this.sortDescending) {
        this.sortDescending = true;
      } else {
        this.sortKey = "";
        this.sortDescending = false;
      }
      this.page = 1;
      this.clearSelection();
      this.fetch();
    },
    ariaSort(column) {
      if (!column.sort) {
        return null;
      }
      if (this.sortKey !== column.sort) {
        return "none";
      }
      return this.sortDescending ? "descending" : "ascending";
    },
    sortIcon(column) {
      if (this.sortKey !== column.sort) {
        return "ti-arrows-sort";
      }
      return this.sortDescending ? "ti-arrow-down" : "ti-arrow-up";
    },
    // The label names what a click does next.
    sortLabel(column) {
      if (this.sortKey === column.sort && !this.sortDescending) {
        return i18n.t("base", "{column}, sort descending", { column: column.label });
      }
      if (this.sortKey === column.sort) {
        return i18n.t("base", "{column}, default order", { column: column.label });
      }
      return i18n.t("base", "{column}, sort ascending", { column: column.label });
    },
    goTo(page) {
      if (page < 1 || page > this.pages || page === this.page) {
        return;
      }
      const hiding = page <= 1 && document.activeElement === this.$refs.previous || page >= this.pages && document.activeElement === this.$refs.next;
      this.page = page;
      if (hiding) {
        this.$nextTick(() => focusFirst(this.$el.querySelector('.data-table-pager [aria-current="page"]')));
      }
      this.fetch().then(() => this.$refs.root?.scrollIntoView?.({ block: "start", behavior: "smooth" }));
    },
    setPageSize(size) {
      this.pageSize = PAGE_SIZES.includes(size) ? size : PAGE_SIZES[0];
      try {
        window.localStorage.setItem(this.storageKey(), String(this.pageSize));
      } catch (e) {
      }
      this.page = 1;
      this.fetch();
    },
    storageKey() {
      return `humhub.dataTable.${this.tableId}.pageSize`;
    },
    storedPageSize() {
      try {
        const stored = Number(window.localStorage.getItem(this.storageKey()));
        return PAGE_SIZES.includes(stored) ? stored : PAGE_SIZES[0];
      } catch (e) {
        return PAGE_SIZES[0];
      }
    },
    pageLabel(page) {
      return i18n.t("base", "Page {page}", { page });
    },
    rowName(row) {
      const main = this.columns.find((column) => column.type === "main");
      return main && row.cells[main.key] && row.cells[main.key].text || String(row.id);
    },
    // A label naming the row's record: "Details for Emma Williams".
    rowLabel(message, row) {
      return i18n.t("base", message, { name: this.rowName(row) });
    },
    format(template, params) {
      return String(template).replace(/\{(\w+)\}/g, (match, key) => params[key] !== void 0 ? params[key] : match);
    },
    fetch() {
      const seq = ++this.requestSeq;
      this.loading = true;
      this.error = null;
      const params = {
        ...requestParams(this.shownFilters, this.values),
        page: String(this.page),
        pageSize: String(this.pageSize)
      };
      if (this.sortParam) {
        params.sort = this.sortParam;
      }
      const url = this.url + (this.url.includes("?") ? "&" : "?") + new URLSearchParams(params).toString();
      return client.get(url).then((response) => {
        if (seq !== this.requestSeq) {
          return;
        }
        this.rows = response.results || [];
        this.total = response.total || 0;
        this.pages = response.pages || 0;
        this.page = response.page || this.page;
        this.expanded = {};
        this.loading = false;
        this.$nextTick(() => this.fold());
      }).catch((response) => {
        if (seq !== this.requestSeq) {
          return;
        }
        this.loading = false;
        this.error = response && typeof response.message === "string" && response.message !== "" ? response.message : i18n.t("base", "The list could not be loaded.");
        log.error(response);
      });
    },
    // Folds the columns that no longer fit, the highest priority number first.
    fold() {
      const wrap = this.$refs.wrap;
      if (!wrap || !wrap.clientWidth) {
        return;
      }
      this.tableWidth = wrap.clientWidth;
      const foldable = this.activeColumns.filter((column) => column.type !== "main").sort((a, b) => (b.priority || 1) - (a.priority || 1));
      const width = (columns) => columns.reduce(
        (sum, column) => sum + (COLUMN_WIDTHS[column.type] || 150),
        SIDE_COLUMN_WIDTH * ((this.hasActionsColumn ? 1 : 0) + (this.showSelect ? 1 : 0) + (columns.length < this.activeColumns.length ? 1 : 0))
      );
      const folded = [];
      let shown = [...this.activeColumns];
      for (const column of foldable) {
        if (width(shown) <= wrap.clientWidth) {
          break;
        }
        folded.push(column.key);
        shown = shown.filter((candidate) => candidate !== column);
      }
      const unfolding = this.foldedKeys.filter((key) => !folded.includes(key));
      if (unfolding.length && width(shown) > wrap.clientWidth - FOLD_HYSTERESIS) {
        return;
      }
      if (folded.join() !== this.foldedKeys.join()) {
        this.foldedKeys = folded;
      }
    },
    initialChoice() {
      const keys = this.columns.filter((column) => column.type !== "main").map((column) => column.key);
      if (this.actions.some((action) => action.bulkUrl)) {
        keys.push(SELECT_KEY);
      }
      if (Array.isArray(this.columnChoice)) {
        return this.columnChoice.filter((key) => keys.includes(key));
      }
      const defaults = this.columns.filter((column) => column.type !== "main" && column.visible !== false).map((column) => column.key);
      return this.selectByDefault && keys.includes(SELECT_KEY) ? [SELECT_KEY, ...defaults] : defaults;
    },
    openChooser() {
      this.draftKeys = [...this.chosenKeys];
      this.chooserOpen = true;
    },
    // A switch that can't be turned on: the most columns are chosen.
    isLocked(key) {
      return !this.draftKeys.includes(key) && this.atLimit;
    },
    toggleDraft(key, on) {
      const keys = this.draftKeys.filter((candidate) => candidate !== key);
      this.draftKeys = on ? [...keys, key] : keys;
    },
    resetDraft() {
      this.draftKeys = [...this.defaultKeys];
    },
    // Applies the choice at once and saves it for the user (back to the defaults: `null`).
    saveColumns() {
      const keys = this.choosableColumns.map((column) => column.key).filter((key) => this.draftKeys.includes(key));
      const narrowed = this.columns.filter((column) => column.filter && this.chosenKeys.includes(column.key) && !keys.includes(column.key)).map((column) => this.filters.find((filter) => filter.key === column.filter)).some((filter) => filter && !isDefault(filter, this.values[filter.key]));
      this.chosenKeys = keys;
      if (narrowed) {
        this.page = 1;
        this.fetch();
      }
      this.chooserOpen = false;
      if (!this.showSelect) {
        this.clearSelection();
      }
      this.$nextTick(() => this.fold());
      if (!this.columnsUrl) {
        return Promise.resolve();
      }
      const columns = this.draftDiffersFromDefault ? keys : null;
      return client.put(this.columnsUrl, { data: JSON.stringify({ columns }), contentType: "application/json" }).catch((response) => {
        status("error", this.errorText(response));
        log.error(response);
      });
    },
    isSelected(row) {
      return this.allSelected || this.selected[row.id] !== void 0;
    },
    // A row's checkbox; with Shift every row between the last one clicked and this one.
    onSelect(row, index, event) {
      const on = event.target.checked;
      const rows = event.shiftKey && this.lastSelectedIndex !== null ? this.rows.slice(Math.min(this.lastSelectedIndex, index), Math.max(this.lastSelectedIndex, index) + 1) : [row];
      this.setSelected(rows, on);
      this.lastSelectedIndex = index;
    },
    selectPage(on) {
      this.setSelected(this.rows, on);
    },
    setSelected(rows, on) {
      const selected = this.allSelected ? Object.fromEntries(this.rows.map((row) => [row.id, row])) : { ...this.selected };
      this.allSelected = false;
      rows.forEach((row) => {
        if (on) {
          selected[row.id] = row;
        } else {
          delete selected[row.id];
        }
      });
      this.selected = selected;
    },
    clearSelection() {
      this.selected = {};
      this.allSelected = false;
      this.lastSelectedIndex = null;
    },
    // Applies a bulk action to the selection (its ids, or `all` with the list's filters),
    // then reloads the page.
    runBulk(action, count) {
      this.closeMenus();
      if (action.bulkModal) {
        const params = this.allSelected ? new URLSearchParams({ ...requestParams(this.shownFilters, this.values), all: 1 }) : new URLSearchParams(this.bulkIds(action).map((id) => ["ids[]", id]));
        this.rememberDialogFocus({});
        return modal.load(action.bulkUrl + (action.bulkUrl.includes("?") ? "&" : "?") + params.toString());
      }
      const body = count === null ? i18n.t("base", 'Apply "{action}" to all {count} entries?', { action: action.label, count: this.total }) : i18n.t("base", 'Apply "{action}" to {count} selected entries?', { action: action.label, count });
      return modal.confirm({ body, confirmText: action.label }).then((ok) => {
        if (!ok) {
          return null;
        }
        let url = action.bulkUrl;
        let data;
        if (this.allSelected) {
          const params = new URLSearchParams(requestParams(this.shownFilters, this.values)).toString();
          url += params ? (url.includes("?") ? "&" : "?") + params : "";
          data = { all: 1 };
        } else {
          data = { ids: this.bulkIds(action) };
        }
        return client.post(url, { data }).then((response) => {
          if (response && response.message) {
            status("success", response.message);
          }
          return this.reloadAfterAction();
        }).catch((response) => {
          status("error", this.errorText(response));
          log.error(response);
        });
      });
    },
    // A width of `_data-table.scss` (a CSS variable in px or rem) in pixels
    cssWidth(name) {
      if (!this.$el || typeof getComputedStyle === "undefined") {
        return 0;
      }
      const value = getComputedStyle(this.$el).getPropertyValue(name).trim();
      const number = parseFloat(value) || 0;
      return value.endsWith("rem") ? number * (parseFloat(getComputedStyle(document.documentElement).fontSize) || 16) : number;
    },
    // The selected rows offering the bulk action
    bulkIds(action) {
      return Object.values(this.selected).filter((row) => (row.actions || []).some((rowAction) => rowAction.id === action.id)).map((row) => row.id);
    },
    // The first message of a failed answer (`422 {errors: {field: [messages]}}`, also inside
    // the client's error envelope), its `message`, or a general one.
    errorText(response) {
      const errors = response?.errors || response?.error?.errors || response?.response?.errors;
      const first = errors && typeof errors === "object" ? Object.values(errors).flat()[0] : null;
      return first || response?.message || i18n.t("base", "An unexpected error occurred.");
    },
    isExpanded(row) {
      return !!this.expanded[row.id];
    },
    toggleDetails(row) {
      this.expanded = { ...this.expanded, [row.id]: !this.expanded[row.id] };
    },
    detailsId(row) {
      return `${this.tableId}-details-${this.uid}-${row.id}`;
    },
    // The record the row links to: its main cell's URL.
    rowUrl(row) {
      const main = this.columns.find((column) => column.type === "main");
      return main && row.cells[main.key] && row.cells[main.key].url || null;
    },
    // A click on the row opens its record (with Ctrl / Cmd in a new tab); a row without one
    // toggles its details while columns are folded — but never a click on a link or a
    // button inside it. A click beside the checkbox, in its cell, selects the row instead.
    onRowClick(row, event) {
      if (event.target.closest("a, button, input, select, label")) {
        return;
      }
      const selectCell = event.target.closest(".data-table-col-select");
      if (selectCell) {
        selectCell.querySelector("input")?.dispatchEvent(new MouseEvent("click", { bubbles: true, shiftKey: event.shiftKey }));
        return;
      }
      const url = this.rowUrl(row);
      if (url) {
        this.open(url, event.ctrlKey || event.metaKey);
        return;
      }
      if (this.hasDetails) {
        this.toggleDetails(row);
      }
    },
    open(url, newTab = false) {
      if (newTab) {
        window.open(url, "_blank", "noopener");
      } else {
        window.location.assign(url);
      }
    },
    rowActions(row) {
      return (row.actions || []).map((rowAction) => this.actionsById[rowAction.id] ? { ...this.actionsById[rowAction.id], url: rowAction.url } : null).filter(Boolean);
    },
    // Whether the row's menu has an entry: its actions or a module's entries for it
    hasRowMenu(row) {
      return resolveMenuEntries(this.rowMenuId, this.menuEntries(row), { row }).length > 0;
    },
    menuEntries(row) {
      const entries = [];
      const actions = this.rowActions(row);
      actions.forEach((action, index) => {
        if (action.destructive && index > 0 && !actions[index - 1].destructive) {
          entries.push({ id: `divider-${action.id}`, divider: true, sortOrder: index * 10 - 5 });
        }
        const entry = {
          id: action.id,
          label: action.label,
          icon: action.icon,
          url: action.url,
          sortOrder: index * 10,
          htmlOptions: action.destructive ? { class: "dropdown-item-danger" } : {}
        };
        if (action.kind !== "link" || action.confirm) {
          entry.onClick = () => this.runAction(row, action);
        }
        entries.push(entry);
      });
      return entries;
    },
    runAction(row, action, event) {
      if (action.kind === "link" && !action.confirm) {
        return Promise.resolve();
      }
      event?.preventDefault();
      this.closeMenus();
      const confirmed = action.confirm ? modal.confirm({ body: action.confirm, confirmText: action.label }) : Promise.resolve(true);
      return confirmed.then((ok) => {
        if (!ok) {
          return null;
        }
        switch (action.kind) {
          case "modal":
            this.rememberDialogFocus({ rowId: row.id, index: this.rows.findIndex((candidate) => candidate.id === row.id) });
            return modal.load(action.url);
          case "post":
            return this.submitPost(action.url);
          case "request":
            return this.request(row, action);
          default:
            window.location.assign(action.url);
            return null;
        }
      });
    },
    // The ⋮ menu an action was chosen from stays open on its own (its entry handles the click).
    closeMenus() {
      const Dropdown = typeof bootstrap === "undefined" ? null : bootstrap.Dropdown;
      this.$el.querySelectorAll?.('[data-bs-toggle="dropdown"][aria-expanded="true"]').forEach((toggle) => {
        Dropdown?.getInstance(toggle)?.hide();
      });
    },
    submitPost(url) {
      const form = document.createElement("form");
      form.method = "post";
      form.action = url;
      const param = document.querySelector('meta[name="csrf-param"]')?.getAttribute("content");
      const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute("content");
      if (param && token) {
        const input = document.createElement("input");
        input.type = "hidden";
        input.name = param;
        input.value = token;
        form.appendChild(input);
      }
      document.body.appendChild(form);
      form.submit();
    },
    // Hands the keyboard focus on once an action took the element that held it (docs/ui/keyboard.md,
    // "Moving the focus"). After a row's action: to the ⋮ menu of the row (else its first link or
    // button), else of the row now in its place, else of the last one. After a bulk action (no
    // `rowId`): to the checkbox of the page. Else to the table's title or the table. Only a focus
    // that is lost or still in the closing dialog, not one the user moved on meanwhile. Not
    // `ownDialog`: while a dialog the table did not open is there, it gives the focus back itself.
    handOverFocus({ rowId = null, index = 0, ownDialog = true } = {}) {
      if (!this.$refs.table || !isFocusLost() || !ownDialog && document.body.classList.contains("modal-open")) {
        return;
      }
      const rows = rowId === null ? [] : [...this.$refs.table.querySelectorAll("tbody > tr[data-id]")];
      const row = rows.find((candidate) => candidate.dataset.id === String(rowId)) || rows[Math.min(index, rows.length - 1)];
      const targets = row ? [row.querySelector(".data-table-actions-toggle"), ...row.querySelectorAll("a[href], button"), row] : [];
      focusFirst(...targets, this.$refs.pageCheckbox, this.$refs.title, this.$refs.table);
    },
    // Where the focus goes should the form of a dialog this table opened reload it
    // (`humhub:data-table:refresh`), forgotten once the dialog closed without.
    rememberDialogFocus(target) {
      this.dialogFocus = target;
      document.getElementById("globalModal")?.addEventListener("hidden.bs.modal", () => {
        if (this.dialogFocus === target) {
          this.dialogFocus = null;
        }
      }, { once: true });
    },
    // Loads the page again after an action, and clears the selection only then: the selection
    // menu, which may hold the focus or be the trigger of the closing dialog, stays until the
    // focus can be handed on (`target`: see handOverFocus()).
    reloadAfterAction(target = {}) {
      return this.fetch().then(() => {
        this.clearSelection();
        return this.$nextTick();
      }).then(() => this.handOverFocus(target));
    },
    request(row, action) {
      this.busy = { ...this.busy, [row.id]: true };
      return client.post(action.url).then((response) => {
        const index = this.rows.findIndex((candidate) => candidate.id === row.id);
        let changed = Promise.resolve();
        if (response && response.removed) {
          this.rows = this.rows.filter((candidate) => candidate.id !== row.id);
          this.total = Math.max(0, this.total - 1);
        } else if (response && response.row) {
          if (index !== -1) {
            this.rows.splice(index, 1, response.row);
          }
        } else {
          changed = this.fetch();
        }
        changed.then(() => this.$nextTick(() => this.handOverFocus({ rowId: row.id, index })));
        if (response && response.message) {
          status("success", response.message);
        }
        this.$el.dispatchEvent(new CustomEvent(ROW_ACTION_EVENT, {
          bubbles: true,
          detail: { tableId: this.tableId, actionId: action.id, rowId: row.id, response }
        }));
      }).catch((response) => {
        status("error", this.errorText(response));
        log.error(response);
      }).finally(() => {
        const busy = { ...this.busy };
        delete busy[row.id];
        this.busy = busy;
      });
    }
  }
};
const _hoisted_1 = ["id", "aria-labelledby"];
const _hoisted_2 = {
  key: 0,
  class: "card-header"
};
const _hoisted_3 = ["href", "aria-label", "title"];
const _hoisted_4 = ["aria-label", "title"];
const _hoisted_5 = {
  class: "visually-hidden",
  role: "status"
};
const _hoisted_6 = { class: "card-body" };
const _hoisted_7 = {
  ref: "wrap",
  class: "data-table-wrap"
};
const _hoisted_8 = ["aria-label", "aria-busy"];
const _hoisted_9 = {
  key: 0,
  class: "data-table-col-select"
};
const _hoisted_10 = {
  key: 1,
  class: "data-table-col-details"
};
const _hoisted_11 = {
  key: 2,
  class: "data-table-col-actions"
};
const _hoisted_12 = {
  key: 0,
  class: "data-table-col-select"
};
const _hoisted_13 = ["checked", ".indeterminate", "disabled", "aria-label"];
const _hoisted_14 = ["aria-sort"];
const _hoisted_15 = ["aria-label", "onClick"];
const _hoisted_16 = {
  key: 1,
  class: "data-table-col-details"
};
const _hoisted_17 = { class: "visually-hidden" };
const _hoisted_18 = {
  key: 2,
  class: "data-table-col-actions"
};
const _hoisted_19 = { class: "visually-hidden" };
const _hoisted_20 = { key: 0 };
const _hoisted_21 = {
  key: 0,
  class: "data-table-col-select"
};
const _hoisted_22 = {
  key: 0,
  class: "data-table-main"
};
const _hoisted_23 = {
  key: 1,
  class: "placeholder col-6"
};
const _hoisted_24 = {
  key: 1,
  class: "data-table-col-details"
};
const _hoisted_25 = {
  key: 2,
  class: "data-table-col-actions"
};
const _hoisted_26 = { key: 1 };
const _hoisted_27 = { class: "data-table-message" };
const _hoisted_28 = ["colspan"];
const _hoisted_29 = { role: "alert" };
const _hoisted_30 = { role: "status" };
const _hoisted_31 = { key: 2 };
const _hoisted_32 = ["data-id", "onClick"];
const _hoisted_33 = {
  key: 0,
  class: "data-table-col-select"
};
const _hoisted_34 = ["checked", "aria-label", "onClick"];
const _hoisted_35 = {
  key: 1,
  class: "data-table-col-details"
};
const _hoisted_36 = ["aria-expanded", "aria-controls", "aria-label", "onClick"];
const _hoisted_37 = ["id"];
const _hoisted_38 = ["colspan"];
const _hoisted_39 = {
  key: 1,
  class: "alert alert-danger data-table-error",
  role: "alert"
};
const _hoisted_40 = {
  key: 1,
  class: "card-footer data-table-footer"
};
const _hoisted_41 = {
  class: "data-table-count",
  role: "status"
};
const _hoisted_42 = ["aria-label"];
const _hoisted_43 = { class: "pagination" };
const _hoisted_44 = ["aria-label", "disabled"];
const _hoisted_45 = {
  key: 0,
  class: "page-link",
  "aria-hidden": "true"
};
const _hoisted_46 = ["aria-current", "aria-label", "onClick"];
const _hoisted_47 = ["aria-label", "disabled"];
const _hoisted_48 = {
  key: 0,
  class: "data-table-columns-limit"
};
const _hoisted_49 = { class: "list-group data-table-columns-list" };
const _hoisted_50 = { class: "data-table-columns-label" };
const _hoisted_51 = {
  key: 0,
  class: "form-text data-table-columns-folded"
};
const _hoisted_52 = { class: "form-check form-switch" };
const _hoisted_53 = ["id", "checked", "disabled", "onChange"];
const _hoisted_54 = ["disabled"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_DropdownMenu = resolveComponent("DropdownMenu");
  const _component_HeaderActions = resolveComponent("HeaderActions");
  const _component_FilterBar = resolveComponent("FilterBar");
  const _component_TableCell = resolveComponent("TableCell");
  const _component_FilterSelect = resolveComponent("FilterSelect");
  const _component_UiModal = resolveComponent("UiModal");
  return openBlock(), createElementBlock("section", {
    id: $props.tableId,
    ref: "root",
    class: normalizeClass(["content-card data-table", $props.embedded ? "data-table-embedded" : "card"]),
    "aria-labelledby": $props.title ? $options.titleId : null
  }, [
    $props.title || $props.backUrl || $props.headerActions.length || $props.headerMenu.length || $options.hasChooser || $options.hasBulk ? (openBlock(), createElementBlock("div", _hoisted_2, [
      $props.backUrl ? (openBlock(), createElementBlock("a", {
        key: 0,
        href: $props.backUrl,
        class: "card-back btn btn-ghost btn-icon-only",
        "aria-label": $props.backLabel || $options.texts.back,
        title: $props.backLabel || $options.texts.back
      }, [..._cache[12] || (_cache[12] = [
        createElementVNode(
          "i",
          {
            class: "ti ti-arrow-left",
            "aria-hidden": "true"
          },
          null,
          -1
          /* CACHED */
        )
      ])], 8, _hoisted_3)) : createCommentVNode("v-if", true),
      $props.title ? (openBlock(), createBlock(resolveDynamicComponent($props.embedded ? "h3" : "h2"), {
        key: 1,
        id: $options.titleId,
        ref: "title",
        class: "card-title"
      }, {
        default: withCtx(() => [
          createTextVNode(
            toDisplayString($props.title),
            1
            /* TEXT */
          )
        ]),
        _: 1
        /* STABLE */
      }, 8, ["id"])) : createCommentVNode("v-if", true),
      createVNode(_component_HeaderActions, {
        actions: $props.headerActions,
        menu: $options.selectedCount ? [] : $props.headerMenu,
        "root-class": "card-header-actions",
        "tool-variant": "ghost"
      }, {
        end: withCtx(() => [
          createCommentVNode(" While rows are selected, the ⋮ is the selection menu with the count "),
          $options.selectedCount ? (openBlock(), createBlock(_component_DropdownMenu, {
            key: 0,
            "menu-id": `${$props.tableId}.bulk`,
            entries: $options.bulkEntries,
            "toggle-aria-label": $options.selectionLabel,
            "toggle-title": $options.selectionLabel,
            "toggle-class": "btn btn-secondary data-table-bulk-toggle",
            "root-class": "data-table-bulk list-unstyled m-0"
          }, {
            toggle: withCtx(() => [
              createTextVNode(
                toDisplayString($options.selectedCount),
                1
                /* TEXT */
              ),
              _cache[14] || (_cache[14] = createElementVNode(
                "i",
                {
                  class: "ti ti-dots-vertical",
                  "aria-hidden": "true"
                },
                null,
                -1
                /* CACHED */
              ))
            ]),
            _: 1
            /* STABLE */
          }, 8, ["menu-id", "entries", "toggle-aria-label", "toggle-title"])) : createCommentVNode("v-if", true)
        ]),
        default: withCtx(() => [
          $options.hasChooser ? (openBlock(), createElementBlock("button", {
            key: 0,
            type: "button",
            class: "btn btn-ghost btn-icon-only data-table-columns-toggle",
            "aria-label": $options.texts.columns,
            title: $options.texts.columns,
            onClick: _cache[0] || (_cache[0] = (...args) => $options.openChooser && $options.openChooser(...args))
          }, [..._cache[13] || (_cache[13] = [
            createElementVNode(
              "i",
              {
                class: "ti ti-layout-columns",
                "aria-hidden": "true"
              },
              null,
              -1
              /* CACHED */
            )
          ])], 8, _hoisted_4)) : createCommentVNode("v-if", true)
        ]),
        _: 1
        /* STABLE */
      }, 8, ["actions", "menu"]),
      createElementVNode(
        "span",
        _hoisted_5,
        toDisplayString($options.selectedCount ? $options.selectionLabel : ""),
        1
        /* TEXT */
      )
    ])) : createCommentVNode("v-if", true),
    createElementVNode("div", _hoisted_6, [
      $options.shownFilters.length ? (openBlock(), createBlock(_component_FilterBar, {
        key: 0,
        ref: "filterBar",
        "model-value": $data.values,
        filters: $options.shownFilters,
        "sync-url": $props.syncUrl,
        "id-prefix": `${$props.tableId}-filter`,
        "onUpdate:modelValue": $options.onFilterChange
      }, null, 8, ["model-value", "filters", "sync-url", "id-prefix", "onUpdate:modelValue"])) : createCommentVNode("v-if", true),
      createElementVNode(
        "div",
        _hoisted_7,
        [
          createElementVNode("table", {
            ref: "table",
            class: normalizeClass(["table table-hover", { "is-loading": $data.loading && $data.rows.length > 0 }]),
            "aria-label": $props.label,
            "aria-busy": $data.loading ? "true" : "false"
          }, [
            createElementVNode("colgroup", null, [
              $options.showSelect ? (openBlock(), createElementBlock("col", _hoisted_9)) : createCommentVNode("v-if", true),
              (openBlock(true), createElementBlock(
                Fragment,
                null,
                renderList($options.shownColumns, (column) => {
                  return openBlock(), createElementBlock(
                    "col",
                    {
                      key: column.key,
                      class: normalizeClass([`data-table-col-${column.type}`, { "data-table-col-narrow": column.narrow }]),
                      style: normalizeStyle(column.type === "main" ? $options.mainColumnStyle : null)
                    },
                    null,
                    6
                    /* CLASS, STYLE */
                  );
                }),
                128
                /* KEYED_FRAGMENT */
              )),
              $options.hasDetails ? (openBlock(), createElementBlock("col", _hoisted_10)) : createCommentVNode("v-if", true),
              $options.hasActionsColumn ? (openBlock(), createElementBlock("col", _hoisted_11)) : createCommentVNode("v-if", true)
            ]),
            createElementVNode("thead", null, [
              createElementVNode("tr", null, [
                $options.showSelect ? (openBlock(), createElementBlock("th", _hoisted_12, [
                  createElementVNode("input", {
                    class: "form-check-input",
                    type: "checkbox",
                    checked: $options.pageSelected === "all",
                    ".indeterminate": $options.pageSelected === "some",
                    ref: "pageCheckbox",
                    disabled: !$data.rows.length,
                    "aria-label": $options.texts.selectPage,
                    onChange: _cache[1] || (_cache[1] = ($event) => $options.selectPage($event.target.checked))
                  }, null, 40, _hoisted_13)
                ])) : createCommentVNode("v-if", true),
                (openBlock(true), createElementBlock(
                  Fragment,
                  null,
                  renderList($options.shownColumns, (column) => {
                    return openBlock(), createElementBlock("th", {
                      key: column.key,
                      scope: "col",
                      class: normalizeClass([`data-table-col-${column.type}`, { "data-table-col-narrow": column.narrow }]),
                      "aria-sort": $options.ariaSort(column)
                    }, [
                      column.sort ? (openBlock(), createElementBlock("button", {
                        key: 0,
                        type: "button",
                        class: normalizeClass(["data-table-sort", { active: $data.sortKey === column.sort }]),
                        "aria-label": $options.sortLabel(column),
                        onClick: ($event) => $options.toggleSort(column)
                      }, [
                        createTextVNode(
                          toDisplayString(column.label),
                          1
                          /* TEXT */
                        ),
                        createElementVNode(
                          "i",
                          {
                            class: normalizeClass(["ti", $options.sortIcon(column)]),
                            "aria-hidden": "true"
                          },
                          null,
                          2
                          /* CLASS */
                        )
                      ], 10, _hoisted_15)) : (openBlock(), createElementBlock(
                        Fragment,
                        { key: 1 },
                        [
                          createTextVNode(
                            toDisplayString(column.label),
                            1
                            /* TEXT */
                          )
                        ],
                        64
                        /* STABLE_FRAGMENT */
                      ))
                    ], 10, _hoisted_14);
                  }),
                  128
                  /* KEYED_FRAGMENT */
                )),
                $options.hasDetails ? (openBlock(), createElementBlock("th", _hoisted_16, [
                  createElementVNode(
                    "span",
                    _hoisted_17,
                    toDisplayString($options.texts.details),
                    1
                    /* TEXT */
                  )
                ])) : createCommentVNode("v-if", true),
                $options.hasActionsColumn ? (openBlock(), createElementBlock("th", _hoisted_18, [
                  createElementVNode(
                    "span",
                    _hoisted_19,
                    toDisplayString($options.texts.actions),
                    1
                    /* TEXT */
                  )
                ])) : createCommentVNode("v-if", true)
              ])
            ]),
            $data.loading && !$data.rows.length && !$data.error ? (openBlock(), createElementBlock("tbody", _hoisted_20, [
              (openBlock(true), createElementBlock(
                Fragment,
                null,
                renderList($props.skeletonCount, (index) => {
                  return openBlock(), createElementBlock("tr", {
                    key: index,
                    class: "data-table-skeleton placeholder-glow",
                    "aria-hidden": "true"
                  }, [
                    $options.showSelect ? (openBlock(), createElementBlock("td", _hoisted_21)) : createCommentVNode("v-if", true),
                    (openBlock(true), createElementBlock(
                      Fragment,
                      null,
                      renderList($options.shownColumns, (column) => {
                        return openBlock(), createElementBlock(
                          "td",
                          {
                            key: column.key,
                            class: normalizeClass(`data-table-col-${column.type}`)
                          },
                          [
                            column.type === "main" ? (openBlock(), createElementBlock("div", _hoisted_22, [..._cache[15] || (_cache[15] = [
                              createElementVNode(
                                "span",
                                { class: "placeholder data-table-main-image" },
                                null,
                                -1
                                /* CACHED */
                              ),
                              createElementVNode(
                                "span",
                                { class: "data-table-main-text" },
                                [
                                  createElementVNode("span", { class: "placeholder col-8" }),
                                  createElementVNode("span", { class: "placeholder placeholder-sm col-6" })
                                ],
                                -1
                                /* CACHED */
                              )
                            ])])) : (openBlock(), createElementBlock("span", _hoisted_23))
                          ],
                          2
                          /* CLASS */
                        );
                      }),
                      128
                      /* KEYED_FRAGMENT */
                    )),
                    $options.hasDetails ? (openBlock(), createElementBlock("td", _hoisted_24)) : createCommentVNode("v-if", true),
                    $options.hasActionsColumn ? (openBlock(), createElementBlock("td", _hoisted_25)) : createCommentVNode("v-if", true)
                  ]);
                }),
                128
                /* KEYED_FRAGMENT */
              ))
            ])) : !$data.rows.length ? (openBlock(), createElementBlock("tbody", _hoisted_26, [
              createElementVNode("tr", _hoisted_27, [
                createElementVNode("td", { colspan: $options.colspan }, [
                  $data.error ? (openBlock(), createElementBlock(
                    Fragment,
                    { key: 0 },
                    [
                      createElementVNode(
                        "span",
                        _hoisted_29,
                        toDisplayString($data.error),
                        1
                        /* TEXT */
                      ),
                      createElementVNode(
                        "button",
                        {
                          type: "button",
                          class: "btn btn-link btn-sm",
                          onClick: _cache[2] || (_cache[2] = (...args) => $options.retry && $options.retry(...args))
                        },
                        toDisplayString($options.texts.retry),
                        1
                        /* TEXT */
                      )
                    ],
                    64
                    /* STABLE_FRAGMENT */
                  )) : (openBlock(), createElementBlock(
                    Fragment,
                    { key: 1 },
                    [
                      createElementVNode(
                        "span",
                        _hoisted_30,
                        toDisplayString($options.texts.empty),
                        1
                        /* TEXT */
                      ),
                      $options.filtered ? (openBlock(), createElementBlock(
                        "button",
                        {
                          key: 0,
                          type: "button",
                          class: "btn btn-link btn-sm",
                          onClick: _cache[3] || (_cache[3] = (...args) => $options.clearFilters && $options.clearFilters(...args))
                        },
                        toDisplayString($options.texts.clearFilters),
                        1
                        /* TEXT */
                      )) : createCommentVNode("v-if", true)
                    ],
                    64
                    /* STABLE_FRAGMENT */
                  ))
                ], 8, _hoisted_28)
              ])
            ])) : (openBlock(), createElementBlock("tbody", _hoisted_31, [
              (openBlock(true), createElementBlock(
                Fragment,
                null,
                renderList($data.rows, (row, index) => {
                  return openBlock(), createElementBlock(
                    Fragment,
                    {
                      key: row.id
                    },
                    [
                      createElementVNode("tr", {
                        class: normalizeClass({ "is-expanded": $options.isExpanded(row), "is-busy": $data.busy[row.id], "table-active": $options.isSelected(row), "data-table-row-link": !!$options.rowUrl(row), "data-table-row-toggle": !$options.rowUrl(row) && $options.hasDetails }),
                        "data-id": row.id,
                        onClick: ($event) => $options.onRowClick(row, $event)
                      }, [
                        $options.showSelect ? (openBlock(), createElementBlock("td", _hoisted_33, [
                          createElementVNode("input", {
                            class: "form-check-input",
                            type: "checkbox",
                            checked: $options.isSelected(row),
                            "aria-label": $options.rowLabel("Select {name}", row),
                            onClick: ($event) => $options.onSelect(row, index, $event)
                          }, null, 8, _hoisted_34)
                        ])) : createCommentVNode("v-if", true),
                        (openBlock(true), createElementBlock(
                          Fragment,
                          null,
                          renderList($options.shownColumns, (column) => {
                            return openBlock(), createBlock(resolveDynamicComponent(column.type === "main" ? "th" : "td"), {
                              key: column.key,
                              scope: column.type === "main" ? "row" : null,
                              class: normalizeClass([`data-table-col-${column.type}`, { "data-table-col-narrow": column.narrow }])
                            }, {
                              default: withCtx(() => [
                                row.cells[column.key] !== void 0 ? (openBlock(), createBlock(_component_TableCell, {
                                  key: 0,
                                  column,
                                  cell: row.cells[column.key],
                                  onFilter: $options.setFilter
                                }, null, 8, ["column", "cell", "onFilter"])) : createCommentVNode("v-if", true)
                              ]),
                              _: 2
                              /* DYNAMIC */
                            }, 1032, ["scope", "class"]);
                          }),
                          128
                          /* KEYED_FRAGMENT */
                        )),
                        $options.hasDetails ? (openBlock(), createElementBlock("td", _hoisted_35, [
                          createElementVNode("button", {
                            type: "button",
                            class: "btn btn-ghost btn-icon-only btn-sm data-table-details-toggle",
                            "aria-expanded": $options.isExpanded(row) ? "true" : "false",
                            "aria-controls": $options.detailsId(row),
                            "aria-label": $options.rowLabel("Details for {name}", row),
                            onClick: withModifiers(($event) => $options.toggleDetails(row), ["stop"])
                          }, [
                            createElementVNode(
                              "i",
                              {
                                class: normalizeClass(["ti", $options.isExpanded(row) ? "ti-chevron-up" : "ti-chevron-down"]),
                                "aria-hidden": "true"
                              },
                              null,
                              2
                              /* CLASS */
                            )
                          ], 8, _hoisted_36)
                        ])) : createCommentVNode("v-if", true),
                        $options.hasActionsColumn ? (openBlock(), createElementBlock("td", {
                          key: 2,
                          class: "data-table-col-actions",
                          onClick: _cache[4] || (_cache[4] = withModifiers(() => {
                          }, ["stop"]))
                        }, [
                          $options.hasRowMenu(row) ? (openBlock(), createBlock(_component_DropdownMenu, {
                            key: 0,
                            "menu-id": $options.rowMenuId,
                            entries: $options.menuEntries(row),
                            context: { row },
                            "toggle-aria-label": $options.rowLabel("More actions for {name}", row),
                            "toggle-title": $options.texts.actions,
                            "toggle-class": "btn btn-ghost btn-icon-only data-table-actions-toggle",
                            "root-class": "data-table-actions-menu list-unstyled m-0"
                          }, {
                            toggle: withCtx(() => [..._cache[16] || (_cache[16] = [
                              createElementVNode(
                                "i",
                                {
                                  class: "ti ti-dots-vertical",
                                  "aria-hidden": "true"
                                },
                                null,
                                -1
                                /* CACHED */
                              )
                            ])]),
                            _: 1
                            /* STABLE */
                          }, 8, ["menu-id", "entries", "context", "toggle-aria-label", "toggle-title"])) : createCommentVNode("v-if", true)
                        ])) : createCommentVNode("v-if", true)
                      ], 10, _hoisted_32),
                      $options.hasDetails && $options.isExpanded(row) ? (openBlock(), createElementBlock("tr", {
                        key: 0,
                        id: $options.detailsId(row),
                        class: "data-table-row-details"
                      }, [
                        createElementVNode("td", { colspan: $options.colspan }, [
                          createElementVNode("dl", null, [
                            (openBlock(true), createElementBlock(
                              Fragment,
                              null,
                              renderList($options.foldedColumns, (column) => {
                                return openBlock(), createElementBlock(
                                  Fragment,
                                  {
                                    key: column.key
                                  },
                                  [
                                    row.cells[column.key] !== void 0 ? (openBlock(), createElementBlock(
                                      Fragment,
                                      { key: 0 },
                                      [
                                        createElementVNode(
                                          "dt",
                                          null,
                                          toDisplayString(column.label),
                                          1
                                          /* TEXT */
                                        ),
                                        createElementVNode("dd", null, [
                                          createVNode(_component_TableCell, {
                                            column,
                                            cell: row.cells[column.key],
                                            onFilter: $options.setFilter
                                          }, null, 8, ["column", "cell", "onFilter"])
                                        ])
                                      ],
                                      64
                                      /* STABLE_FRAGMENT */
                                    )) : createCommentVNode("v-if", true)
                                  ],
                                  64
                                  /* STABLE_FRAGMENT */
                                );
                              }),
                              128
                              /* KEYED_FRAGMENT */
                            ))
                          ])
                        ], 8, _hoisted_38)
                      ], 8, _hoisted_37)) : createCommentVNode("v-if", true)
                    ],
                    64
                    /* STABLE_FRAGMENT */
                  );
                }),
                128
                /* KEYED_FRAGMENT */
              ))
            ]))
          ], 10, _hoisted_8)
        ],
        512
        /* NEED_PATCH */
      ),
      $data.error && $data.rows.length ? (openBlock(), createElementBlock("div", _hoisted_39, [
        createTextVNode(
          toDisplayString($data.error) + " ",
          1
          /* TEXT */
        ),
        createElementVNode(
          "button",
          {
            type: "button",
            class: "btn btn-link btn-sm",
            onClick: _cache[5] || (_cache[5] = (...args) => $options.retry && $options.retry(...args))
          },
          toDisplayString($options.texts.retry),
          1
          /* TEXT */
        )
      ])) : createCommentVNode("v-if", true)
    ]),
    $data.total > 0 ? (openBlock(), createElementBlock("div", _hoisted_40, [
      createElementVNode(
        "span",
        _hoisted_41,
        toDisplayString($options.countText),
        1
        /* TEXT */
      ),
      $data.pages > 1 ? (openBlock(), createElementBlock("nav", {
        key: 0,
        class: "data-table-pager",
        "aria-label": $options.texts.pages
      }, [
        createElementVNode("ul", _hoisted_43, [
          createElementVNode(
            "li",
            {
              class: normalizeClass(["page-item", { invisible: $data.page <= 1 }])
            },
            [
              createElementVNode("button", {
                ref: "previous",
                type: "button",
                class: "page-link",
                "aria-label": $options.texts.previous,
                disabled: $data.page <= 1,
                onClick: _cache[6] || (_cache[6] = ($event) => $options.goTo($data.page - 1))
              }, [..._cache[17] || (_cache[17] = [
                createElementVNode(
                  "i",
                  {
                    class: "ti ti-chevron-left",
                    "aria-hidden": "true"
                  },
                  null,
                  -1
                  /* CACHED */
                )
              ])], 8, _hoisted_44)
            ],
            2
            /* CLASS */
          ),
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.pagerSlots, (slot, index) => {
              return openBlock(), createElementBlock(
                "li",
                {
                  key: index,
                  class: normalizeClass(["page-item", { active: slot === $data.page, disabled: slot === null }])
                },
                [
                  slot === null ? (openBlock(), createElementBlock("span", _hoisted_45, "…")) : (openBlock(), createElementBlock("button", {
                    key: 1,
                    type: "button",
                    class: "page-link",
                    "aria-current": slot === $data.page ? "page" : null,
                    "aria-label": $options.pageLabel(slot),
                    onClick: ($event) => $options.goTo(slot)
                  }, toDisplayString(slot), 9, _hoisted_46))
                ],
                2
                /* CLASS */
              );
            }),
            128
            /* KEYED_FRAGMENT */
          )),
          createElementVNode(
            "li",
            {
              class: normalizeClass(["page-item", { invisible: $data.page >= $data.pages }])
            },
            [
              createElementVNode("button", {
                ref: "next",
                type: "button",
                class: "page-link",
                "aria-label": $options.texts.next,
                disabled: $data.page >= $data.pages,
                onClick: _cache[7] || (_cache[7] = ($event) => $options.goTo($data.page + 1))
              }, [..._cache[18] || (_cache[18] = [
                createElementVNode(
                  "i",
                  {
                    class: "ti ti-chevron-right",
                    "aria-hidden": "true"
                  },
                  null,
                  -1
                  /* CACHED */
                )
              ])], 8, _hoisted_47)
            ],
            2
            /* CLASS */
          )
        ])
      ], 8, _hoisted_42)) : createCommentVNode("v-if", true),
      $data.total > $data.pageSizes[0] ? (openBlock(), createBlock(_component_FilterSelect, {
        key: 1,
        class: "data-table-page-size",
        "model-value": String($data.pageSize),
        options: $options.pageSizeOptions,
        label: $options.texts.rowsPerPage,
        title: $options.texts.rowsPerPage,
        clearable: false,
        "drop-up": "",
        "onUpdate:modelValue": _cache[8] || (_cache[8] = ($event) => $options.setPageSize(Number($event)))
      }, null, 8, ["model-value", "options", "label", "title"])) : createCommentVNode("v-if", true)
    ])) : createCommentVNode("v-if", true),
    $options.hasChooser ? (openBlock(), createBlock(_component_UiModal, {
      key: 2,
      show: $data.chooserOpen,
      title: $options.texts.columns,
      "dialog-class": "data-table-columns",
      "onUpdate:show": _cache[11] || (_cache[11] = ($event) => $data.chooserOpen = $event)
    }, {
      footer: withCtx(() => [
        createElementVNode("button", {
          type: "button",
          class: "btn btn-light data-table-columns-reset",
          disabled: !$options.draftDiffersFromDefault,
          onClick: _cache[9] || (_cache[9] = (...args) => $options.resetDraft && $options.resetDraft(...args))
        }, toDisplayString($options.texts.reset), 9, _hoisted_54),
        createElementVNode(
          "button",
          {
            type: "button",
            class: "btn btn-primary data-table-columns-save",
            onClick: _cache[10] || (_cache[10] = (...args) => $options.saveColumns && $options.saveColumns(...args))
          },
          toDisplayString($options.texts.save),
          1
          /* TEXT */
        )
      ]),
      default: withCtx(() => [
        $props.maxColumns ? (openBlock(), createElementBlock(
          "p",
          _hoisted_48,
          toDisplayString($options.limitText),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true),
        createElementVNode("div", _hoisted_49, [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.choosableColumns, (column) => {
              return openBlock(), createElementBlock(
                "label",
                {
                  key: column.key,
                  class: normalizeClass(["list-group-item data-table-columns-option", { disabled: $options.isLocked(column.key) }])
                },
                [
                  createElementVNode("span", _hoisted_50, [
                    createTextVNode(
                      toDisplayString(column.label) + " ",
                      1
                      /* TEXT */
                    ),
                    $data.draftKeys.includes(column.key) && $data.foldedKeys.includes(column.key) ? (openBlock(), createElementBlock(
                      "span",
                      _hoisted_51,
                      toDisplayString($options.texts.hiddenAtWidth),
                      1
                      /* TEXT */
                    )) : createCommentVNode("v-if", true)
                  ]),
                  createElementVNode("span", _hoisted_52, [
                    createElementVNode("input", {
                      id: `${$props.tableId}-column-${column.key}`,
                      class: "form-check-input",
                      type: "checkbox",
                      role: "switch",
                      checked: $data.draftKeys.includes(column.key),
                      disabled: $options.isLocked(column.key),
                      onChange: ($event) => $options.toggleDraft(column.key, $event.target.checked)
                    }, null, 40, _hoisted_53)
                  ])
                ],
                2
                /* CLASS */
              );
            }),
            128
            /* KEYED_FRAGMENT */
          ))
        ])
      ]),
      _: 1
      /* STABLE */
    }, 8, ["show", "title"])) : createCommentVNode("v-if", true)
  ], 10, _hoisted_1);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": ["dropdown-menu", "filter-bar", "filter-control", "filter-date-range", "filter-picker", "filter-select", "header-actions", "table-cell", "ui-modal"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=DataTable-DCIwD550.js.map
