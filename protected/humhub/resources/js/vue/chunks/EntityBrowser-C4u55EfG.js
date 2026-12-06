/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { a as log, b as client, i as i18n } from "./runtime-CIX9x5Lm.js";
import __hhComponent$3 from "./EntityGrid-iUvKuULl.js";
import { _ as __hhComponent$2, r as requestParams, f as fixedSignature, d as defaultValues } from "./FilterBar-CXe0wkFs.js";
import __hhComponent$1 from "./PageHeader-Ca1QdcQO.js";
import { resolveComponent, openBlock, createElementBlock, createVNode, createSlots, withCtx, createBlock, renderList, renderSlot, normalizeProps, guardReactiveProps, createCommentVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const _sfc_main = {
  name: "EntityBrowser",
  components: { EntityGrid: __hhComponent$3, FilterBar: __hhComponent$2, PageHeader: __hhComponent$1 },
  props: {
    url: { type: String, required: true },
    title: { type: String, default: "" },
    titleTag: { type: String, default: "h1" },
    filters: { type: Array, default: () => [] },
    pageSize: { type: Number, default: 24 },
    skeletonCount: { type: Number, default: 12 },
    cardClass: { type: String, default: void 0 },
    itemKey: { type: String, default: "id" },
    metaKeys: { type: Array, default: () => [] },
    syncUrl: { type: Boolean, default: true },
    idPrefix: { type: String, default: "filter" },
    /**
     * The page header's actions as data, handed to `PageHeader`.
     * @since 1.20
     */
    actions: { type: Array, default: () => [] },
    /**
     * `(ids) => Promise<{ [id]: state }>`, called once per loaded page (see "Item states").
     * @since 1.20
     */
    itemStates: { type: Function, default: null },
    /**
     * Values sent with every request, not rendered, not URL-synced (see `FilterBar`).
     * @since 1.20
     */
    fixed: { type: Object, default: () => ({}) }
  },
  emits: ["loaded"],
  data() {
    return {
      // The applied filter values - the FilterBar's `v-model`, which it sets (from the page
      // URL) while it is created, before this component's first fetch in `mounted()`.
      values: defaultValues(this.filters),
      items: [],
      page: 0,
      pages: 0,
      total: 0,
      meta: {},
      // The first page is requested in `mounted()`; loading from the first render on shows the
      // skeletons at once.
      loading: true,
      // The running request is a further page, appended to the shown cards.
      loadingMore: false,
      error: null,
      failedPage: null,
      pageStarts: [0],
      // The item states by item key (see "Item states"), reset with every page 1.
      states: {}
    };
  },
  computed: {
    hasMore() {
      return this.page < this.pages;
    }
  },
  watch: {
    fixed: {
      deep: true,
      handler(value) {
        const signature = fixedSignature(value);
        if (signature === this.fixedSignature) {
          return;
        }
        this.fixedSignature = signature;
        if (this.started && !this.$refs.filterBar) {
          this.fetch(1);
        }
      }
    }
  },
  created() {
    this.requestSeq = 0;
    this.listSeq = 0;
    this.started = false;
    this.fixedSignature = fixedSignature(this.fixed);
  },
  mounted() {
    this.started = true;
    this.fetch(1);
  },
  beforeUnmount() {
    this.requestSeq++;
    this.listSeq++;
  },
  methods: {
    reload() {
      return this.fetch(1);
    },
    loadMore() {
      if (!this.hasMore || this.loading) {
        return Promise.resolve();
      }
      return this.fetch(this.page + 1);
    },
    retry() {
      return this.fetch(this.failedPage || 1);
    },
    replaceItem(id, item) {
      const index = this.items.findIndex((candidate) => candidate[this.itemKey] === id);
      if (index !== -1) {
        this.items.splice(index, 1, item);
      }
    },
    /**
     * Merges `patch` into the state of the item keyed `id` (shallow).
     * @since 1.20
     */
    replaceState(id, patch) {
      this.states[id] = { ...this.states[id] || {}, ...patch };
    },
    setFilter(key, value, options = {}) {
      return this.$refs.filterBar ? this.$refs.filterBar.setFilter(key, value, options) : false;
    },
    reloadFilterOptions() {
      this.$refs.filterBar?.reloadOptions();
    },
    // `$slots` is a plain object the render function replaces on every render, not a
    // reactive one a computed can track — called from the template instead, so it is
    // re-evaluated with every render instead of caching a value that never invalidates.
    filterSlotNames() {
      return Object.keys(this.$slots).filter((name) => name.startsWith("filter-"));
    },
    onFilterChange(values) {
      this.values = values;
      if (this.started) {
        this.fetch(1);
      }
    },
    fetch(page) {
      const seq = ++this.requestSeq;
      this.loading = true;
      this.loadingMore = page > 1;
      this.error = null;
      const query = new URLSearchParams({
        ...requestParams(this.filters, this.values, this.fixed),
        page: String(page),
        pageSize: String(this.pageSize)
      }).toString();
      const url = this.url + (this.url.includes("?") ? "&" : "?") + query;
      return client.get(url).then((response) => {
        if (seq !== this.requestSeq) {
          return;
        }
        const results = response.results || [];
        if (page === 1) {
          this.listSeq++;
          this.states = {};
        }
        this.pageStarts = page === 1 ? [0] : [...this.pageStarts, this.items.length];
        this.items = page === 1 ? results : [...this.items, ...results];
        this.page = response.page || page;
        this.pages = response.pages || 0;
        this.total = response.total || 0;
        this.meta = Object.fromEntries(this.metaKeys.map((key) => [key, response[key]]));
        this.loading = false;
        this.failedPage = null;
        this.$emit("loaded", { total: this.total, meta: this.meta, values: { ...this.values } });
        this.fetchStates(results.map((item) => item[this.itemKey]));
      }).catch((response) => {
        if (seq !== this.requestSeq) {
          return;
        }
        this.loading = false;
        this.failedPage = page;
        if (page === 1) {
          this.listSeq++;
          this.states = {};
          this.items = [];
          this.pageStarts = [0];
          this.page = 0;
          this.pages = 0;
          this.total = 0;
          this.meta = {};
        }
        this.error = response && typeof response.message === "string" && response.message !== "" ? response.message : i18n.t("base", "The list could not be loaded.");
        log.error(response);
      });
    },
    fetchStates(ids) {
      if (!this.itemStates || !ids.length) {
        return;
      }
      const seq = this.listSeq;
      const apply = (answer) => {
        if (seq !== this.listSeq) {
          return;
        }
        const states = { ...this.states };
        ids.forEach((id) => {
          const answered = answer && answer[id] !== void 0 ? answer[id] : null;
          states[id] = states[id] !== void 0 ? { ...answered || {}, ...states[id] } : answered;
        });
        this.states = states;
      };
      Promise.resolve().then(() => this.itemStates(ids)).then(apply, (error) => {
        if (seq === this.listSeq) {
          log.error(error);
        }
        apply(null);
      });
    }
  }
};
const _hoisted_1 = { class: "entity-browser" };
const _hoisted_2 = {
  key: 0,
  class: "entity-browser-notice"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_FilterBar = resolveComponent("FilterBar");
  const _component_PageHeader = resolveComponent("PageHeader");
  const _component_EntityGrid = resolveComponent("EntityGrid");
  return openBlock(), createElementBlock("div", _hoisted_1, [
    createVNode(_component_PageHeader, {
      title: $props.title,
      "title-tag": $props.titleTag,
      actions: $props.actions
    }, createSlots({
      default: withCtx(() => [
        $props.filters.length ? (openBlock(), createBlock(_component_FilterBar, {
          key: 0,
          ref: "filterBar",
          "model-value": $data.values,
          filters: $props.filters,
          "sync-url": $props.syncUrl,
          "id-prefix": $props.idPrefix,
          fixed: $props.fixed,
          "onUpdate:modelValue": $options.onFilterChange
        }, createSlots({
          _: 2
          /* DYNAMIC */
        }, [
          renderList($options.filterSlotNames(), (name) => {
            return {
              name,
              fn: withCtx((scope) => [
                renderSlot(_ctx.$slots, name, normalizeProps(guardReactiveProps(scope)))
              ])
            };
          })
        ]), 1032, ["model-value", "filters", "sync-url", "id-prefix", "fixed", "onUpdate:modelValue"])) : createCommentVNode("v-if", true)
      ]),
      _: 2
      /* DYNAMIC */
    }, [
      _ctx.$slots.actions ? {
        name: "actions",
        fn: withCtx(() => [
          renderSlot(_ctx.$slots, "actions", {
            meta: $data.meta,
            total: $data.total
          })
        ]),
        key: "0"
      } : void 0
    ]), 1032, ["title", "title-tag", "actions"]),
    _ctx.$slots.notice ? (openBlock(), createElementBlock("div", _hoisted_2, [
      renderSlot(_ctx.$slots, "notice", {
        meta: $data.meta,
        total: $data.total
      })
    ])) : createCommentVNode("v-if", true),
    createVNode(_component_EntityGrid, {
      items: $data.items,
      "item-key": $props.itemKey,
      loading: $data.loading,
      "loading-more": $data.loadingMore,
      error: $data.error,
      "has-more": $options.hasMore,
      "skeleton-count": $props.skeletonCount,
      "card-class": $props.cardClass,
      "page-starts": $data.pageStarts,
      onLoadMore: $options.loadMore,
      onRetry: $options.retry
    }, createSlots({
      card: withCtx(({ item, index }) => [
        renderSlot(_ctx.$slots, "card", {
          item,
          index,
          state: $data.states[item[$props.itemKey]]
        })
      ]),
      _: 2
      /* DYNAMIC */
    }, [
      _ctx.$slots.skeleton ? {
        name: "skeleton",
        fn: withCtx(({ index }) => [
          renderSlot(_ctx.$slots, "skeleton", { index })
        ]),
        key: "0"
      } : void 0,
      _ctx.$slots.empty ? {
        name: "empty",
        fn: withCtx(() => [
          renderSlot(_ctx.$slots, "empty")
        ]),
        key: "1"
      } : void 0
    ]), 1032, ["items", "item-key", "loading", "loading-more", "error", "has-more", "skeleton-count", "card-class", "page-starts", "onLoadMore", "onRetry"])
  ]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": ["dropdown-menu", "entity-card-skeleton", "entity-grid", "filter-bar", "filter-control", "filter-date-range", "filter-picker", "filter-select", "header-actions", "page-header"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=EntityBrowser-C4u55EfG.js.map
