/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from activity/vue/ via `grunt build-vue --module=activity`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { log, i18n } from "@humhub/vue";
import { _ as _export_sfc, a as __hhComponent$1, f as fetchActivities } from "./activityApi-6SIuEEEa.js";
import { resolveComponent, resolveDirective, openBlock, createElementBlock, toDisplayString, createCommentVNode, withDirectives, Fragment, renderList, createBlock, createElementVNode } from "vue";
const _sfc_main = {
  components: { ActivityEntry: __hhComponent$1 },
  props: {
    /** The content whose history this is. */
    contentId: { type: Number, required: true },
    /** Entries requested per page. */
    pageSize: { type: Number, default: 10 }
  },
  data() {
    return {
      entries: [],
      nextCursor: null,
      loading: false
    };
  },
  computed: {
    emptyLabel: () => i18n.t("ActivityModule.base", "There are no activities yet."),
    loadingLabel: () => i18n.t("base", "Loading..."),
    moreLabel: () => i18n.t("base", "Show more")
  },
  watch: {
    contentId() {
      this.entries = [];
      this.nextCursor = null;
      this.load();
    }
  },
  mounted() {
    this.load();
  },
  methods: {
    load() {
      const contentId = this.contentId;
      this.loading = true;
      return fetchActivities({ contentId, cursor: this.nextCursor, limit: this.pageSize }).then((page) => {
        if (contentId !== this.contentId) {
          return;
        }
        this.entries = this.entries.concat(page.results);
        this.nextCursor = page.nextCursor;
        this.loading = false;
      }).catch((e) => {
        if (contentId === this.contentId) {
          this.loading = false;
        }
        log.error(e, true);
      });
    }
  }
};
const _hoisted_1 = { class: "content-activity" };
const _hoisted_2 = {
  key: 0,
  class: "text-muted m-0"
};
const _hoisted_3 = {
  key: 1,
  class: "hh-list content-activity-list"
};
const _hoisted_4 = {
  key: 2,
  class: "text-center p-2"
};
const _hoisted_5 = {
  class: "visually-hidden",
  role: "status"
};
const _hoisted_6 = {
  key: 3,
  class: "text-center p-2"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_ActivityEntry = resolveComponent("ActivityEntry");
  const _directive_additions = resolveDirective("additions");
  return openBlock(), createElementBlock("div", _hoisted_1, [
    !$data.entries.length && !$data.loading ? (openBlock(), createElementBlock(
      "p",
      _hoisted_2,
      toDisplayString($options.emptyLabel),
      1
      /* TEXT */
    )) : createCommentVNode("v-if", true),
    $data.entries.length ? withDirectives((openBlock(), createElementBlock("div", _hoisted_3, [
      (openBlock(true), createElementBlock(
        Fragment,
        null,
        renderList($data.entries, (entry) => {
          return openBlock(), createBlock(_component_ActivityEntry, {
            key: entry.key,
            activity: entry,
            "show-space": false
          }, null, 8, ["activity"]);
        }),
        128
        /* KEYED_FRAGMENT */
      ))
    ])), [
      [_directive_additions]
    ]) : createCommentVNode("v-if", true),
    $data.loading ? (openBlock(), createElementBlock("div", _hoisted_4, [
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
        _hoisted_5,
        toDisplayString($options.loadingLabel),
        1
        /* TEXT */
      )
    ])) : $data.nextCursor ? (openBlock(), createElementBlock("div", _hoisted_6, [
      createElementVNode(
        "button",
        {
          type: "button",
          class: "btn btn-light btn-sm",
          onClick: _cache[0] || (_cache[0] = (...args) => $options.load && $options.load(...args))
        },
        toDisplayString($options.moreLabel),
        1
        /* TEXT */
      )
    ])) : createCommentVNode("v-if", true)
  ]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["ActivityModule.base", "base"], "uses": ["activity-entry", "space-image", "user-image"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=ContentActivity-CnPvbcLl.js.map
