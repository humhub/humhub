/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from activity/vue/ via `grunt build-vue --module=activity`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { log, events, i18n } from "@humhub/vue";
import { _ as _export_sfc, a as __hhComponent$1, f as fetchActivities } from "./activityApi-6SIuEEEa.js";
import { resolveComponent, resolveDirective, withDirectives, openBlock, createElementBlock, createElementVNode, toDisplayString, createCommentVNode, Fragment, renderList, createBlock } from "vue";
const LIVE_EVENT = "humhub:modules:activity:live:NewActivity";
const LIVE_DEBOUNCE_MS = 1e3;
const _sfc_main = {
  components: { ActivityEntry: __hhComponent$1 },
  props: {
    // First page as `ActivityListService::page()` returns it: {results, nextCursor}.
    initial: { type: Object, default: () => ({ results: [], nextCursor: null }) },
    // Content container id the box is scoped to, 0 on the dashboard - what the endpoint
    // scopes by.
    containerId: { type: Number, default: 0 },
    // Guid of the same container, empty on the dashboard. Live events name a container by
    // guid, so this is what an arriving event is matched against.
    containerGuid: { type: String, default: "" },
    // Entries requested per page after the first.
    pageSize: { type: Number, default: 10 }
  },
  data() {
    return {
      entries: Array.isArray(this.initial.results) ? [...this.initial.results] : [],
      cursor: this.initial.nextCursor ?? null,
      loading: false,
      observer: null,
      // Head page waiting for the list to be scrolled to the top, `null` when there is
      // nothing new to show.
      pendingHead: null,
      liveTimer: null
    };
  },
  computed: {
    hasMore() {
      return this.cursor !== null;
    },
    emptyLabel() {
      return i18n.t("ActivityModule.base", "There are no activities yet.");
    },
    loadingLabel() {
      return i18n.t("base", "Loading...");
    }
  },
  mounted() {
    this.armObserver();
    events.on(LIVE_EVENT, this.onLiveActivity);
  },
  beforeUnmount() {
    this.disconnectObserver();
    events.off(LIVE_EVENT, this.onLiveActivity);
    this.clearLiveTimer();
  },
  methods: {
    /**
     * (Re)observes the sentinel. Re-arming rather than observing once is deliberate: the
     * callback then runs against the CURRENT intersection state, so a short page that
     * leaves the sentinel in view keeps the list loading instead of stalling.
     */
    armObserver() {
      if (!window.IntersectionObserver) {
        return;
      }
      this.$nextTick(() => {
        this.disconnectObserver();
        const sentinel = this.$refs.sentinel;
        if (!sentinel) {
          return;
        }
        this.observer = new IntersectionObserver((entries) => {
          if (entries.some((entry) => entry.isIntersecting)) {
            this.loadMore();
          }
        }, { root: this.$refs.list, rootMargin: "1px" });
        this.observer.observe(sentinel);
      });
    },
    disconnectObserver() {
      if (this.observer) {
        this.observer.disconnect();
        this.observer = null;
      }
    },
    loadMore() {
      if (this.loading || !this.cursor) {
        return;
      }
      this.loading = true;
      fetchActivities({
        cursor: this.cursor,
        limit: this.pageSize,
        containerId: this.containerId || null
      }).then(({ results, nextCursor }) => {
        this.entries.push(...results);
        this.cursor = nextCursor;
      }).catch((error) => {
        log.error(error, true);
      }).finally(() => {
        this.loading = false;
        this.armObserver();
      });
    },
    /**
     * A live event only tells us that something happened - what exactly is the server's
     * answer, so a burst of events costs one debounced request, not one each.
     */
    onLiveActivity(event, liveEvents) {
      const concerns = (liveEvents || []).some((liveEvent) => {
        const guid = (liveEvent.data || {}).containerGuid || null;
        return !this.containerGuid || guid === this.containerGuid;
      });
      if (!concerns) {
        return;
      }
      this.clearLiveTimer();
      this.liveTimer = setTimeout(this.refreshHead, LIVE_DEBOUNCE_MS);
    },
    clearLiveTimer() {
      if (this.liveTimer) {
        clearTimeout(this.liveTimer);
        this.liveTimer = null;
      }
    },
    /**
     * Fetches the current head of the list and reconciles it: entries already listed are
     * updated where they are, anything new waits for the list to be at the top.
     */
    refreshHead() {
      this.liveTimer = null;
      return fetchActivities({
        limit: this.pageSize,
        containerId: this.containerId || null
      }).then(({ results }) => {
        const listed = new Set(this.entries.map((entry) => entry.key));
        this.entries = this.entries.map(
          (entry) => results.find((fresh) => fresh.key === entry.key) || entry
        );
        if (results.some((fresh) => !listed.has(fresh.key))) {
          this.pendingHead = results;
          if (this.isAtTop()) {
            this.flushPending();
          }
        }
      }).catch((error) => {
        log.error(error, true);
      });
    },
    onScroll() {
      if (this.pendingHead && this.isAtTop()) {
        this.flushPending();
      }
    },
    isAtTop() {
      return !this.$refs.list || this.$refs.list.scrollTop === 0;
    },
    /**
     * Puts the waiting head page in front of the entries below it. Everything up to and
     * including the last entry the page and the list have in common is REPLACED by the
     * page: an activity that joined another group leaves an entry behind which no longer
     * exists server-side, and dropping it needs a page of truth rather than a diff.
     */
    flushPending() {
      const head = this.pendingHead;
      this.pendingHead = null;
      if (!head) {
        return;
      }
      const keys = new Set(head.map((entry) => entry.key));
      let lastCommon = -1;
      this.entries.forEach((entry, index) => {
        if (keys.has(entry.key)) {
          lastCommon = index;
        }
      });
      const tail = this.entries.slice(lastCommon + 1).filter((entry) => !keys.has(entry.key));
      this.entries = [...head, ...tail];
    }
  }
};
const _hoisted_1 = {
  key: 0,
  class: "p-3 m-0"
};
const _hoisted_2 = {
  key: 1,
  class: "text-center p-2"
};
const _hoisted_3 = {
  class: "visually-hidden",
  role: "status"
};
const _hoisted_4 = {
  key: 2,
  ref: "sentinel",
  class: "stream-end"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_ActivityEntry = resolveComponent("ActivityEntry");
  const _directive_additions = resolveDirective("additions");
  return withDirectives((openBlock(), createElementBlock(
    "div",
    {
      id: "activity-box-content",
      ref: "list",
      class: "hh-list activities",
      onScroll: _cache[0] || (_cache[0] = (...args) => $options.onScroll && $options.onScroll(...args))
    },
    [
      _cache[2] || (_cache[2] = createElementVNode(
        "hr",
        { class: "m-0" },
        null,
        -1
        /* CACHED */
      )),
      !$data.entries.length && !$data.loading ? (openBlock(), createElementBlock(
        "p",
        _hoisted_1,
        toDisplayString($options.emptyLabel),
        1
        /* TEXT */
      )) : createCommentVNode("v-if", true),
      (openBlock(true), createElementBlock(
        Fragment,
        null,
        renderList($data.entries, (entry) => {
          return openBlock(), createBlock(_component_ActivityEntry, {
            key: entry.key,
            activity: entry,
            "show-space": !$props.containerId
          }, null, 8, ["activity", "show-space"]);
        }),
        128
        /* KEYED_FRAGMENT */
      )),
      $data.loading ? (openBlock(), createElementBlock("div", _hoisted_2, [
        _cache[1] || (_cache[1] = createElementVNode(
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
          _hoisted_3,
          toDisplayString($options.loadingLabel),
          1
          /* TEXT */
        )
      ])) : createCommentVNode("v-if", true),
      $options.hasMore ? (openBlock(), createElementBlock(
        "div",
        _hoisted_4,
        null,
        512
        /* NEED_PATCH */
      )) : createCommentVNode("v-if", true)
    ],
    32
    /* NEED_HYDRATION */
  )), [
    [_directive_additions]
  ]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["ActivityModule.base", "base"], "uses": ["activity-entry", "space-image", "user-image"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=ActivityBox-Q-HOZviz.js.map
