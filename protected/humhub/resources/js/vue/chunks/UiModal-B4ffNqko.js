/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { openBlock, createBlock, Teleport, createElementBlock, withModifiers, normalizeClass, createElementVNode, renderSlot, toDisplayString, createCommentVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
let uidSeq = 0;
const _sfc_main = {
  name: "UiModal",
  props: {
    show: { type: Boolean, default: false },
    title: { type: String, default: null },
    size: {
      type: String,
      default: "normal",
      validator: (value) => ["small", "normal", "large"].includes(value)
    },
    dialogClass: { type: [String, Array, Object], default: null },
    backdropClose: { type: Boolean, default: true },
    keyboard: { type: Boolean, default: true }
  },
  emits: ["update:show", "opened", "closed"],
  data() {
    return {
      visible: false,
      titleId: `ui-modal-title-${++uidSeq}`,
      previouslyFocused: null,
      // Set by `onBackdropMousedown` on every mousedown targeting the `.modal` root,
      // cleared on any mousedown that doesn't - see the "Backdrop" docblock section
      // above and Bootstrap's own `_addEventListeners()` for the mechanism this mirrors.
      mousedownOnBackdrop: false
    };
  },
  computed: {
    sizeClass() {
      return {
        "modal-sm": this.size === "small",
        "modal-lg": this.size === "large"
      };
    }
  },
  watch: {
    show(isOpen) {
      if (isOpen) {
        this.handleOpen();
      } else {
        this.handleClose();
      }
    }
  },
  mounted() {
    if (this.show) {
      this.handleOpen();
    }
  },
  beforeUnmount() {
    document.removeEventListener("keydown", this.onKeydown);
    if (this.show) {
      document.body.classList.remove("modal-open");
      this.restoreFocus();
    }
  },
  methods: {
    handleOpen() {
      this.previouslyFocused = document.activeElement;
      document.body.classList.add("modal-open");
      document.addEventListener("keydown", this.onKeydown);
      this.$nextTick(() => {
        this.visible = true;
        this.$nextTick(() => {
          const dialog = this.$refs.dialog;
          if (dialog) {
            const initial = dialog.querySelector("[autofocus]:not(:disabled)");
            (initial || dialog).focus();
          }
          this.$emit("opened");
        });
      });
    },
    handleClose() {
      this.visible = false;
      document.body.classList.remove("modal-open");
      document.removeEventListener("keydown", this.onKeydown);
      this.restoreFocus();
      this.$emit("closed");
    },
    // Back to the element that had the focus before opening, through `ui.focus` where the legacy
    // runtime is there: it hands a trigger that is gone or hidden on to a sensible element
    restoreFocus() {
      const trigger = this.previouslyFocused;
      this.previouslyFocused = null;
      const ui = window.humhub && window.humhub.modules && window.humhub.modules.ui;
      const focus = ui && ui.focus;
      if (focus && typeof focus.restore === "function") {
        focus.restore(trigger, this.$refs.dialog);
      } else if (trigger && trigger.isConnected && typeof trigger.focus === "function") {
        trigger.focus();
      }
    },
    onKeydown(event) {
      if (event.key === "Escape" && this.keyboard) {
        this.requestClose();
      }
    },
    onBackdropMousedown(event) {
      this.mousedownOnBackdrop = event.target === event.currentTarget;
    },
    onBackdropClick() {
      const mousedownWasOnBackdrop = this.mousedownOnBackdrop;
      this.mousedownOnBackdrop = false;
      if (this.backdropClose && mousedownWasOnBackdrop) {
        this.requestClose();
      }
    },
    requestClose() {
      this.$emit("update:show", false);
    }
  }
};
const _hoisted_1 = ["aria-labelledby"];
const _hoisted_2 = { class: "modal-content" };
const _hoisted_3 = { class: "modal-header" };
const _hoisted_4 = ["id"];
const _hoisted_5 = { class: "modal-body" };
const _hoisted_6 = {
  key: 0,
  class: "modal-footer"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createBlock(Teleport, { to: "body" }, [
    $props.show ? (openBlock(), createElementBlock("div", {
      key: 0,
      ref: "dialog",
      class: normalizeClass(["modal fade", { show: $data.visible }]),
      style: { "display": "block" },
      tabindex: "-1",
      role: "dialog",
      "aria-modal": "true",
      "aria-labelledby": $data.titleId,
      onMousedown: _cache[1] || (_cache[1] = (...args) => $options.onBackdropMousedown && $options.onBackdropMousedown(...args)),
      onClick: _cache[2] || (_cache[2] = withModifiers((...args) => $options.onBackdropClick && $options.onBackdropClick(...args), ["self"]))
    }, [
      createElementVNode(
        "div",
        {
          class: normalizeClass(["modal-dialog", [$options.sizeClass, $props.dialogClass]])
        },
        [
          createElementVNode("div", _hoisted_2, [
            createElementVNode("div", _hoisted_3, [
              renderSlot(_ctx.$slots, "header", { titleId: $data.titleId }, () => [
                createElementVNode("h5", {
                  class: "modal-title",
                  id: $data.titleId
                }, toDisplayString($props.title), 9, _hoisted_4),
                createElementVNode("button", {
                  type: "button",
                  class: "btn-close",
                  "aria-label": "Close",
                  onClick: _cache[0] || (_cache[0] = (...args) => $options.requestClose && $options.requestClose(...args))
                })
              ])
            ]),
            createElementVNode("div", _hoisted_5, [
              renderSlot(_ctx.$slots, "default")
            ]),
            _ctx.$slots.footer ? (openBlock(), createElementBlock("div", _hoisted_6, [
              renderSlot(_ctx.$slots, "footer")
            ])) : createCommentVNode("v-if", true)
          ])
        ],
        2
        /* CLASS */
      )
    ], 42, _hoisted_1)) : createCommentVNode("v-if", true),
    $props.show ? (openBlock(), createElementBlock(
      "div",
      {
        key: 1,
        class: normalizeClass(["modal-backdrop fade", { show: $data.visible }])
      },
      null,
      2
      /* CLASS */
    )) : createCommentVNode("v-if", true)
  ]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": [], "uses": [] };
export {
  __hhComponent as default
};
//# sourceMappingURL=UiModal-B4ffNqko.js.map
