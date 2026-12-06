/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from notification/vue/ via `grunt build-vue --module=notification`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { pageTitle, events, log, i18n } from "@humhub/vue";
import { _ as __hhComponent$1, m as markAsSeen } from "./NotificationList-DSqLDWCO.js";
import { resolveComponent, openBlock, createElementBlock, Fragment, createElementVNode, withModifiers, normalizeClass, createCommentVNode, createTextVNode, toDisplayString, createVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-Dd5hpZII.js";
const LIVE_EVENT = "humhub:modules:notification:live:NewNotification";
const UPDATE_TITLE_EVENT = "humhub:modules:notification:UpdateTitleNotificationCount";
const UPDATE_COUNT_EVENT = "humhub:notification:updateCount";
const SET_COUNT_EVENT = "humhub:notification:setCount";
const LIVE_RELOAD_DELAY = 500;
const _sfc_main = {
  components: { NotificationList: __hhComponent$1 },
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
    events.on(SET_COUNT_EVENT, this.onSetCount);
    this.updateTitle();
  },
  beforeUnmount() {
    this.$refs.toggle.removeEventListener("show.bs.dropdown", this.onShow);
    this.$refs.toggle.removeEventListener("hidden.bs.dropdown", this.onHidden);
    events.off(LIVE_EVENT, this.onLiveNotification);
    events.off(UPDATE_TITLE_EVENT, this.updateTitle);
    events.off(SET_COUNT_EVENT, this.onSetCount);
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
        events.trigger(SET_COUNT_EVENT, [0]);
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
const _hoisted_1 = ["innerHTML"];
const _hoisted_2 = { class: "visually-hidden" };
const _hoisted_3 = {
  key: 0,
  id: "badge-notifications",
  class: "text-bg-danger badge badge-notifications",
  "aria-hidden": "true"
};
const _hoisted_4 = {
  id: "dropdown-notifications",
  class: "dropdown-menu"
};
const _hoisted_5 = { class: "dropdown-header" };
const _hoisted_6 = { class: "dropdown-header-actions" };
const _hoisted_7 = ["aria-label", "title"];
const _hoisted_8 = ["innerHTML"];
const _hoisted_9 = ["href", "aria-label", "title"];
const _hoisted_10 = ["innerHTML"];
const _hoisted_11 = { class: "dropdown-footer" };
const _hoisted_12 = ["href"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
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
          }, null, 10, _hoisted_1),
          createCommentVNode("\n        The name, with the unread count the badge shows beside it\n    "),
          createElementVNode("span", _hoisted_2, [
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
        _hoisted_3,
        toDisplayString($data.unseenCount),
        1
        /* TEXT */
      )) : createCommentVNode("v-if", true),
      createElementVNode("ul", _hoisted_4, [
        createElementVNode("li", null, [
          createElementVNode("div", _hoisted_5, [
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
            createElementVNode("div", _hoisted_6, [
              $data.unseenCount > 0 ? (openBlock(), createElementBlock("button", {
                key: 0,
                type: "button",
                id: "mark-seen-link",
                class: "btn-light btn btn-icon-only btn-sm",
                "aria-label": $options.markSeenLabel,
                title: $options.markSeenLabel,
                onClick: _cache[1] || (_cache[1] = (...args) => $options.markAsSeen && $options.markAsSeen(...args))
              }, [
                createElementVNode("span", { innerHTML: $props.checkIconHtml }, null, 8, _hoisted_8)
              ], 8, _hoisted_7)) : createCommentVNode("v-if", true),
              createElementVNode("a", {
                class: "btn-light btn btn-icon-only btn-sm",
                href: $props.settingsUrl,
                "aria-label": $options.settingsLabel,
                title: $options.settingsLabel
              }, [
                createElementVNode("span", { innerHTML: $props.cogIconHtml }, null, 8, _hoisted_10)
              ], 8, _hoisted_9)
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
          createElementVNode("div", _hoisted_11, [
            createElementVNode("a", {
              class: "btn btn-light col-lg-12",
              href: $props.overviewUrl
            }, toDisplayString($options.showAllLabel), 9, _hoisted_12)
          ])
        ])
      ])
    ],
    64
    /* STABLE_FRAGMENT */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["NotificationModule.base", "base"], "uses": ["notification-entry", "notification-list", "space-image", "user-image"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=NotificationMenu-DpofxPfz.js.map
