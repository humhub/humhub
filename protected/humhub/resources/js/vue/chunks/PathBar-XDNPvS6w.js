/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i as i18n } from "./runtime-CIX9x5Lm.js";
import { openBlock, createElementBlock, createElementVNode, createCommentVNode, mergeProps, toHandlers, Fragment, renderList, toDisplayString, renderSlot } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const plainClick = (event) => !(event.button > 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey);
const _sfc_main = {
  name: "PathBar",
  props: {
    path: { type: Array, default: () => [] },
    rootLabel: { type: String, required: true },
    rootUrl: { type: String, required: true },
    canDrop: { type: Function, default: () => false },
    // No `type`: `dropTargetId` must keep `null` (the root) distinct from `undefined` (no
    // target, the default) - `type: [Number, String, null]` trips Vue's prop validator (it
    // treats `null` as "no type restriction" only when it is the *sole* type, not inside an
    // array) and can warn or coerce `null` back to the default.
    dropTargetId: { default: void 0 }
  },
  emits: ["navigate", "drag-over", "drag-leave", "drop-on"],
  computed: {
    parentId() {
      return this.path.length > 1 ? this.path[this.path.length - 2].id : null;
    },
    backLabel() {
      return i18n.t("base", "Back");
    },
    navLabel() {
      return i18n.t("base", "Breadcrumb");
    }
  },
  methods: {
    focusCurrent() {
      const target = this.path.length ? this.$refs.current : this.$refs.root;
      (Array.isArray(target) ? target[0] : target)?.focus();
    },
    follow(id, event) {
      if (!plainClick(event)) {
        return;
      }
      event.preventDefault();
      this.$emit("navigate", id);
    },
    targetClass(id) {
      return { "is-drop-target": this.dropTargetId !== void 0 && this.dropTargetId === id };
    },
    dropHandlers(id) {
      return {
        dragover: (event) => {
          if (this.canDrop(id, event)) {
            event.preventDefault();
            this.$emit("drag-over", id, event);
          }
        },
        dragleave: (event) => {
          if (!event.currentTarget.contains(event.relatedTarget)) {
            this.$emit("drag-leave", id, event);
          }
        },
        drop: (event) => {
          if (!this.canDrop(id, event)) {
            return;
          }
          event.preventDefault();
          event.stopPropagation();
          this.$emit("drop-on", id, event);
        }
      };
    }
  }
};
const _hoisted_1 = { class: "path-bar" };
const _hoisted_2 = ["aria-label", "title"];
const _hoisted_3 = ["aria-label"];
const _hoisted_4 = { class: "breadcrumb" };
const _hoisted_5 = ["href", "aria-label", "title", "aria-current"];
const _hoisted_6 = ["aria-current"];
const _hoisted_7 = ["href", "title", "onClick"];
const _hoisted_8 = ["title"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("div", _hoisted_1, [
    $props.path.length ? (openBlock(), createElementBlock("button", {
      key: 0,
      type: "button",
      class: "btn btn-ghost btn-icon-only path-bar-back",
      "aria-label": $options.backLabel,
      title: $options.backLabel,
      onClick: _cache[0] || (_cache[0] = ($event) => _ctx.$emit("navigate", $options.parentId))
    }, [..._cache[2] || (_cache[2] = [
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
    ])], 8, _hoisted_2)) : createCommentVNode("v-if", true),
    createElementVNode("nav", {
      class: "path-bar-nav",
      "aria-label": $options.navLabel
    }, [
      createElementVNode("ol", _hoisted_4, [
        createElementVNode(
          "li",
          mergeProps({
            class: ["breadcrumb-item", [$options.targetClass(null), { active: !$props.path.length }]]
          }, toHandlers($props.path.length ? $options.dropHandlers(null) : {}, true)),
          [
            createElementVNode("a", {
              ref: "root",
              href: $props.rootUrl,
              class: "path-bar-root",
              "aria-label": $props.rootLabel,
              title: $props.rootLabel,
              "aria-current": $props.path.length ? null : "page",
              onClick: _cache[1] || (_cache[1] = ($event) => $options.follow(null, $event))
            }, [..._cache[3] || (_cache[3] = [
              createElementVNode(
                "i",
                {
                  class: "ti ti-folders",
                  "aria-hidden": "true"
                },
                null,
                -1
                /* CACHED */
              )
            ])], 8, _hoisted_5)
          ],
          16
          /* FULL_PROPS */
        ),
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($props.path, (crumb, index) => {
            return openBlock(), createElementBlock("li", mergeProps({
              key: crumb.id,
              class: ["breadcrumb-item", [$options.targetClass(crumb.id), { active: index === $props.path.length - 1 }]],
              "aria-current": index === $props.path.length - 1 ? "page" : null
            }, toHandlers(index < $props.path.length - 1 ? $options.dropHandlers(crumb.id) : {}, true)), [
              index < $props.path.length - 1 ? (openBlock(), createElementBlock("a", {
                key: 0,
                href: crumb.url,
                title: crumb.title,
                onClick: ($event) => $options.follow(crumb.id, $event)
              }, toDisplayString(crumb.title), 9, _hoisted_7)) : (openBlock(), createElementBlock("span", {
                key: 1,
                ref_for: true,
                ref: "current",
                tabindex: "-1",
                title: crumb.title
              }, toDisplayString(crumb.title), 9, _hoisted_8))
            ], 16, _hoisted_6);
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ])
    ], 8, _hoisted_3),
    renderSlot(_ctx.$slots, "end")
  ]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": [] };
export {
  __hhComponent as default
};
//# sourceMappingURL=PathBar-XDNPvS6w.js.map
