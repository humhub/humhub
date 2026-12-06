/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i as i18n } from "./runtime-CIX9x5Lm.js";
import { openBlock, createElementBlock, renderSlot, createVNode, Transition, withCtx, normalizeClass, createElementVNode, createTextVNode, toDisplayString, createCommentVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const carriesFiles = (event) => Array.prototype.includes.call(event.dataTransfer?.types || [], "Files");
const _sfc_main = {
  name: "DropZone",
  props: {
    accept: { type: Boolean, default: true },
    label: { type: String, default: null },
    refusedLabel: { type: String, default: null }
  },
  emits: ["drop"],
  data() {
    return { depth: 0 };
  },
  computed: {
    active() {
      return this.depth > 0;
    },
    text() {
      return this.accept ? this.label || i18n.t("base", "Drop files here to upload them") : this.refusedLabel || i18n.t("base", "Files cannot be uploaded here");
    }
  },
  methods: {
    onEnter(event) {
      if (carriesFiles(event)) {
        this.depth++;
      }
    },
    onLeave(event) {
      if (!carriesFiles(event) || this.depth === 0) {
        return;
      }
      const to = event.relatedTarget;
      this.depth = to instanceof Node && !this.$el.contains(to) ? 0 : this.depth - 1;
    },
    onOver(event) {
      if (!carriesFiles(event)) {
        return;
      }
      event.preventDefault();
      if (event.dataTransfer) {
        event.dataTransfer.dropEffect = this.accept ? "copy" : "none";
      }
    },
    reset() {
      this.depth = 0;
    },
    onDrop(event) {
      if (!carriesFiles(event)) {
        return;
      }
      event.preventDefault();
      if (this.accept && event.dataTransfer.files.length) {
        this.$emit("drop", event.dataTransfer.files, event);
      }
    }
  }
};
const _hoisted_1 = { class: "drop-zone-label" };
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    "div",
    {
      class: "drop-zone",
      onDragenterCapture: _cache[0] || (_cache[0] = (...args) => $options.onEnter && $options.onEnter(...args)),
      onDragleaveCapture: _cache[1] || (_cache[1] = (...args) => $options.onLeave && $options.onLeave(...args)),
      onDragover: _cache[2] || (_cache[2] = (...args) => $options.onOver && $options.onOver(...args)),
      onDropCapture: _cache[3] || (_cache[3] = (...args) => $options.reset && $options.reset(...args)),
      onDrop: _cache[4] || (_cache[4] = (...args) => $options.onDrop && $options.onDrop(...args))
    },
    [
      renderSlot(_ctx.$slots, "default"),
      createVNode(Transition, { name: "drop-zone-fade" }, {
        default: withCtx(() => [
          $options.active ? (openBlock(), createElementBlock(
            "div",
            {
              key: 0,
              class: normalizeClass(["drop-zone-overlay", { "is-refused": !$props.accept }]),
              "aria-hidden": "true"
            },
            [
              createElementVNode("span", _hoisted_1, [
                createElementVNode(
                  "i",
                  {
                    class: normalizeClass(["ti", $props.accept ? "ti-upload" : "ti-ban"])
                  },
                  null,
                  2
                  /* CLASS */
                ),
                createTextVNode(
                  toDisplayString($options.text),
                  1
                  /* TEXT */
                )
              ])
            ],
            2
            /* CLASS */
          )) : createCommentVNode("v-if", true)
        ]),
        _: 1
        /* STABLE */
      })
    ],
    32
    /* NEED_HYDRATION */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": [] };
export {
  __hhComponent as default
};
//# sourceMappingURL=DropZone-CBXY5bFu.js.map
