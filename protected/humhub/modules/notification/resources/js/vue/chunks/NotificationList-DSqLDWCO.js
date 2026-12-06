/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from notification/vue/ via `grunt build-vue --module=notification`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i18n, apiUrl, client, log } from "@humhub/vue";
import { resolveComponent, openBlock, createElementBlock, normalizeClass, createElementVNode, createBlock, mergeProps, createCommentVNode, toDisplayString, resolveDirective, withDirectives, Fragment, renderList, createVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-Dd5hpZII.js";
const _sfc_main$1 = {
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
const _hoisted_1$1 = ["href", "data-notification-id", "data-notification-group"];
const _hoisted_2$1 = { class: "flex-shrink-0 me-3 pt-1 img-profile-space" };
const _hoisted_3$1 = { class: "flex-grow-1" };
const _hoisted_4$1 = ["innerHTML"];
const _hoisted_5$1 = ["datetime", "title"];
const _hoisted_6 = { class: "flex-shrink-0 ms-2 order-last text-center" };
const _hoisted_7 = {
  key: 0,
  class: "badge badge-new"
};
const _hoisted_8 = { class: "visually-hidden" };
function _sfc_render$1(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_UserImage = resolveComponent("UserImage");
  const _component_SpaceImage = resolveComponent("SpaceImage");
  return openBlock(), createElementBlock("a", {
    class: normalizeClass(["d-flex", { new: $props.notification.isNew }]),
    href: $props.notification.url,
    "data-notification-id": $props.notification.id,
    "data-notification-group": $props.notification.groupKey || ""
  }, [
    createElementVNode("div", _hoisted_2$1, [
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
    createElementVNode("div", _hoisted_3$1, [
      createCommentVNode(" eslint-disable-next-line vue/no-v-html -- server-rendered sentence, see docblock "),
      createElementVNode("span", {
        innerHTML: $props.notification.html
      }, null, 8, _hoisted_4$1),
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
      }, toDisplayString($options.absoluteTime), 9, _hoisted_5$1)
    ]),
    createElementVNode("div", _hoisted_6, [
      $props.notification.isNew ? (openBlock(), createElementBlock("span", _hoisted_7, [
        createElementVNode(
          "span",
          _hoisted_8,
          toDisplayString($options.unseenLabel),
          1
          /* TEXT */
        )
      ])) : createCommentVNode("v-if", true)
    ])
  ], 10, _hoisted_1$1);
}
const __hhComponent$1 = /* @__PURE__ */ _export_sfc(_sfc_main$1, [["render", _sfc_render$1]]);
__hhComponent$1.__hhMeta = { "i18n": ["NotificationModule.base"], "uses": ["space-image", "user-image"] };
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
const _sfc_main = {
  // Internal building block of this module's islands (a `vue/components/` file is not
  // auto-registered platform-wide - see docs/develop/ui-js-vuejs-components.md), so it is
  // imported rather than resolved by tag.
  components: { NotificationEntry: __hhComponent$1 },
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
const _hoisted_1 = {
  key: 0,
  class: "list-unstyled m-0",
  role: "list"
};
const _hoisted_2 = {
  key: 1,
  class: "info"
};
const _hoisted_3 = {
  key: 2,
  class: "text-center p-2"
};
const _hoisted_4 = {
  class: "visually-hidden",
  role: "status"
};
const _hoisted_5 = {
  key: 3,
  class: "text-center p-2"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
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
      $data.items.length ? (openBlock(), createElementBlock("ul", _hoisted_1, [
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
        _hoisted_2,
        toDisplayString($options.emptyLabel),
        1
        /* TEXT */
      )) : createCommentVNode("v-if", true),
      $data.loading ? (openBlock(), createElementBlock("div", _hoisted_3, [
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
          _hoisted_4,
          toDisplayString($options.loadingLabel),
          1
          /* TEXT */
        )
      ])) : createCommentVNode("v-if", true),
      $props.showMoreButton && $options.hasMore && !$data.loading ? (openBlock(), createElementBlock("div", _hoisted_5, [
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
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["NotificationModule.base", "base"], "uses": ["notification-entry", "space-image", "user-image"] };
export {
  __hhComponent as _,
  markAsSeen as m
};
//# sourceMappingURL=NotificationList-DSqLDWCO.js.map
