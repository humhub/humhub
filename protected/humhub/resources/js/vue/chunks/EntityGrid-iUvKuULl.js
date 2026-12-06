/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i as i18n } from "./runtime-CIX9x5Lm.js";
import __hhComponent$1 from "./EntityCardSkeleton-rwlveaWc.js";
import { resolveComponent, openBlock, createElementBlock, normalizeClass, createElementVNode, Fragment, renderList, normalizeStyle, renderSlot, createVNode, toDisplayString, createTextVNode, createCommentVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const _sfc_main = {
  name: "EntityGrid",
  components: { EntityCardSkeleton: __hhComponent$1 },
  props: {
    items: { type: Array, required: true },
    itemKey: { type: String, default: "id" },
    loading: { type: Boolean, default: false },
    // The running request appends a further page (no dimming, see "States").
    loadingMore: { type: Boolean, default: false },
    error: { type: String, default: null },
    hasMore: { type: Boolean, default: false },
    skeletonCount: { type: Number, default: 12 },
    cardClass: { type: String, default: null },
    pageStarts: { type: Array, default: () => [0] }
  },
  emits: ["load-more", "retry"],
  computed: {
    emptyTitle() {
      return i18n.t("base", "No results found!");
    },
    emptyHint() {
      return i18n.t("base", "Try other keywords or remove filters.");
    },
    retryLabel() {
      return i18n.t("base", "Try again");
    },
    moreLabel() {
      return i18n.t("base", "Show more");
    },
    loadingLabel() {
      return i18n.t("base", "Loading...");
    }
  },
  watch: {
    loading(isLoading, wasLoading) {
      if (wasLoading && !isLoading) {
        this.rearm();
      }
    }
  },
  mounted() {
    this.observe();
  },
  updated() {
    this.observe();
  },
  beforeUnmount() {
    if (this.observer) {
      this.observer.disconnect();
    }
  },
  methods: {
    staggerIndex(index) {
      let start = 0;
      for (const offset of this.pageStarts) {
        if (offset <= index && offset > start) {
          start = offset;
        }
      }
      return index - start;
    },
    observe() {
      if (typeof IntersectionObserver === "undefined") {
        return;
      }
      const sentinel = this.$refs.sentinel || null;
      if (sentinel === this.observed) {
        return;
      }
      if (this.observer) {
        this.observer.disconnect();
      }
      this.observed = sentinel;
      if (!sentinel) {
        return;
      }
      this.observer = this.observer || new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting) && this.hasMore && !this.loading && !this.error) {
          this.$emit("load-more");
        }
      }, { rootMargin: "400px" });
      this.observer.observe(sentinel);
    },
    rearm() {
      const sentinel = this.$refs.sentinel || null;
      if (this.observer && sentinel) {
        this.observer.unobserve(sentinel);
        this.observer.observe(sentinel);
      }
    }
  }
};
const _hoisted_1 = ["aria-busy"];
const _hoisted_2 = ["data-id"];
const _hoisted_3 = {
  key: 1,
  class: "entity-grid-message entity-grid-message-error"
};
const _hoisted_4 = {
  role: "alert",
  class: "entity-grid-message-text"
};
const _hoisted_5 = {
  key: 2,
  class: "entity-grid-message entity-grid-message-empty"
};
const _hoisted_6 = {
  role: "status",
  class: "entity-grid-message-text"
};
const _hoisted_7 = {
  key: 0,
  class: "entity-grid-error cards-error"
};
const _hoisted_8 = {
  role: "alert",
  class: "entity-grid-message-text"
};
const _hoisted_9 = {
  key: 1,
  ref: "sentinel",
  class: "entity-grid-more cards-more"
};
const _hoisted_10 = ["aria-label"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_EntityCardSkeleton = resolveComponent("EntityCardSkeleton");
  return openBlock(), createElementBlock(
    "div",
    {
      class: normalizeClass(["entity-grid", { "is-loading": $props.loading && !$props.loadingMore && $props.items.length > 0 }])
    },
    [
      createElementVNode("div", {
        class: "entity-grid-cells",
        "aria-busy": $props.loading ? "true" : "false"
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($props.items, (item, index) => {
            return openBlock(), createElementBlock("div", {
              key: item[$props.itemKey],
              class: normalizeClass(["entity-grid-cell", $props.cardClass]),
              style: normalizeStyle({ "--card-stagger-index": $options.staggerIndex(index) }),
              "data-id": item[$props.itemKey]
            }, [
              renderSlot(_ctx.$slots, "card", {
                item,
                index: $options.staggerIndex(index)
              })
            ], 14, _hoisted_2);
          }),
          128
          /* KEYED_FRAGMENT */
        )),
        !$props.items.length ? (openBlock(), createElementBlock(
          Fragment,
          { key: 0 },
          [
            $props.loading ? (openBlock(true), createElementBlock(
              Fragment,
              { key: 0 },
              renderList($props.skeletonCount, (n) => {
                return openBlock(), createElementBlock(
                  "div",
                  {
                    key: `skeleton-${n}`,
                    class: normalizeClass(["entity-grid-cell entity-grid-cell-skeleton", $props.cardClass]),
                    style: normalizeStyle({ "--card-stagger-index": n - 1 })
                  },
                  [
                    renderSlot(_ctx.$slots, "skeleton", {
                      index: n - 1
                    }, () => [
                      createVNode(_component_EntityCardSkeleton)
                    ])
                  ],
                  6
                  /* CLASS, STYLE */
                );
              }),
              128
              /* KEYED_FRAGMENT */
            )) : $props.error ? (openBlock(), createElementBlock("div", _hoisted_3, [
              createElementVNode(
                "p",
                _hoisted_4,
                toDisplayString($props.error),
                1
                /* TEXT */
              ),
              createElementVNode(
                "button",
                {
                  type: "button",
                  class: "btn btn-light btn-sm",
                  onClick: _cache[0] || (_cache[0] = ($event) => _ctx.$emit("retry"))
                },
                toDisplayString($options.retryLabel),
                1
                /* TEXT */
              )
            ])) : (openBlock(), createElementBlock("div", _hoisted_5, [
              createElementVNode("p", _hoisted_6, [
                renderSlot(_ctx.$slots, "empty", {}, () => [
                  createElementVNode(
                    "strong",
                    null,
                    toDisplayString($options.emptyTitle),
                    1
                    /* TEXT */
                  ),
                  _cache[3] || (_cache[3] = createElementVNode(
                    "br",
                    null,
                    null,
                    -1
                    /* CACHED */
                  )),
                  createTextVNode(
                    toDisplayString($options.emptyHint),
                    1
                    /* TEXT */
                  )
                ])
              ])
            ]))
          ],
          64
          /* STABLE_FRAGMENT */
        )) : createCommentVNode("v-if", true)
      ], 8, _hoisted_1),
      $props.error && $props.items.length ? (openBlock(), createElementBlock("div", _hoisted_7, [
        createElementVNode(
          "p",
          _hoisted_8,
          toDisplayString($props.error),
          1
          /* TEXT */
        ),
        createElementVNode(
          "button",
          {
            type: "button",
            class: "btn btn-light btn-sm",
            onClick: _cache[1] || (_cache[1] = ($event) => _ctx.$emit("retry"))
          },
          toDisplayString($options.retryLabel),
          1
          /* TEXT */
        )
      ])) : $props.hasMore ? (openBlock(), createElementBlock(
        "div",
        _hoisted_9,
        [
          $props.loading ? (openBlock(), createElementBlock("span", {
            key: 0,
            class: "spinner-border spinner-border-sm",
            role: "status",
            "aria-label": $options.loadingLabel
          }, null, 8, _hoisted_10)) : (openBlock(), createElementBlock(
            "button",
            {
              key: 1,
              type: "button",
              class: "btn btn-more",
              onClick: _cache[2] || (_cache[2] = ($event) => _ctx.$emit("load-more"))
            },
            toDisplayString($options.moreLabel),
            1
            /* TEXT */
          ))
        ],
        512
        /* NEED_PATCH */
      )) : createCommentVNode("v-if", true)
    ],
    2
    /* CLASS */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": ["entity-card-skeleton"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=EntityGrid-iUvKuULl.js.map
