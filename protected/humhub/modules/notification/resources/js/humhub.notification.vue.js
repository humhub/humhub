/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from notification/vue/ via `grunt build-vue --module=notification`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i18n, client, apiUrl, log, pageTitle, events, modal, status, register } from "@humhub/vue";
import { resolveComponent, openBlock, createElementBlock, normalizeClass, createElementVNode, createBlock, mergeProps, createCommentVNode, toDisplayString, resolveDirective, withDirectives, Fragment, renderList, createVNode, withModifiers, createTextVNode, withCtx, resolveDynamicComponent } from "vue";
const _export_sfc = (sfc, props) => {
  const target = sfc.__vccOpts || sfc;
  for (const [key, val] of props) {
    target[key] = val;
  }
  return target;
};
const _sfc_main$5 = {
  props: {
    // Serialized notification (NotificationSerializer::notification()).
    notification: { type: Object, required: true }
  },
  computed: {
    // The unread dot, for a screen reader
    unseenLabel() {
      return i18n.t("NotificationModule.base", "Unseen");
    },
    absoluteTime() {
      return this.notification.createdAt ? new Date(this.notification.createdAt).toLocaleString() : "";
    }
  }
};
const _hoisted_1$5 = ["href", "data-notification-id", "data-notification-group"];
const _hoisted_2$5 = { class: "flex-shrink-0 me-3 pt-1 img-profile-space" };
const _hoisted_3$5 = { class: "flex-grow-1" };
const _hoisted_4$5 = ["innerHTML"];
const _hoisted_5$5 = ["datetime", "title"];
const _hoisted_6$4 = { class: "flex-shrink-0 ms-2 order-last text-center" };
const _hoisted_7$4 = {
  key: 0,
  class: "badge badge-new"
};
const _hoisted_8$4 = { class: "visually-hidden" };
function _sfc_render$5(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_UserImage = resolveComponent("UserImage");
  const _component_SpaceImage = resolveComponent("SpaceImage");
  return openBlock(), createElementBlock("a", {
    class: normalizeClass(["d-flex", { new: $props.notification.isNew }]),
    href: $props.notification.url,
    "data-notification-id": $props.notification.id,
    "data-notification-group": $props.notification.groupKey || ""
  }, [
    createElementVNode("div", _hoisted_2$5, [
      $props.notification.originator ? (openBlock(), createBlock(
        _component_UserImage,
        mergeProps({ key: 0 }, $props.notification.originator, {
          width: 32,
          link: false
        }),
        null,
        16
        /* FULL_PROPS */
      )) : createCommentVNode("v-if", true),
      $props.notification.space ? (openBlock(), createBlock(
        _component_SpaceImage,
        mergeProps({ key: 1 }, $props.notification.space, {
          width: 20,
          link: false,
          class: "img-space"
        }),
        null,
        16
        /* FULL_PROPS */
      )) : createCommentVNode("v-if", true)
    ]),
    createElementVNode("div", _hoisted_3$5, [
      createCommentVNode(" eslint-disable-next-line vue/no-v-html -- server-rendered sentence, see docblock "),
      createElementVNode("span", {
        innerHTML: $props.notification.html
      }, null, 8, _hoisted_4$5),
      _cache[0] || (_cache[0] = createElementVNode(
        "br",
        null,
        null,
        -1
        /* CACHED */
      )),
      createElementVNode("time", {
        class: "tt time timeago",
        "data-ui-addition": "timeago",
        datetime: $props.notification.createdAt,
        title: $options.absoluteTime
      }, toDisplayString($options.absoluteTime), 9, _hoisted_5$5)
    ]),
    createElementVNode("div", _hoisted_6$4, [
      $props.notification.isNew ? (openBlock(), createElementBlock("span", _hoisted_7$4, [
        createElementVNode(
          "span",
          _hoisted_8$4,
          toDisplayString($options.unseenLabel),
          1
          /* TEXT */
        )
      ])) : createCommentVNode("v-if", true)
    ])
  ], 10, _hoisted_1$5);
}
const __hhComponent$5 = /* @__PURE__ */ _export_sfc(_sfc_main$5, [["render", _sfc_render$5]]);
__hhComponent$5.__hhMeta = { "i18n": ["NotificationModule.base"], "uses": ["space-image", "user-image"] };
const fetchNotifications = ({ cursor = null, limit = null, categories = null, seen = null } = {}) => {
  const params = {};
  if (cursor) {
    params.cursor = cursor;
  }
  if (limit) {
    params.limit = limit;
  }
  if (Array.isArray(categories)) {
    params.categories = categories.length ? categories : [""];
  }
  if (seen) {
    params.seen = seen;
  }
  return client.get(apiUrl("notification", params)).then(normalizePage);
};
const markAsSeen = (ids = null, categories = null) => {
  if (Array.isArray(ids) && !ids.length) {
    return Promise.resolve(null);
  }
  const url = apiUrl("notification/mark-as-seen");
  let request;
  if (Array.isArray(ids)) {
    request = client.post(url, { data: { ids } });
  } else if (Array.isArray(categories)) {
    request = client.post(url, { data: { categories: categories.length ? categories : [""] } });
  } else {
    request = client.post(url);
  }
  return request.then((response) => ({ unseenCount: Number(response && response.unseenCount || 0) }));
};
const normalizePage = (response) => ({
  results: response && response.results || [],
  unseenCount: Number(response && response.unseenCount || 0),
  nextCursor: response && response.nextCursor || null
});
const _sfc_main$4 = {
  // Internal building block of this module's islands (a `vue/components/` file is not
  // auto-registered platform-wide - see docs/develop/ui-js-vuejs-components.md), so it is
  // imported rather than resolved by tag.
  components: { NotificationEntry: __hhComponent$5 },
  props: {
    // Optional first page from the server (inlined by the widget), so the first paint of
    // the overview page costs no request.
    initial: { type: Object, default: null },
    // Filters, forwarded to the endpoint (see notificationApi.js).
    categories: { type: Array, default: null },
    seen: { type: String, default: null },
    pageSize: { type: Number, default: 6 },
    showMoreButton: { type: Boolean, default: false },
    // Scroll-paging (the dropdown): distance from the bottom, in pixels, that triggers the
    // next page.
    scrollThreshold: { type: Number, default: 20 },
    emptyText: { type: String, default: null }
  },
  emits: ["loaded"],
  data() {
    return {
      items: this.initial ? [...this.initial.results || []] : [],
      nextCursor: this.initial ? this.initial.nextCursor || null : null,
      loading: false,
      // Nothing fetched yet AND nothing handed over: the first `reload()` is the initial
      // load rather than a refresh.
      loaded: !!this.initial
    };
  },
  computed: {
    hasMore() {
      return this.nextCursor !== null;
    },
    emptyLabel() {
      return this.emptyText || i18n.t("NotificationModule.base", "There are no notifications yet.");
    },
    showMoreLabel() {
      return i18n.t("NotificationModule.base", "Show all notifications");
    },
    loadingLabel() {
      return i18n.t("base", "Loading...");
    }
  },
  methods: {
    /** Fetches the first page, replacing what is listed. */
    reload() {
      return this.fetch(null, true);
    },
    /** Appends the next page. */
    loadMore() {
      if (this.loading || !this.hasMore) {
        return Promise.resolve();
      }
      return this.fetch(this.nextCursor, false);
    },
    fetch(cursor, replace) {
      this.loading = true;
      return fetchNotifications({
        cursor,
        limit: this.pageSize,
        categories: this.categories,
        seen: this.seen
      }).then((response) => {
        this.items = replace ? response.results : [...this.items, ...response.results];
        this.nextCursor = response.nextCursor;
        this.loaded = true;
        this.$emit("loaded", response);
      }).catch((response) => {
        log.error(response, true);
      }).finally(() => {
        this.loading = false;
      });
    },
    /**
     * Inserts a live-arrived notification at the top. Already-listed entries are replaced
     * in place (a grouped notification whose group grew keeps its position rather than
     * appearing twice).
     */
    prepend(entry) {
      const index = this.indexOf(entry);
      if (index === -1) {
        this.items = [entry, ...this.items];
        return;
      }
      const items = [...this.items];
      items.splice(index, 1);
      this.items = [entry, ...items];
    },
    /** @returns {boolean} whether this id or group is already listed. */
    has(entry) {
      return this.indexOf(entry) !== -1;
    },
    indexOf(entry) {
      return this.items.findIndex((item) => item.id === entry.id || !!entry.groupKey && item.groupKey === entry.groupKey);
    },
    onScroll() {
      const element = this.$refs.list;
      if (!element || this.loading || !this.hasMore) {
        return;
      }
      if (element.scrollTop + element.clientHeight >= element.scrollHeight - this.scrollThreshold) {
        this.loadMore();
      }
    }
  }
};
const _hoisted_1$4 = {
  key: 0,
  class: "list-unstyled m-0",
  role: "list"
};
const _hoisted_2$4 = {
  key: 1,
  class: "info"
};
const _hoisted_3$4 = {
  key: 2,
  class: "text-center p-2"
};
const _hoisted_4$4 = {
  class: "visually-hidden",
  role: "status"
};
const _hoisted_5$4 = {
  key: 3,
  class: "text-center p-2"
};
function _sfc_render$4(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_NotificationEntry = resolveComponent("NotificationEntry");
  const _directive_additions = resolveDirective("additions");
  return withDirectives((openBlock(), createElementBlock(
    "div",
    {
      ref: "list",
      class: "hh-list",
      onScroll: _cache[1] || (_cache[1] = (...args) => $options.onScroll && $options.onScroll(...args))
    },
    [
      createCommentVNode(" A list for screen readers (WCAG 1.3.1); `role` because Safari drops it with `list-style: none` "),
      $data.items.length ? (openBlock(), createElementBlock("ul", _hoisted_1$4, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($data.items, (entry) => {
            return openBlock(), createElementBlock("li", {
              key: entry.id
            }, [
              createVNode(_component_NotificationEntry, { notification: entry }, null, 8, ["notification"])
            ]);
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ])) : createCommentVNode("v-if", true),
      !$data.items.length && !$data.loading ? (openBlock(), createElementBlock(
        "div",
        _hoisted_2$4,
        toDisplayString($options.emptyLabel),
        1
        /* TEXT */
      )) : createCommentVNode("v-if", true),
      $data.loading ? (openBlock(), createElementBlock("div", _hoisted_3$4, [
        _cache[2] || (_cache[2] = createElementVNode(
          "span",
          {
            class: "spinner-border spinner-border-sm",
            "aria-hidden": "true"
          },
          null,
          -1
          /* CACHED */
        )),
        createElementVNode(
          "span",
          _hoisted_4$4,
          toDisplayString($options.loadingLabel),
          1
          /* TEXT */
        )
      ])) : createCommentVNode("v-if", true),
      $props.showMoreButton && $options.hasMore && !$data.loading ? (openBlock(), createElementBlock("div", _hoisted_5$4, [
        createElementVNode(
          "button",
          {
            type: "button",
            class: "btn btn-more",
            onClick: _cache[0] || (_cache[0] = (...args) => $options.loadMore && $options.loadMore(...args))
          },
          toDisplayString($options.showMoreLabel),
          1
          /* TEXT */
        )
      ])) : createCommentVNode("v-if", true)
    ],
    32
    /* NEED_HYDRATION */
  )), [
    [_directive_additions]
  ]);
}
const __hhComponent$4 = /* @__PURE__ */ _export_sfc(_sfc_main$4, [["render", _sfc_render$4]]);
__hhComponent$4.__hhMeta = { "i18n": ["NotificationModule.base", "base"], "uses": ["notification-entry", "space-image", "user-image"] };
const LIVE_EVENT = "humhub:modules:notification:live:NewNotification";
const UPDATE_TITLE_EVENT = "humhub:modules:notification:UpdateTitleNotificationCount";
const UPDATE_COUNT_EVENT = "humhub:notification:updateCount";
const SET_COUNT_EVENT$1 = "humhub:notification:setCount";
const LIVE_RELOAD_DELAY = 500;
const _sfc_main$3 = {
  components: { NotificationList: __hhComponent$4 },
  props: {
    // First page, inlined by the widget: {results, unseenCount, nextCursor}.
    initial: { type: Object, default: null },
    overviewUrl: { type: String, required: true },
    settingsUrl: { type: String, required: true },
    // Server-rendered icon markup (the icon provider is pluggable, see `Icon`).
    bellIconHtml: { type: String, default: "" },
    checkIconHtml: { type: String, default: "" },
    cogIconHtml: { type: String, default: "" },
    pageSize: { type: Number, default: 6 }
  },
  data() {
    return {
      unseenCount: this.initial ? Number(this.initial.unseenCount || 0) : 0,
      open: false,
      animate: false,
      liveReloadTimer: null
    };
  },
  computed: {
    openLabel() {
      return i18n.t("NotificationModule.base", "Open the notification dropdown menu");
    },
    headerLabel() {
      return i18n.t("NotificationModule.base", "Notifications");
    },
    unseenLabel() {
      return i18n.t("NotificationModule.base", "Unseen");
    },
    markSeenLabel() {
      return i18n.t("NotificationModule.base", "Mark all as seen");
    },
    settingsLabel() {
      return i18n.t("NotificationModule.base", "Notification Settings");
    },
    showAllLabel() {
      return i18n.t("NotificationModule.base", "Show all notifications");
    }
  },
  mounted() {
    this.$refs.toggle.addEventListener("show.bs.dropdown", this.onShow);
    this.$refs.toggle.addEventListener("hidden.bs.dropdown", this.onHidden);
    events.on(LIVE_EVENT, this.onLiveNotification);
    events.on(UPDATE_TITLE_EVENT, this.updateTitle);
    events.on(SET_COUNT_EVENT$1, this.onSetCount);
    this.updateTitle();
  },
  beforeUnmount() {
    this.$refs.toggle.removeEventListener("show.bs.dropdown", this.onShow);
    this.$refs.toggle.removeEventListener("hidden.bs.dropdown", this.onHidden);
    events.off(LIVE_EVENT, this.onLiveNotification);
    events.off(UPDATE_TITLE_EVENT, this.updateTitle);
    events.off(SET_COUNT_EVENT$1, this.onSetCount);
    clearTimeout(this.liveReloadTimer);
  },
  methods: {
    onShow() {
      this.open = true;
      this.$refs.list.reload();
    },
    onHidden() {
      this.open = false;
    },
    onLoaded(response) {
      this.setCount(response.unseenCount);
    },
    onSetCount(event, count) {
      this.setCount(count);
    },
    /**
     * Live events carry ids only. Anything already listed is not news; anything else
     * refreshes the list - and with it the count, see "Live updates".
     */
    onLiveNotification(event, liveEvents) {
      const fresh = (liveEvents || []).filter((liveEvent) => {
        const data = liveEvent.data || {};
        return !this.$refs.list.has({
          id: Number(data.notificationId),
          groupKey: data.notificationGroup || null
        });
      });
      if (!fresh.length) {
        return;
      }
      clearTimeout(this.liveReloadTimer);
      if (this.open) {
        this.$refs.list.reload();
        return;
      }
      this.liveReloadTimer = setTimeout(() => {
        this.liveReloadTimer = null;
        this.$refs.list.reload();
      }, LIVE_RELOAD_DELAY);
    },
    markAsSeen() {
      return markAsSeen().then(() => {
        this.setCount(0);
        events.trigger(SET_COUNT_EVENT$1, [0]);
        if (this.open) {
          this.$refs.list.reload();
        }
      }).catch((response) => {
        log.error(response, true);
      });
    },
    setCount(count) {
      const next = Number(count) || 0;
      if (next === this.unseenCount) {
        return;
      }
      if (next > this.unseenCount) {
        this.animate = false;
        this.$nextTick(() => {
          this.animate = true;
        });
      }
      this.unseenCount = next;
      events.trigger(UPDATE_COUNT_EVENT, [next]);
      this.updateTitle();
    },
    /**
     * `(3) Dashboard - HumHub` - own unread count plus the mail module's unread messages,
     * the exact arithmetic `humhub.notification.js` did.
     */
    updateTitle() {
      const base = pageTitle() || document.title;
      let count = this.unseenCount;
      const mail = window.humhub && window.humhub.modules && window.humhub.modules.mail;
      if (mail && mail.notification && typeof mail.notification.getNewMessageCount === "function") {
        count += Number(mail.notification.getNewMessageCount()) || 0;
      }
      document.title = count > 0 ? "(" + count + ") " + base : base;
    }
  }
};
const _hoisted_1$3 = ["innerHTML"];
const _hoisted_2$3 = { class: "visually-hidden" };
const _hoisted_3$3 = {
  key: 0,
  id: "badge-notifications",
  class: "badge badge-danger badge-notifications",
  "aria-hidden": "true"
};
const _hoisted_4$3 = {
  id: "dropdown-notifications",
  class: "dropdown-menu"
};
const _hoisted_5$3 = { class: "dropdown-header" };
const _hoisted_6$3 = { class: "dropdown-header-actions" };
const _hoisted_7$3 = ["aria-label", "title"];
const _hoisted_8$3 = ["innerHTML"];
const _hoisted_9$3 = ["href", "aria-label", "title"];
const _hoisted_10$3 = ["innerHTML"];
const _hoisted_11$2 = { class: "dropdown-footer" };
const _hoisted_12$1 = ["href"];
function _sfc_render$3(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_NotificationList = resolveComponent("NotificationList");
  return openBlock(), createElementBlock(
    Fragment,
    null,
    [
      createElementVNode(
        "a",
        {
          ref: "toggle",
          href: "#",
          id: "icon-notifications",
          "data-bs-toggle": "dropdown",
          "aria-expanded": "false",
          onClick: _cache[0] || (_cache[0] = withModifiers(() => {
          }, ["prevent"]))
        },
        [
          createElementVNode("span", {
            class: normalizeClass({ "animated swing": $data.animate }),
            innerHTML: $props.bellIconHtml
          }, null, 10, _hoisted_1$3),
          createCommentVNode("\n        The name, with the unread count the badge shows beside it\n    "),
          createElementVNode("span", _hoisted_2$3, [
            createTextVNode(
              toDisplayString($options.openLabel),
              1
              /* TEXT */
            ),
            $data.unseenCount > 0 ? (openBlock(), createElementBlock(
              Fragment,
              { key: 0 },
              [
                createTextVNode(
                  ", " + toDisplayString($data.unseenCount) + " " + toDisplayString($options.unseenLabel),
                  1
                  /* TEXT */
                )
              ],
              64
              /* STABLE_FRAGMENT */
            )) : createCommentVNode("v-if", true)
          ])
        ],
        512
        /* NEED_PATCH */
      ),
      $data.unseenCount > 0 ? (openBlock(), createElementBlock(
        "span",
        _hoisted_3$3,
        toDisplayString($data.unseenCount),
        1
        /* TEXT */
      )) : createCommentVNode("v-if", true),
      createElementVNode("ul", _hoisted_4$3, [
        createElementVNode("li", null, [
          createElementVNode("div", _hoisted_5$3, [
            _cache[2] || (_cache[2] = createElementVNode(
              "div",
              { class: "arrow" },
              null,
              -1
              /* CACHED */
            )),
            createTextVNode(
              " " + toDisplayString($options.headerLabel) + " ",
              1
              /* TEXT */
            ),
            createElementVNode("div", _hoisted_6$3, [
              $data.unseenCount > 0 ? (openBlock(), createElementBlock("button", {
                key: 0,
                type: "button",
                id: "mark-seen-link",
                class: "btn-light btn btn-icon-only btn-sm",
                "aria-label": $options.markSeenLabel,
                title: $options.markSeenLabel,
                onClick: _cache[1] || (_cache[1] = (...args) => $options.markAsSeen && $options.markAsSeen(...args))
              }, [
                createElementVNode("span", { innerHTML: $props.checkIconHtml }, null, 8, _hoisted_8$3)
              ], 8, _hoisted_7$3)) : createCommentVNode("v-if", true),
              createElementVNode("a", {
                class: "btn-light btn btn-icon-only btn-sm",
                href: $props.settingsUrl,
                "aria-label": $options.settingsLabel,
                title: $options.settingsLabel
              }, [
                createElementVNode("span", { innerHTML: $props.cogIconHtml }, null, 8, _hoisted_10$3)
              ], 8, _hoisted_9$3)
            ])
          ])
        ]),
        createElementVNode("li", null, [
          createVNode(_component_NotificationList, {
            ref: "list",
            class: "dropdown-item",
            initial: $props.initial,
            "page-size": $props.pageSize,
            onLoaded: $options.onLoaded
          }, null, 8, ["initial", "page-size", "onLoaded"])
        ]),
        createElementVNode("li", null, [
          createElementVNode("div", _hoisted_11$2, [
            createElementVNode("a", {
              class: "btn btn-light col-lg-12",
              href: $props.overviewUrl
            }, toDisplayString($options.showAllLabel), 9, _hoisted_12$1)
          ])
        ])
      ])
    ],
    64
    /* STABLE_FRAGMENT */
  );
}
const __hhComponent$3 = /* @__PURE__ */ _export_sfc(_sfc_main$3, [["render", _sfc_render$3]]);
__hhComponent$3.__hhMeta = { "i18n": ["NotificationModule.base", "base"], "uses": ["notification-entry", "notification-list", "space-image", "user-image"] };
const _sfc_main$2 = {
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
const _hoisted_1$2 = { class: "form-checkboxes-normal" };
const _hoisted_2$2 = ["aria-label"];
const _hoisted_3$2 = ["aria-pressed", "onClick"];
const _hoisted_4$2 = ["innerHTML"];
const _hoisted_5$2 = ["aria-label"];
const _hoisted_6$2 = { class: "form-check" };
const _hoisted_7$2 = ["checked"];
const _hoisted_8$2 = {
  class: "form-check-label",
  for: "notification-filter-all"
};
const _hoisted_9$2 = ["id", "checked", "onChange"];
const _hoisted_10$2 = ["for"];
function _sfc_render$2(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("div", _hoisted_1$2, [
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
            }, null, 8, _hoisted_4$2)) : createCommentVNode("v-if", true),
            createTextVNode(
              " " + toDisplayString(option.label),
              1
              /* TEXT */
            )
          ], 10, _hoisted_3$2);
        }),
        128
        /* KEYED_FRAGMENT */
      ))
    ], 8, _hoisted_2$2),
    createElementVNode("div", {
      class: "ps-1",
      role: "group",
      "aria-label": $options.categoriesLabel
    }, [
      createElementVNode("div", _hoisted_6$2, [
        createElementVNode("input", {
          id: "notification-filter-all",
          class: "form-check-input",
          type: "checkbox",
          checked: $options.allSelected,
          onChange: _cache[0] || (_cache[0] = ($event) => $options.toggleAll($event.target.checked))
        }, null, 40, _hoisted_7$2),
        createElementVNode(
          "label",
          _hoisted_8$2,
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
            }, null, 40, _hoisted_9$2),
            createElementVNode("label", {
              class: "form-check-label",
              for: "notification-filter-" + filter.id
            }, toDisplayString(filter.title), 9, _hoisted_10$2)
          ]);
        }),
        128
        /* KEYED_FRAGMENT */
      ))
    ], 8, _hoisted_5$2)
  ]);
}
const __hhComponent$2 = /* @__PURE__ */ _export_sfc(_sfc_main$2, [["render", _sfc_render$2]]);
__hhComponent$2.__hhMeta = { "i18n": ["NotificationModule.base"], "uses": [] };
const SET_COUNT_EVENT = "humhub:notification:setCount";
const _sfc_main$1 = {
  components: { NotificationFilter: __hhComponent$2, NotificationList: __hhComponent$4 },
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
const _hoisted_1$1 = { class: "d-flex flex-column gap-3" };
const _hoisted_2$1 = ["aria-label", "title"];
const _hoisted_3$1 = { class: "row" };
const _hoisted_4$1 = {
  id: "layout-content-column",
  class: "col-lg-9 layout-content-container"
};
const _hoisted_5$1 = { class: "card content-card" };
const _hoisted_6$1 = { class: "card-body" };
const _hoisted_7$1 = ["aria-label"];
const _hoisted_8$1 = { class: "card content-card" };
const _hoisted_9$1 = { class: "card-header" };
const _hoisted_10$1 = { class: "card-title" };
const _hoisted_11$1 = { class: "card-body" };
function _sfc_render$1(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_PageHeader = resolveComponent("PageHeader");
  const _component_NotificationList = resolveComponent("NotificationList");
  const _component_NotificationFilter = resolveComponent("NotificationFilter");
  return openBlock(), createElementBlock("div", _hoisted_1$1, [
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
        ])], 8, _hoisted_2$1)) : createCommentVNode("v-if", true)
      ]),
      _: 1
      /* STABLE */
    }, 8, ["title", "actions"]),
    createElementVNode("div", _hoisted_3$1, [
      createElementVNode("div", _hoisted_4$1, [
        createElementVNode("div", _hoisted_5$1, [
          createElementVNode("div", _hoisted_6$1, [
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
        createElementVNode("div", _hoisted_8$1, [
          createElementVNode("div", _hoisted_9$1, [
            createElementVNode("div", _hoisted_10$1, [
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
          createElementVNode("div", _hoisted_11$1, [
            createVNode(_component_NotificationFilter, {
              filters: $props.filters,
              selected: $data.selectedCategories,
              seen: $data.seen,
              icons: $props.icons,
              onChange: $options.onFilterChange
            }, null, 8, ["filters", "selected", "seen", "icons", "onChange"])
          ])
        ])
      ], 8, _hoisted_7$1)
    ])
  ]);
}
const __hhComponent$1 = /* @__PURE__ */ _export_sfc(_sfc_main$1, [["render", _sfc_render$1]]);
__hhComponent$1.__hhMeta = { "i18n": ["NotificationModule.base", "UserModule.base", "base"], "uses": ["notification-entry", "notification-filter", "notification-list", "page-header", "space-image", "user-image"] };
const clone = (value) => JSON.parse(JSON.stringify(value));
const SPACES_DEBOUNCE_MS = 600;
const mergePatch = (target, patch) => {
  Object.entries(patch.categories || {}).forEach(([categoryId, switches]) => {
    target.categories = target.categories || {};
    target.categories[categoryId] = { ...target.categories[categoryId] || {}, ...switches };
  });
  if (patch.spaces !== void 0) {
    target.spaces = patch.spaces;
  }
  if (patch.privacy !== void 0) {
    target.privacy = patch.privacy;
  }
  return target;
};
let radioUid = 0;
const _sfc_main = {
  name: "NotificationSettings",
  props: {
    initial: { type: Object, required: true },
    settingsUrl: { type: String, required: true },
    resetUrl: { type: String, default: null },
    resetAllUrl: { type: String, default: null },
    scope: { type: String, default: "user" }
  },
  data() {
    return {
      ...this.stateOf(this.initial),
      expanded: {},
      resetting: false,
      spacesInputId: "notificationsettings-spaces",
      radioName: `notificationsettings-${++radioUid}`
    };
  },
  created() {
    this.knownSpaces = this.spacesOf(this.initial);
    this.saved = this.snapshot();
    this.inFlight = null;
    this.pending = null;
    this.spacesTimer = null;
  },
  beforeUnmount() {
    clearTimeout(this.spacesTimer);
  },
  computed: {
    labels() {
      return {
        intro: i18n.t("NotificationModule.base", "Pick a profile for where your notifications reach you. Any change below turns it into “Custom”."),
        profile: i18n.t("NotificationModule.base", "Profile"),
        categories: i18n.t("NotificationModule.base", "Categories"),
        fromModules: i18n.t("NotificationModule.base", "From modules"),
        alwaysOn: i18n.t("NotificationModule.base", "Always on"),
        on: i18n.t("NotificationModule.base", "on"),
        off: i18n.t("NotificationModule.base", "off"),
        spaces: i18n.t("NotificationModule.base", "From these Spaces"),
        spacesPlaceholder: i18n.t("NotificationModule.base", "Add a Space…"),
        saved: i18n.t("base", "Saved"),
        autosave: i18n.t("NotificationModule.base", "Changes are saved right away."),
        reset: i18n.t("NotificationModule.base", "Reset to defaults"),
        resetConfirm: i18n.t("NotificationModule.base", "Do you want to reset your notification settings to the defaults?"),
        resetAll: i18n.t("NotificationModule.base", "Reset all users"),
        resetAllConfirm: i18n.t("NotificationModule.base", "Do you want to reset the settings concerning notifications for all users?"),
        privacy: i18n.t("NotificationModule.base", "Privacy of e-mails and push messages"),
        privacyIntro: i18n.t("NotificationModule.base", "How much notification e-mails, push messages and the activity summary e-mail (E-Mail Summaries) show. They leave the network and may be read on a lock screen or in a shared mailbox. The notifications in the network always show everything."),
        privacyFixed: i18n.t("NotificationModule.base", "This setting is set in the configuration file and cannot be changed here.")
      };
    },
    privacyModes() {
      return [
        {
          id: "full",
          title: i18n.t("NotificationModule.base", "Full details"),
          description: i18n.t("NotificationModule.base", "Names, content previews and the content itself."),
          example: i18n.t("NotificationModule.base", "Jane Doe commented on your post “Budget 2027”.")
        },
        {
          id: "redacted",
          title: i18n.t("NotificationModule.base", "Hide content"),
          description: i18n.t("NotificationModule.base", "Who did what, without the content, titles or Space names."),
          example: i18n.t("NotificationModule.base", "Jane Doe commented on your post.")
        },
        {
          id: "minimal",
          title: i18n.t("NotificationModule.base", "Minimal"),
          description: i18n.t("NotificationModule.base", "Only the kind of notification and how many, without names."),
          example: i18n.t("NotificationModule.base", "New notification: Reactions on my content")
        }
      ];
    },
    profiles() {
      return [
        { id: "everything", title: i18n.t("NotificationModule.base", "Everything"), description: i18n.t("NotificationModule.base", "Every category on all channels.") },
        { id: "recommended", title: i18n.t("NotificationModule.base", "Recommended"), description: i18n.t("NotificationModule.base", "The defaults of this network.") },
        { id: "important", title: i18n.t("NotificationModule.base", "Important only"), description: i18n.t("NotificationModule.base", "Only what is addressed to you by e-mail and push.") },
        { id: "custom", title: i18n.t("NotificationModule.base", "Custom"), description: i18n.t("NotificationModule.base", "Your own choice below.") }
      ];
    },
    showProfiles() {
      return this.scope === "user" && this.defaults !== null;
    },
    // The profile the current switches equal, else `custom`.
    profile() {
      const current = this.switches();
      const match = ["recommended", "everything", "important"].find((id) => this.categories.every((category) => Object.keys(category.channels).every((channelId) => current[category.id][channelId] === this.profileValue(id, category, channelId))));
      return match || "custom";
    },
    // The core's categories, then those of modules under their own heading; each an accordion.
    categoryGroups() {
      return [false, true].map((module) => ({ module, items: this.categories.filter((category) => !!category.module === module) })).filter((group) => group.items.length);
    },
    spacesFilter() {
      return { key: "spaces", label: this.labels.spaces, placeholder: this.labels.spacesPlaceholder, multiple: true };
    }
  },
  methods: {
    // The editable state of a payload: a copy, so a reset can replace it wholesale.
    stateOf(payload) {
      const selected = payload.spaces?.selected || [];
      return {
        channels: clone(payload.channels || []),
        categories: clone(payload.categories || []).map((category) => ({ ...category, channels: category.channels || {} })),
        defaults: payload.defaults ? clone(payload.defaults) : null,
        spaces: { enabled: payload.spaces?.enabled !== false },
        spaceIds: selected.map((space) => String(space.id)),
        privacy: payload.privacy ? clone(payload.privacy) : null
      };
    },
    applyState(payload) {
      this.knownSpaces = this.spacesOf(payload);
      Object.assign(this, this.stateOf(payload));
      this.saved = this.snapshot();
    },
    spacesOf(payload) {
      return Object.fromEntries((payload.spaces?.selected || []).map((space) => [String(space.id), space]));
    },
    // `{<category>: {<channel>: bool}}` of the current switches.
    switches() {
      return Object.fromEntries(this.categories.map((category) => [category.id, { ...category.channels }]));
    },
    snapshot() {
      return { categories: this.switches(), spaceIds: [...this.spaceIds], privacy: this.privacy?.mode ?? null };
    },
    channelsOf(category) {
      return this.channels.filter((channel) => Object.prototype.hasOwnProperty.call(category.channels, channel.id));
    },
    // Whether the category is always on for the channel: not switchable, or one of its `fixedChannels`.
    isFixedChannel(category, channelId) {
      return !!category.fixed || (category.fixedChannels || []).includes(channelId);
    },
    // What the profile sets the channel of the category to.
    profileValue(profileId, category, channelId) {
      if (this.isFixedChannel(category, channelId)) {
        return true;
      }
      switch (profileId) {
        case "everything":
          return true;
        case "recommended":
          return this.defaults?.[category.id]?.[channelId] !== false;
        case "important":
          return channelId === "web";
        default:
          return category.channels[channelId];
      }
    },
    isExpanded(category) {
      return !category.fixed && !!this.expanded[category.id];
    },
    toggle(category) {
      if (!category.fixed) {
        this.expanded[category.id] = !this.expanded[category.id];
      }
    },
    panelId(category) {
      return `notification-settings-category-${category.id}`;
    },
    category(id) {
      return this.categories.find((category) => category.id === id);
    },
    setSwitch(category, channelId, value) {
      category.channels[channelId] = !!value;
      this.enqueue({ categories: { [category.id]: { [channelId]: !!value } } });
    },
    setSpaces(ids) {
      this.spaceIds = ids.map(String);
      clearTimeout(this.spacesTimer);
      this.spacesTimer = setTimeout(() => {
        this.spacesTimer = null;
        this.enqueue({ spaces: this.spaceIds.map(Number) });
      }, SPACES_DEBOUNCE_MS);
    },
    selectProfile(profileId) {
      if (profileId === "custom" || profileId === this.profile) {
        return;
      }
      const patch = { categories: {} };
      this.categories.filter((category) => !category.fixed).forEach((category) => {
        Object.keys(category.channels).filter((channelId) => !this.isFixedChannel(category, channelId)).forEach((channelId) => {
          const value = this.profileValue(profileId, category, channelId);
          category.channels[channelId] = value;
          patch.categories[category.id] = patch.categories[category.id] || {};
          patch.categories[category.id][channelId] = profileId === "recommended" ? null : value;
        });
      });
      if (Object.keys(patch.categories).length) {
        this.enqueue(patch);
      }
    },
    selectPrivacy(mode) {
      if (!this.privacy || this.privacy.fixed || this.privacy.mode === mode) {
        return;
      }
      this.privacy.mode = mode;
      this.enqueue({ privacy: mode });
    },
    // A radio of a group (arrow keys move the choice natively). A choice the state does not
    // take (Custom) is put back: the group is checked by the state, not by the click.
    onRadioChange(event, select, current) {
      select();
      const group = this.$el.querySelectorAll(`input[name="${event.target.name}"]`);
      this.$nextTick(() => group.forEach((input) => {
        input.checked = input.value === current();
      }));
    },
    enqueue(patch) {
      this.pending = mergePatch(this.pending || {}, patch);
      this.flush();
    },
    flush() {
      if (this.inFlight || !this.pending) {
        return Promise.resolve();
      }
      const patch = this.pending;
      this.pending = null;
      this.$refs.form?.clearErrors();
      this.inFlight = this.request("patch", this.settingsUrl, patch).then((response) => {
        this.inFlight = null;
        this.remember(patch, response);
        if (this.pending) {
          return this.flush();
        }
        status("success", this.labels.saved);
        return null;
      }).catch((response) => {
        this.inFlight = null;
        this.revert(patch);
        if (response && response.status === 422) {
          this.$refs.form?.setErrors(response);
        } else {
          log.error(response, true);
        }
        return this.pending ? this.flush() : null;
      });
      return this.inFlight;
    },
    // A saved patch becomes the state failed requests return to; without further changes
    // waiting, the answer is the state.
    remember(patch, response) {
      Object.entries(patch.categories || {}).forEach(([categoryId, switches]) => {
        Object.keys(switches).forEach((channelId) => {
          const answered = (response?.categories || []).find((category) => category.id === categoryId)?.channels?.[channelId];
          const value = answered !== void 0 ? answered : this.category(categoryId)?.channels[channelId];
          this.saved.categories[categoryId] = { ...this.saved.categories[categoryId] || {}, [channelId]: value };
        });
      });
      if (patch.spaces !== void 0) {
        this.saved.spaceIds = patch.spaces.map(String);
      }
      if (patch.privacy !== void 0) {
        this.saved.privacy = response?.privacy?.mode ?? patch.privacy;
      }
      if (!this.pending && !this.spacesTimer && response && Array.isArray(response.categories)) {
        const expanded = this.expanded;
        this.applyState(response);
        this.expanded = expanded;
      }
    },
    // Puts what a failed patch carried back to the last saved state — unless a later change
    // of the same switch waits to be sent.
    revert(patch) {
      Object.entries(patch.categories || {}).forEach(([categoryId, switches]) => {
        const category = this.category(categoryId);
        Object.keys(switches).forEach((channelId) => {
          if (category && this.pending?.categories?.[categoryId]?.[channelId] === void 0) {
            category.channels[channelId] = this.saved.categories[categoryId]?.[channelId] ?? category.channels[channelId];
          }
        });
      });
      if (patch.spaces !== void 0 && this.pending?.spaces === void 0 && !this.spacesTimer) {
        this.spaceIds = [...this.saved.spaceIds];
      }
      if (patch.privacy !== void 0 && this.pending?.privacy === void 0 && this.privacy) {
        this.privacy.mode = this.saved.privacy;
      }
    },
    request(method, url, data) {
      const cfg = data === void 0 ? {} : { data: JSON.stringify(data), contentType: "application/json" };
      return client[method](url, cfg);
    },
    reset() {
      return this.confirmAndPost(this.resetUrl, { body: this.labels.resetConfirm }, true);
    },
    resetAll() {
      return this.confirmAndPost(this.resetAllUrl, { body: this.labels.resetAllConfirm }, false);
    },
    confirmAndPost(url, options, replace) {
      if (this.resetting || !url) {
        return Promise.resolve();
      }
      return modal.confirm(options).then((confirmed) => {
        if (!confirmed) {
          return null;
        }
        this.resetting = true;
        this.$refs.form.clearErrors();
        return client.post(url).then((response) => {
          this.resetting = false;
          if (replace) {
            this.applyState(response);
          }
          status("success", this.labels.saved);
        }).catch((response) => {
          this.resetting = false;
          log.error(response, true);
        });
      });
    },
    searchSpaces(q, pageSize) {
      return client.get(apiUrl("space", { purpose: "picker", scope: "all", q, pageSize })).then((response) => response.results || []);
    },
    // The selection comes with the payload; an id it does not name (none, normally) is asked
    // for like `SpaceFilterControl` does.
    resolveSpaces(ids) {
      const known = ids.map((id) => this.knownSpaces[id]).filter(Boolean);
      const unknown = ids.filter((id) => !this.knownSpaces[id]);
      if (!unknown.length) {
        return Promise.resolve(known);
      }
      return client.get(apiUrl("space", { purpose: "picker", scope: "all", ids: unknown.join(","), pageSize: unknown.length })).then((response) => known.concat(response.results || []));
    },
    spaceLabel(space) {
      return space.name;
    },
    spaceImageProps(space) {
      return {
        id: space.id,
        name: space.name,
        url: space.url,
        color: space.color,
        imageUrl: space.imageUrl,
        contentContainerId: space.contentContainerId ?? null
      };
    }
  }
};
const _hoisted_1 = {
  key: 0,
  class: "card content-card notification-settings-intro"
};
const _hoisted_2 = { class: "card-header" };
const _hoisted_3 = { class: "card-title notification-settings-title" };
const _hoisted_4 = { class: "card-body" };
const _hoisted_5 = { class: "notification-settings-lead" };
const _hoisted_6 = ["aria-label"];
const _hoisted_7 = ["name", "value", "checked", "data-profile", "onChange"];
const _hoisted_8 = { class: "form-check-card-body" };
const _hoisted_9 = { class: "form-check-card-title" };
const _hoisted_10 = { class: "form-check-card-text" };
const _hoisted_11 = {
  key: 0,
  class: "notification-settings-divider"
};
const _hoisted_12 = ["data-category"];
const _hoisted_13 = { class: "accordion-header" };
const _hoisted_14 = {
  class: "accordion-icon",
  "aria-hidden": "true"
};
const _hoisted_15 = { class: "accordion-title" };
const _hoisted_16 = {
  key: 0,
  class: "accordion-subtitle"
};
const _hoisted_17 = { class: "notification-settings-badges" };
const _hoisted_18 = ["data-channel", "data-on"];
const _hoisted_19 = { class: "visually-hidden" };
const _hoisted_20 = ["title"];
const _hoisted_21 = { class: "visually-hidden" };
const _hoisted_22 = ["id"];
const _hoisted_23 = { class: "accordion-body notification-settings-category-body" };
const _hoisted_24 = ["aria-label"];
const _hoisted_25 = {
  key: 0,
  class: "notification-settings-spaces"
};
const _hoisted_26 = ["for"];
const _hoisted_27 = {
  key: 1,
  class: "notification-settings-privacy"
};
const _hoisted_28 = { class: "notification-settings-subtitle" };
const _hoisted_29 = { class: "notification-settings-lead" };
const _hoisted_30 = {
  key: 0,
  class: "notification-settings-privacy-fixed"
};
const _hoisted_31 = ["aria-label", "aria-disabled"];
const _hoisted_32 = ["name", "value", "checked", "disabled", "data-privacy", "onChange"];
const _hoisted_33 = { class: "form-check-card-body" };
const _hoisted_34 = { class: "form-check-card-title" };
const _hoisted_35 = { class: "form-check-card-text" };
const _hoisted_36 = { class: "notification-settings-privacy-example" };
const _hoisted_37 = { class: "notification-settings-footer" };
const _hoisted_38 = { class: "notification-settings-autosave" };
const _hoisted_39 = ["disabled"];
const _hoisted_40 = ["disabled"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_CheckboxField = resolveComponent("CheckboxField");
  const _component_SpaceImage = resolveComponent("SpaceImage");
  const _component_PickerFilterControl = resolveComponent("PickerFilterControl");
  const _component_HumHubForm = resolveComponent("HumHubForm");
  return openBlock(), createBlock(_component_HumHubForm, {
    ref: "form",
    class: normalizeClass(["notification-settings", `notification-settings-${$props.scope}`]),
    "model-name": "NotificationSettings"
  }, {
    default: withCtx(() => [
      $options.showProfiles ? (openBlock(), createElementBlock("section", _hoisted_1, [
        createElementVNode("div", _hoisted_2, [
          createElementVNode(
            "h2",
            _hoisted_3,
            toDisplayString($options.labels.profile),
            1
            /* TEXT */
          )
        ]),
        createElementVNode("div", _hoisted_4, [
          createElementVNode(
            "p",
            _hoisted_5,
            toDisplayString($options.labels.intro),
            1
            /* TEXT */
          ),
          createElementVNode("div", {
            class: "form-check-cards",
            role: "radiogroup",
            "aria-label": $options.labels.profile
          }, [
            (openBlock(true), createElementBlock(
              Fragment,
              null,
              renderList($options.profiles, (option) => {
                return openBlock(), createElementBlock("label", {
                  key: option.id,
                  class: "form-check-card"
                }, [
                  createElementVNode("input", {
                    class: "form-check-input",
                    type: "radio",
                    name: `${$data.radioName}-profile`,
                    value: option.id,
                    checked: $options.profile === option.id,
                    "data-profile": option.id,
                    onChange: ($event) => $options.onRadioChange($event, () => $options.selectProfile(option.id), () => $options.profile)
                  }, null, 40, _hoisted_7),
                  createElementVNode("span", _hoisted_8, [
                    createElementVNode(
                      "span",
                      _hoisted_9,
                      toDisplayString(option.title),
                      1
                      /* TEXT */
                    ),
                    createElementVNode(
                      "span",
                      _hoisted_10,
                      toDisplayString(option.description),
                      1
                      /* TEXT */
                    )
                  ])
                ]);
              }),
              128
              /* KEYED_FRAGMENT */
            ))
          ], 8, _hoisted_6)
        ])
      ])) : createCommentVNode("v-if", true),
      createElementVNode(
        "section",
        {
          class: normalizeClass(["notification-settings-categories", { "card content-card": $options.showProfiles }])
        },
        [
          createElementVNode(
            "div",
            {
              class: normalizeClass(["notification-settings-head", { "card-header": $options.showProfiles }])
            },
            [
              createElementVNode(
                "h3",
                {
                  class: normalizeClass(["notification-settings-subtitle", { "card-title": $options.showProfiles }])
                },
                toDisplayString($options.labels.categories),
                3
                /* TEXT, CLASS */
              )
            ],
            2
            /* CLASS */
          ),
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.categoryGroups, (group) => {
              return openBlock(), createElementBlock(
                Fragment,
                {
                  key: group.module ? "modules" : "core"
                },
                [
                  group.module ? (openBlock(), createElementBlock(
                    "h4",
                    _hoisted_11,
                    toDisplayString($options.labels.fromModules),
                    1
                    /* TEXT */
                  )) : createCommentVNode("v-if", true),
                  createElementVNode(
                    "div",
                    {
                      class: normalizeClass(["accordion notification-settings-accordion", { "accordion-flush": $options.showProfiles }])
                    },
                    [
                      (openBlock(true), createElementBlock(
                        Fragment,
                        null,
                        renderList(group.items, (category) => {
                          return openBlock(), createElementBlock("div", {
                            key: category.id,
                            class: "accordion-item notification-settings-category",
                            "data-category": category.id
                          }, [
                            createElementVNode("h5", _hoisted_13, [
                              (openBlock(), createBlock(resolveDynamicComponent(category.fixed ? "div" : "button"), {
                                type: category.fixed ? null : "button",
                                class: normalizeClass(["accordion-button", { collapsed: !$options.isExpanded(category), "accordion-button-static": category.fixed }]),
                                "aria-expanded": category.fixed ? null : $options.isExpanded(category) ? "true" : "false",
                                "aria-controls": category.fixed ? null : $options.panelId(category),
                                onClick: ($event) => $options.toggle(category)
                              }, {
                                default: withCtx(() => [
                                  createElementVNode("span", _hoisted_14, [
                                    createElementVNode(
                                      "i",
                                      {
                                        class: normalizeClass(["ti", category.icon])
                                      },
                                      null,
                                      2
                                      /* CLASS */
                                    )
                                  ]),
                                  createElementVNode("span", _hoisted_15, [
                                    createTextVNode(
                                      toDisplayString(category.title) + " ",
                                      1
                                      /* TEXT */
                                    ),
                                    category.description ? (openBlock(), createElementBlock(
                                      "span",
                                      _hoisted_16,
                                      toDisplayString(category.description),
                                      1
                                      /* TEXT */
                                    )) : createCommentVNode("v-if", true)
                                  ]),
                                  createElementVNode("span", _hoisted_17, [
                                    (openBlock(true), createElementBlock(
                                      Fragment,
                                      null,
                                      renderList($options.channelsOf(category), (channel) => {
                                        return openBlock(), createElementBlock("span", {
                                          key: channel.id,
                                          class: normalizeClass(["badge", { "badge-accent": category.channels[channel.id] }]),
                                          "data-channel": channel.id,
                                          "data-on": category.channels[channel.id] ? "true" : "false"
                                        }, [
                                          createTextVNode(
                                            toDisplayString(channel.title),
                                            1
                                            /* TEXT */
                                          ),
                                          createElementVNode("span", _hoisted_19, [
                                            createTextVNode(
                                              ": " + toDisplayString(category.channels[channel.id] ? $options.labels.on : $options.labels.off),
                                              1
                                              /* TEXT */
                                            ),
                                            !category.fixed && $options.isFixedChannel(category, channel.id) ? (openBlock(), createElementBlock(
                                              Fragment,
                                              { key: 0 },
                                              [
                                                createTextVNode(
                                                  ", " + toDisplayString($options.labels.alwaysOn),
                                                  1
                                                  /* TEXT */
                                                )
                                              ],
                                              64
                                              /* STABLE_FRAGMENT */
                                            )) : createCommentVNode("v-if", true)
                                          ])
                                        ], 10, _hoisted_18);
                                      }),
                                      128
                                      /* KEYED_FRAGMENT */
                                    ))
                                  ]),
                                  category.fixed ? (openBlock(), createElementBlock("span", {
                                    key: 0,
                                    class: "accordion-static-icon",
                                    title: $options.labels.alwaysOn
                                  }, [
                                    _cache[2] || (_cache[2] = createElementVNode(
                                      "i",
                                      {
                                        class: "ti ti-lock",
                                        "aria-hidden": "true"
                                      },
                                      null,
                                      -1
                                      /* CACHED */
                                    )),
                                    createElementVNode(
                                      "span",
                                      _hoisted_21,
                                      toDisplayString($options.labels.alwaysOn),
                                      1
                                      /* TEXT */
                                    )
                                  ], 8, _hoisted_20)) : createCommentVNode("v-if", true)
                                ]),
                                _: 2
                                /* DYNAMIC */
                              }, 1032, ["type", "class", "aria-expanded", "aria-controls", "onClick"]))
                            ]),
                            !category.fixed && $options.isExpanded(category) ? (openBlock(), createElementBlock("div", {
                              key: 0,
                              id: $options.panelId(category),
                              class: "accordion-collapse collapse show"
                            }, [
                              createElementVNode("div", _hoisted_23, [
                                createElementVNode("div", {
                                  class: "notification-settings-channels",
                                  role: "group",
                                  "aria-label": category.title
                                }, [
                                  (openBlock(true), createElementBlock(
                                    Fragment,
                                    null,
                                    renderList($options.channelsOf(category), (channel) => {
                                      return openBlock(), createBlock(_component_CheckboxField, {
                                        key: channel.id,
                                        "model-value": $options.isFixedChannel(category, channel.id) || category.channels[channel.id],
                                        attribute: `categories.${category.id}.${channel.id}`,
                                        label: channel.title,
                                        disabled: $options.isFixedChannel(category, channel.id),
                                        hint: $options.isFixedChannel(category, channel.id) ? $options.labels.alwaysOn : null,
                                        "onUpdate:modelValue": ($event) => $options.setSwitch(category, channel.id, $event)
                                      }, null, 8, ["model-value", "attribute", "label", "disabled", "hint", "onUpdate:modelValue"]);
                                    }),
                                    128
                                    /* KEYED_FRAGMENT */
                                  ))
                                ], 8, _hoisted_24),
                                category.id === "content" && _ctx.spaces.enabled ? (openBlock(), createElementBlock("div", _hoisted_25, [
                                  createElementVNode("label", {
                                    for: $data.spacesInputId,
                                    class: "form-label"
                                  }, toDisplayString($options.labels.spaces), 9, _hoisted_26),
                                  createVNode(_component_PickerFilterControl, {
                                    "model-value": _ctx.spaceIds,
                                    filter: $options.spacesFilter,
                                    "input-id": $data.spacesInputId,
                                    multiple: true,
                                    "keep-placeholder": "",
                                    search: $options.searchSpaces,
                                    resolve: $options.resolveSpaces,
                                    "item-label": $options.spaceLabel,
                                    icon: "ti-users-group",
                                    block: "space-filter",
                                    "onUpdate:modelValue": $options.setSpaces
                                  }, {
                                    option: withCtx(({ item }) => [
                                      createVNode(
                                        _component_SpaceImage,
                                        mergeProps({ ref_for: true }, $options.spaceImageProps(item), {
                                          width: 24,
                                          link: false
                                        }),
                                        null,
                                        16
                                        /* FULL_PROPS */
                                      )
                                    ]),
                                    chip: withCtx(({ item }) => [
                                      createVNode(
                                        _component_SpaceImage,
                                        mergeProps({ ref_for: true }, $options.spaceImageProps(item), {
                                          width: 18,
                                          link: false
                                        }),
                                        null,
                                        16
                                        /* FULL_PROPS */
                                      )
                                    ]),
                                    _: 1
                                    /* STABLE */
                                  }, 8, ["model-value", "filter", "input-id", "search", "resolve", "item-label", "onUpdate:modelValue"])
                                ])) : createCommentVNode("v-if", true)
                              ])
                            ], 8, _hoisted_22)) : createCommentVNode("v-if", true)
                          ], 8, _hoisted_12);
                        }),
                        128
                        /* KEYED_FRAGMENT */
                      ))
                    ],
                    2
                    /* CLASS */
                  )
                ],
                64
                /* STABLE_FRAGMENT */
              );
            }),
            128
            /* KEYED_FRAGMENT */
          ))
        ],
        2
        /* CLASS */
      ),
      _ctx.privacy ? (openBlock(), createElementBlock("section", _hoisted_27, [
        createElementVNode(
          "h3",
          _hoisted_28,
          toDisplayString($options.labels.privacy),
          1
          /* TEXT */
        ),
        createElementVNode(
          "p",
          _hoisted_29,
          toDisplayString($options.labels.privacyIntro),
          1
          /* TEXT */
        ),
        _ctx.privacy.fixed ? (openBlock(), createElementBlock("p", _hoisted_30, [
          _cache[3] || (_cache[3] = createElementVNode(
            "i",
            {
              class: "ti ti-lock",
              "aria-hidden": "true"
            },
            null,
            -1
            /* CACHED */
          )),
          createTextVNode(
            toDisplayString($options.labels.privacyFixed),
            1
            /* TEXT */
          )
        ])) : createCommentVNode("v-if", true),
        createElementVNode("div", {
          class: "form-check-cards",
          role: "radiogroup",
          "aria-label": $options.labels.privacy,
          "aria-disabled": _ctx.privacy.fixed ? "true" : null,
          "data-field": "privacy"
        }, [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.privacyModes, (option) => {
              return openBlock(), createElementBlock("label", {
                key: option.id,
                class: "form-check-card"
              }, [
                createElementVNode("input", {
                  class: "form-check-input",
                  type: "radio",
                  name: `${$data.radioName}-privacy`,
                  value: option.id,
                  checked: _ctx.privacy.mode === option.id,
                  disabled: _ctx.privacy.fixed,
                  "data-privacy": option.id,
                  onChange: ($event) => $options.onRadioChange($event, () => $options.selectPrivacy(option.id), () => _ctx.privacy.mode)
                }, null, 40, _hoisted_32),
                createElementVNode("span", _hoisted_33, [
                  createElementVNode(
                    "span",
                    _hoisted_34,
                    toDisplayString(option.title),
                    1
                    /* TEXT */
                  ),
                  createElementVNode(
                    "span",
                    _hoisted_35,
                    toDisplayString(option.description),
                    1
                    /* TEXT */
                  ),
                  createElementVNode(
                    "span",
                    _hoisted_36,
                    toDisplayString(option.example),
                    1
                    /* TEXT */
                  )
                ])
              ]);
            }),
            128
            /* KEYED_FRAGMENT */
          ))
        ], 8, _hoisted_31)
      ])) : createCommentVNode("v-if", true),
      createElementVNode("div", _hoisted_37, [
        createElementVNode(
          "span",
          _hoisted_38,
          toDisplayString($options.labels.autosave),
          1
          /* TEXT */
        ),
        $props.scope === "user" && $props.resetUrl ? (openBlock(), createElementBlock("button", {
          key: 0,
          type: "button",
          class: "btn btn-light notification-settings-reset",
          disabled: $data.resetting,
          onClick: _cache[0] || (_cache[0] = (...args) => $options.reset && $options.reset(...args))
        }, toDisplayString($options.labels.reset), 9, _hoisted_39)) : createCommentVNode("v-if", true),
        $props.scope === "global" && $props.resetAllUrl ? (openBlock(), createElementBlock("button", {
          key: 1,
          type: "button",
          class: "btn btn-danger notification-settings-reset-all",
          disabled: $data.resetting,
          onClick: _cache[1] || (_cache[1] = (...args) => $options.resetAll && $options.resetAll(...args))
        }, toDisplayString($options.labels.resetAll), 9, _hoisted_40)) : createCommentVNode("v-if", true)
      ])
    ]),
    _: 1
    /* STABLE */
  }, 8, ["class"]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["NotificationModule.base", "base"], "uses": ["checkbox-field", "hum-hub-form", "picker-filter-control", "space-image"] };
register("NotificationMenu", __hhComponent$3, { "module": "notification" });
register("NotificationOverview", __hhComponent$1, { "module": "notification" });
register("NotificationSettings", __hhComponent, { "module": "notification" });
//# sourceMappingURL=humhub.notification.vue.js.map
