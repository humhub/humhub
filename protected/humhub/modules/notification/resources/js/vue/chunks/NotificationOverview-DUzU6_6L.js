/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from notification/vue/ via `grunt build-vue --module=notification`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i18n, events, log } from "@humhub/vue";
import { openBlock, createElementBlock, createElementVNode, Fragment, renderList, normalizeClass, createCommentVNode, createTextVNode, toDisplayString, resolveComponent, createVNode, withCtx } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-Dd5hpZII.js";
import { _ as __hhComponent$2, m as markAsSeen } from "./NotificationList-DSqLDWCO.js";
const _sfc_main$1 = {
  props: {
    // [{id, title}] - the notification categories the server offers (localized).
    filters: { type: Array, default: () => [] },
    // Currently selected category ids.
    selected: { type: Array, default: () => [] },
    // '' (all), 'unseen' or 'seen'.
    seen: { type: String, default: "" },
    // Server-rendered icon markup per option: {all, unseen, seen}.
    icons: { type: Object, default: () => ({}) }
  },
  emits: ["change"],
  computed: {
    seenOptions() {
      return [
        { value: "", label: i18n.t("NotificationModule.base", "All"), icon: this.icons.all },
        { value: "unseen", label: i18n.t("NotificationModule.base", "Unseen"), icon: this.icons.unseen },
        { value: "seen", label: i18n.t("NotificationModule.base", "Seen"), icon: this.icons.seen }
      ];
    },
    seenFilterLabel() {
      return i18n.t("NotificationModule.base", "Filter");
    },
    categoriesLabel() {
      return i18n.t("NotificationModule.base", "Categories");
    },
    allLabel() {
      return i18n.t("NotificationModule.base", "All");
    },
    allSelected() {
      return this.filters.length > 0 && this.selected.length === this.filters.length;
    }
  },
  methods: {
    selectSeen(value) {
      this.emitChange({ seen: value });
    },
    toggleAll(checked) {
      this.emitChange({ categories: checked ? this.filters.map((filter) => filter.id) : [] });
    },
    toggleCategory(id, checked) {
      const categories = checked ? [...this.selected, id] : this.selected.filter((candidate) => candidate !== id);
      this.emitChange({ categories });
    },
    emitChange(changed) {
      this.$emit("change", {
        categories: changed.categories !== void 0 ? changed.categories : [...this.selected],
        seen: changed.seen !== void 0 ? changed.seen : this.seen
      });
    }
  }
};
const _hoisted_1$1 = { class: "form-checkboxes-normal" };
const _hoisted_2$1 = ["aria-label"];
const _hoisted_3$1 = ["aria-pressed", "onClick"];
const _hoisted_4$1 = ["innerHTML"];
const _hoisted_5$1 = ["aria-label"];
const _hoisted_6$1 = { class: "form-check" };
const _hoisted_7$1 = ["checked"];
const _hoisted_8$1 = {
  class: "form-check-label",
  for: "notification-filter-all"
};
const _hoisted_9$1 = ["id", "checked", "onChange"];
const _hoisted_10$1 = ["for"];
function _sfc_render$1(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("div", _hoisted_1$1, [
    createElementVNode("div", {
      class: "btn-group flex-wrap w-100 mb-3",
      role: "group",
      "aria-label": $options.seenFilterLabel
    }, [
      (openBlock(true), createElementBlock(
        Fragment,
        null,
        renderList($options.seenOptions, (option) => {
          return openBlock(), createElementBlock("button", {
            key: option.value || "all",
            type: "button",
            class: normalizeClass(["btn btn-sm", option.value === $props.seen ? "btn-primary" : "btn-light"]),
            "aria-pressed": option.value === $props.seen ? "true" : "false",
            onClick: ($event) => $options.selectSeen(option.value)
          }, [
            option.icon ? (openBlock(), createElementBlock("span", {
              key: 0,
              innerHTML: option.icon
            }, null, 8, _hoisted_4$1)) : createCommentVNode("v-if", true),
            createTextVNode(
              " " + toDisplayString(option.label),
              1
              /* TEXT */
            )
          ], 10, _hoisted_3$1);
        }),
        128
        /* KEYED_FRAGMENT */
      ))
    ], 8, _hoisted_2$1),
    createElementVNode("div", {
      class: "ps-1",
      role: "group",
      "aria-label": $options.categoriesLabel
    }, [
      createElementVNode("div", _hoisted_6$1, [
        createElementVNode("input", {
          id: "notification-filter-all",
          class: "form-check-input",
          type: "checkbox",
          checked: $options.allSelected,
          onChange: _cache[0] || (_cache[0] = ($event) => $options.toggleAll($event.target.checked))
        }, null, 40, _hoisted_7$1),
        createElementVNode(
          "label",
          _hoisted_8$1,
          toDisplayString($options.allLabel),
          1
          /* TEXT */
        )
      ]),
      (openBlock(true), createElementBlock(
        Fragment,
        null,
        renderList($props.filters, (filter) => {
          return openBlock(), createElementBlock("div", {
            key: filter.id,
            class: "form-check"
          }, [
            createElementVNode("input", {
              id: "notification-filter-" + filter.id,
              class: "form-check-input",
              type: "checkbox",
              checked: $props.selected.includes(filter.id),
              onChange: ($event) => $options.toggleCategory(filter.id, $event.target.checked)
            }, null, 40, _hoisted_9$1),
            createElementVNode("label", {
              class: "form-check-label",
              for: "notification-filter-" + filter.id
            }, toDisplayString(filter.title), 9, _hoisted_10$1)
          ]);
        }),
        128
        /* KEYED_FRAGMENT */
      ))
    ], 8, _hoisted_5$1)
  ]);
}
const __hhComponent$1 = /* @__PURE__ */ _export_sfc(_sfc_main$1, [["render", _sfc_render$1]]);
__hhComponent$1.__hhMeta = { "i18n": ["NotificationModule.base"], "uses": [] };
const SET_COUNT_EVENT = "humhub:notification:setCount";
const _sfc_main = {
  components: { NotificationFilter: __hhComponent$1, NotificationList: __hhComponent$2 },
  props: {
    // First page, inlined by the controller: {results, unseenCount, nextCursor}.
    initial: { type: Object, default: null },
    // [{id, title}] of every notification category the caller can filter by (localized).
    filters: { type: Array, default: () => [] },
    // Server-rendered icon markup of the filter: {all, unseen, seen}.
    icons: { type: Object, default: () => ({}) },
    settingsUrl: { type: String, required: true },
    pageSize: { type: Number, default: 20 }
  },
  data() {
    return {
      // Everything selected initially, like the server-rendered filter's own default.
      selectedCategories: this.filters.map((filter) => filter.id),
      seen: "",
      unseenCount: this.initial ? Number(this.initial.unseenCount || 0) : 0
    };
  },
  computed: {
    // No filter at all while every category is selected: it would only narrow the list to
    // classes the modules currently register (see the endpoint's own docblock).
    requestCategories() {
      return this.selectedCategories.length === this.filters.length ? null : this.selectedCategories;
    },
    title() {
      return i18n.t("UserModule.base", "Notifications");
    },
    // The page header's tool: the user's notification settings
    actions() {
      return [{ id: "settings", label: this.settingsLabel, icon: "settings", url: this.settingsUrl }];
    },
    filterLabel() {
      return i18n.t("NotificationModule.base", "Filter");
    },
    markSeenLabel() {
      return i18n.t("NotificationModule.base", "Mark all as seen");
    },
    settingsLabel() {
      return i18n.t("NotificationModule.base", "Notification Settings");
    },
    emptyLabel() {
      return i18n.t("NotificationModule.base", "No notifications found!");
    },
    sidebarLabel() {
      return i18n.t("base", "Sidebar");
    }
  },
  mounted() {
    events.on(SET_COUNT_EVENT, this.onSetCount);
  },
  beforeUnmount() {
    events.off(SET_COUNT_EVENT, this.onSetCount);
  },
  methods: {
    /** The menu marked everything as seen - this list's unread markers are stale. */
    onSetCount(event, count) {
      if (Number(count) === 0 && this.unseenCount !== 0) {
        this.unseenCount = 0;
        this.$refs.list.reload();
      }
    },
    onFilterChange({ categories, seen }) {
      this.selectedCategories = categories;
      this.seen = seen;
      this.$nextTick(() => this.$refs.list.reload());
    },
    onLoaded(response) {
      this.unseenCount = Number(response.unseenCount) || 0;
    },
    /** Marks only the notifications of the selected categories as seen. */
    markAsSeen() {
      return markAsSeen(null, this.requestCategories).then((response) => {
        this.unseenCount = response.unseenCount;
        events.trigger(SET_COUNT_EVENT, [this.unseenCount]);
        return this.$refs.list.reload();
      }).catch((response) => {
        log.error(response, true);
      });
    }
  }
};
const _hoisted_1 = { class: "d-flex flex-column gap-3" };
const _hoisted_2 = ["aria-label", "title"];
const _hoisted_3 = { class: "row" };
const _hoisted_4 = {
  id: "layout-content-column",
  class: "col-lg-9 layout-content-container"
};
const _hoisted_5 = { class: "card content-card" };
const _hoisted_6 = { class: "card-body" };
const _hoisted_7 = ["aria-label"];
const _hoisted_8 = { class: "card content-card" };
const _hoisted_9 = { class: "card-header" };
const _hoisted_10 = { class: "card-title" };
const _hoisted_11 = { class: "card-body" };
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_PageHeader = resolveComponent("PageHeader");
  const _component_NotificationList = resolveComponent("NotificationList");
  const _component_NotificationFilter = resolveComponent("NotificationFilter");
  return openBlock(), createElementBlock("div", _hoisted_1, [
    createVNode(_component_PageHeader, {
      title: $options.title,
      actions: $options.actions
    }, {
      actions: withCtx(() => [
        $data.unseenCount > 0 ? (openBlock(), createElementBlock("button", {
          key: 0,
          type: "button",
          id: "notification_overview_markseen",
          class: "btn btn-secondary btn-icon-only",
          "aria-label": $options.markSeenLabel,
          title: $options.markSeenLabel,
          onClick: _cache[0] || (_cache[0] = (...args) => $options.markAsSeen && $options.markAsSeen(...args))
        }, [..._cache[1] || (_cache[1] = [
          createElementVNode(
            "i",
            {
              class: "ti ti-check",
              "aria-hidden": "true"
            },
            null,
            -1
            /* CACHED */
          )
        ])], 8, _hoisted_2)) : createCommentVNode("v-if", true)
      ]),
      _: 1
      /* STABLE */
    }, 8, ["title", "actions"]),
    createElementVNode("div", _hoisted_3, [
      createElementVNode("div", _hoisted_4, [
        createElementVNode("div", _hoisted_5, [
          createElementVNode("div", _hoisted_6, [
            createVNode(_component_NotificationList, {
              ref: "list",
              id: "notification_overview_list",
              initial: $props.initial,
              "page-size": $props.pageSize,
              categories: $options.requestCategories,
              seen: $data.seen || null,
              "show-more-button": true,
              "empty-text": $options.emptyLabel,
              onLoaded: $options.onLoaded
            }, null, 8, ["initial", "page-size", "categories", "seen", "empty-text", "onLoaded"])
          ])
        ])
      ]),
      createElementVNode("aside", {
        id: "layout-sidebar",
        class: "col-lg-3 layout-sidebar-container",
        "aria-label": $options.sidebarLabel
      }, [
        createElementVNode("div", _hoisted_8, [
          createElementVNode("div", _hoisted_9, [
            createElementVNode("div", _hoisted_10, [
              createElementVNode(
                "strong",
                null,
                toDisplayString($options.filterLabel),
                1
                /* TEXT */
              ),
              _cache[2] || (_cache[2] = createElementVNode(
                "hr",
                { style: { "margin-bottom": "0" } },
                null,
                -1
                /* CACHED */
              ))
            ])
          ]),
          createElementVNode("div", _hoisted_11, [
            createVNode(_component_NotificationFilter, {
              filters: $props.filters,
              selected: $data.selectedCategories,
              seen: $data.seen,
              icons: $props.icons,
              onChange: $options.onFilterChange
            }, null, 8, ["filters", "selected", "seen", "icons", "onChange"])
          ])
        ])
      ], 8, _hoisted_7)
    ])
  ]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["NotificationModule.base", "UserModule.base", "base"], "uses": ["notification-entry", "notification-filter", "notification-list", "page-header", "space-image", "user-image"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=NotificationOverview-DUzU6_6L.js.map
