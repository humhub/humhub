/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i as i18n } from "./runtime-CIX9x5Lm.js";
import __hhComponent$1 from "./ProgressFrame-ibzmbfRZ.js";
import { resolveComponent, openBlock, createElementBlock, normalizeClass, createElementVNode, createVNode, Transition, withCtx, Fragment, renderList, createBlock, TransitionGroup, renderSlot, createCommentVNode, createTextVNode, toDisplayString } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const _sfc_main = {
  name: "TileGrid",
  components: { ProgressFrame: __hhComponent$1 },
  props: {
    items: { type: Array, required: true },
    itemKey: { type: String, default: "id" },
    selectable: { type: Boolean, default: false },
    selection: { type: Array, default: () => [] },
    draggable: { type: Boolean, default: false },
    canDrop: { type: Function, default: () => false },
    dropTargetKey: { type: [String, Number], default: null },
    loading: { type: Boolean, default: false },
    skeletonCount: { type: Number, default: 12 },
    hasMore: { type: Boolean, default: false },
    loadingMore: { type: Boolean, default: false },
    level: { type: [String, Number], default: 0 },
    direction: { type: String, default: "forward" },
    labelFor: { type: Function, default: (item) => item.title ?? "" }
  },
  emits: ["toggle-select", "context-menu", "drag-start", "drag-end", "drag-over", "drag-leave", "drop-on", "load-more"],
  computed: {
    showSkeleton() {
      return this.loading && !this.items.length;
    },
    swapName() {
      return this.direction === "back" ? "tile-grid-swap-back" : "tile-grid-swap-forward";
    },
    emptyLabel() {
      return i18n.t("base", "No results found!");
    },
    moreLabel() {
      return i18n.t("base", "Show more");
    },
    loadingLabel() {
      return i18n.t("base", "Loading...");
    },
    uploadingLabel() {
      return i18n.t("base", "Uploading...");
    }
  },
  watch: {
    loadingMore(isLoading, wasLoading) {
      if (wasLoading && !isLoading) {
        this.rearm();
      }
    }
  },
  created() {
    this.dragKey = void 0;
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
    isSelected(item) {
      return this.selection.includes(item[this.itemKey]);
    },
    isDraggable(item) {
      return this.draggable && !item.uploading;
    },
    selectLabel(item) {
      return i18n.t("base", "Select {name}", { name: this.labelFor(item) });
    },
    tileClass(item) {
      return {
        "is-selected": this.isSelected(item),
        "is-drop-target": this.dropTargetKey !== null && this.dropTargetKey === item[this.itemKey],
        "is-uploading": !!item.uploading
      };
    },
    onContextMenu(item, event) {
      if (event.ctrlKey) {
        return;
      }
      event.preventDefault();
      this.$emit("context-menu", item, event);
    },
    onCheck(item, event) {
      this.$emit("toggle-select", item, { range: event.shiftKey });
      this.$nextTick(() => {
        event.target.checked = this.isSelected(item);
      });
    },
    onDragStart(item, event) {
      if (!this.isDraggable(item)) {
        return;
      }
      this.dragKey = item[this.itemKey];
      if (event.target !== event.currentTarget && event.dataTransfer?.setDragImage) {
        const rect = event.currentTarget.getBoundingClientRect();
        event.dataTransfer.setDragImage(event.currentTarget, event.clientX - rect.left, event.clientY - rect.top);
      }
      this.$emit("drag-start", item, event);
    },
    onDragEnd(item, event) {
      if (this.dragKey === void 0 || this.dragKey !== item[this.itemKey]) {
        return;
      }
      this.dragKey = void 0;
      this.$emit("drag-end", item, event);
    },
    onDragOver(item, event) {
      if (this.canDrop(item, event)) {
        event.preventDefault();
        this.$emit("drag-over", item, event);
      }
    },
    onDragLeave(item, event) {
      if (!event.currentTarget.contains(event.relatedTarget)) {
        this.$emit("drag-leave", item, event);
      }
    },
    onDrop(item, event) {
      if (!this.canDrop(item, event)) {
        return;
      }
      event.preventDefault();
      event.stopPropagation();
      this.$emit("drop-on", item, event);
    },
    // Same auto-paging as EntityGrid: observe the "Show more" button, re-arm after a page.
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
        if (entries.some((entry) => entry.isIntersecting) && this.hasMore && !this.loadingMore) {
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
const _hoisted_2 = { class: "tile-grid-stage" };
const _hoisted_3 = {
  key: 0,
  class: "tile-grid-tiles",
  "aria-hidden": "true"
};
const _hoisted_4 = ["data-key", "draggable", "onContextmenu", "onDragstart", "onDragend", "onDragover", "onDragleave", "onDrop"];
const _hoisted_5 = {
  class: "tile-thumb",
  "aria-hidden": "true"
};
const _hoisted_6 = { class: "tile-name" };
const _hoisted_7 = { class: "tile-meta" };
const _hoisted_8 = ["checked", "aria-label", "onClick"];
const _hoisted_9 = {
  key: 2,
  class: "tile-actions"
};
const _hoisted_10 = {
  key: 2,
  class: "tile-grid-empty"
};
const _hoisted_11 = {
  key: 0,
  class: "tile-grid-more"
};
const _hoisted_12 = ["disabled"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_ProgressFrame = resolveComponent("ProgressFrame");
  return openBlock(), createElementBlock("div", {
    class: normalizeClass(["tile-grid", { "is-selecting": $props.selection.length > 0 }]),
    "aria-busy": $props.loading ? "true" : null
  }, [
    createElementVNode("div", _hoisted_2, [
      createVNode(Transition, { name: $options.swapName }, {
        default: withCtx(() => [
          (openBlock(), createElementBlock("div", {
            key: $props.level,
            class: "tile-grid-pane"
          }, [
            $options.showSkeleton ? (openBlock(), createElementBlock("ul", _hoisted_3, [
              (openBlock(true), createElementBlock(
                Fragment,
                null,
                renderList($props.skeletonCount, (n) => {
                  return openBlock(), createElementBlock("li", {
                    key: "skeleton-" + n,
                    class: "tile tile-skeleton placeholder-glow"
                  }, [..._cache[1] || (_cache[1] = [
                    createElementVNode(
                      "span",
                      { class: "placeholder tile-skeleton-thumb" },
                      null,
                      -1
                      /* CACHED */
                    ),
                    createElementVNode(
                      "span",
                      { class: "placeholder tile-skeleton-name" },
                      null,
                      -1
                      /* CACHED */
                    )
                  ])]);
                }),
                128
                /* KEYED_FRAGMENT */
              ))
            ])) : $props.items.length ? (openBlock(), createBlock(TransitionGroup, {
              key: 1,
              tag: "ul",
              name: "tile-grid-fade",
              class: "tile-grid-tiles"
            }, {
              default: withCtx(() => [
                (openBlock(true), createElementBlock(
                  Fragment,
                  null,
                  renderList($props.items, (item) => {
                    return openBlock(), createElementBlock("li", {
                      key: item[$props.itemKey],
                      class: normalizeClass(["tile", $options.tileClass(item)]),
                      "data-key": item[$props.itemKey],
                      draggable: $options.isDraggable(item) ? "true" : null,
                      onContextmenu: ($event) => $options.onContextMenu(item, $event),
                      onDragstart: ($event) => $options.onDragStart(item, $event),
                      onDragend: ($event) => $options.onDragEnd(item, $event),
                      onDragover: ($event) => $options.onDragOver(item, $event),
                      onDragleave: ($event) => $options.onDragLeave(item, $event),
                      onDrop: ($event) => $options.onDrop(item, $event)
                    }, [
                      createElementVNode("div", _hoisted_5, [
                        renderSlot(_ctx.$slots, "thumb", { item })
                      ]),
                      createElementVNode("div", _hoisted_6, [
                        renderSlot(_ctx.$slots, "name", { item })
                      ]),
                      createElementVNode("span", _hoisted_7, [
                        renderSlot(_ctx.$slots, "meta", { item })
                      ]),
                      item.uploading ? (openBlock(), createBlock(_component_ProgressFrame, {
                        key: 0,
                        class: "tile-progress",
                        value: item.progress || 0,
                        label: $options.uploadingLabel
                      }, null, 8, ["value", "label"])) : createCommentVNode("v-if", true),
                      $props.selectable && !item.uploading ? (openBlock(), createElementBlock("input", {
                        key: 1,
                        type: "checkbox",
                        class: "form-check-input tile-check",
                        checked: $options.isSelected(item),
                        "aria-label": $options.selectLabel(item),
                        onClick: ($event) => $options.onCheck(item, $event)
                      }, null, 8, _hoisted_8)) : createCommentVNode("v-if", true),
                      _ctx.$slots.actions && !item.uploading ? (openBlock(), createElementBlock("div", _hoisted_9, [
                        renderSlot(_ctx.$slots, "actions", { item })
                      ])) : createCommentVNode("v-if", true)
                    ], 42, _hoisted_4);
                  }),
                  128
                  /* KEYED_FRAGMENT */
                ))
              ]),
              _: 3
              /* FORWARDED */
            })) : (openBlock(), createElementBlock("div", _hoisted_10, [
              renderSlot(_ctx.$slots, "empty", {}, () => [
                createTextVNode(
                  toDisplayString($options.emptyLabel),
                  1
                  /* TEXT */
                )
              ])
            ]))
          ]))
        ]),
        _: 3
        /* FORWARDED */
      }, 8, ["name"])
    ]),
    $props.hasMore ? (openBlock(), createElementBlock("div", _hoisted_11, [
      createElementVNode("button", {
        ref: "sentinel",
        type: "button",
        class: "btn btn-more",
        disabled: $props.loadingMore,
        onClick: _cache[0] || (_cache[0] = ($event) => _ctx.$emit("load-more"))
      }, toDisplayString($props.loadingMore ? $options.loadingLabel : $options.moreLabel), 9, _hoisted_12)
    ])) : createCommentVNode("v-if", true)
  ], 10, _hoisted_1);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": ["progress-frame"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=TileGrid-mnRNpQJR.js.map
