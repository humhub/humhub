/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { q as setStatusHandler } from "./runtime-CIX9x5Lm.js";
import { openBlock, createElementBlock, Fragment, createCommentVNode, createElementVNode, toDisplayString, normalizeClass } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const TRANSITION_MS = 150;
const AUTOCLOSE = {
  info: 6e3,
  success: 5e3,
  warn: 1e4,
  error: 0
};
const MIN_READING_MS = 5e3;
const READING_MS_PER_CHAR = 60;
const CLEARANCE_PROPERTY = "--hh-toast-clearance";
const ICONS = {
  info: "ti ti-info-circle",
  success: "ti ti-circle-check",
  warn: "ti ti-alert-triangle",
  error: "ti ti-alert-circle"
};
const TONES = {
  info: "toast-info",
  success: "toast-success",
  warn: "toast-warning",
  error: "toast-danger"
};
const normalizeDetails = (details) => {
  if (details === void 0 || details === null || details === "") {
    return null;
  }
  if (typeof details === "string") {
    return details;
  }
  if (details instanceof Error) {
    const text = details.toString();
    if (!details.stack) {
      return text;
    }
    return details.stack.indexOf(text) === 0 ? details.stack : text + "\n" + details.stack;
  }
  try {
    return JSON.stringify(details, null, 4);
  } catch (e) {
    return String(details);
  }
};
const _sfc_main = {
  props: {
    closeLabel: { type: String, default: "Close" },
    detailsLabel: { type: String, default: "Show more" },
    // Account → Appearance & Accessibility → "Keep messages open": none closes by itself
    keepOpen: { type: Boolean, default: false }
  },
  data() {
    return {
      entry: null,
      visible: false,
      detailsOpen: false,
      hovered: false,
      focused: false
    };
  },
  computed: {
    iconClass() {
      return ICONS[this.entry.level] || ICONS.info;
    },
    toneClass() {
      return TONES[this.entry.level] || TONES.info;
    },
    isError() {
      return this.entry.level === "error";
    },
    detailsText() {
      return this.entry ? this.entry.details : null;
    },
    hasDetails() {
      return !!this.detailsText;
    }
  },
  watch: {
    // The container comes and goes with the entry; its size changes with the text and the details.
    entry() {
      this.$nextTick(this.trackClearance);
    }
  },
  mounted() {
    setStatusHandler(this.handle);
  },
  unmounted() {
    setStatusHandler(null);
    this.clearTimers();
    this.untrackClearance();
  },
  methods: {
    /** Publishes the room the shown toast takes at the bottom of the window, as long as one is shown. */
    trackClearance() {
      this.untrackClearance();
      const container = this.$refs.container;
      if (!container) {
        return;
      }
      const update = () => {
        const room = Math.ceil(window.innerHeight - container.getBoundingClientRect().top);
        document.documentElement.style.setProperty(CLEARANCE_PROPERTY, Math.max(room, 0) + "px");
      };
      update();
      if (typeof ResizeObserver === "function") {
        this.clearanceObserver = new ResizeObserver(update);
        this.clearanceObserver.observe(container);
      }
    },
    untrackClearance() {
      if (this.clearanceObserver) {
        this.clearanceObserver.disconnect();
        this.clearanceObserver = null;
      }
      document.documentElement.style.removeProperty(CLEARANCE_PROPERTY);
    },
    /** The handler of `humhub.ui.status` (`setHandler()`). */
    handle(message) {
      const entry = {
        level: AUTOCLOSE[message.level] !== void 0 ? message.level : "info",
        message: message.message,
        details: normalizeDetails(message.details),
        closeAfter: message.closeAfter
      };
      if (this.entry) {
        this.startHide(() => this.present(entry));
      } else {
        this.present(entry);
      }
    },
    present(entry) {
      this.clearTimers();
      this.entry = entry;
      this.detailsOpen = false;
      this.visible = false;
      this.hovered = false;
      this.focused = false;
      this.$nextTick(() => {
        if (this.$el && typeof this.$el.getBoundingClientRect === "function") {
          void this.$el.getBoundingClientRect().height;
        }
        this.visible = true;
      });
      this.scheduleClose(TRANSITION_MS);
    },
    scheduleClose(offset = 0) {
      this.clearCloseTimer();
      const closeAfter = this.autoCloseDelay(this.entry);
      if (closeAfter > 0) {
        this.closeTimer = setTimeout(() => this.startHide(), offset + closeAfter);
      }
    },
    /** Pointer or focus on the toast pauses the auto-close; it starts over once both left. */
    interact(kind, on) {
      this[kind] = on;
      if (!this.entry || !this.visible) {
        return;
      }
      if (on) {
        this.clearCloseTimer();
      } else if (!this.hovered && !this.focused) {
        this.scheduleClose();
      }
    },
    onFocusOut(event) {
      if (this.$refs.toast && this.$refs.toast.contains(event.relatedTarget)) {
        return;
      }
      this.interact("focused", false);
    },
    /**
     * `closeAfter || default` - the legacy expression, quirk included: for
     * info/success/warn a 0 or undefined value means "use the default", and
     * only `error` (whose default is 0) stays until dismissed. Never shorter
     * than the time to read the message.
     */
    autoCloseDelay(entry) {
      const delay = entry.closeAfter || AUTOCLOSE[entry.level] || 0;
      if (this.keepOpen || delay <= 0) {
        return 0;
      }
      const length = String(entry.message || "").length;
      return Math.max(delay, MIN_READING_MS, length * READING_MS_PER_CHAR);
    },
    startHide(after) {
      this.clearTimers();
      this.visible = false;
      this.hideTimer = setTimeout(() => {
        this.entry = null;
        this.detailsOpen = false;
        if (after) {
          after();
        }
      }, TRANSITION_MS);
    },
    close() {
      this.startHide();
    },
    toggleDetails() {
      if (this.hasDetails) {
        this.detailsOpen = !this.detailsOpen;
      }
    },
    clearCloseTimer() {
      if (this.closeTimer) {
        clearTimeout(this.closeTimer);
        this.closeTimer = null;
      }
    },
    clearTimers() {
      this.clearCloseTimer();
      if (this.hideTimer) {
        clearTimeout(this.hideTimer);
        this.hideTimer = null;
      }
    }
  }
};
const _hoisted_1 = {
  class: "visually-hidden",
  role: "status",
  "aria-atomic": "true"
};
const _hoisted_2 = {
  class: "visually-hidden",
  role: "alert",
  "aria-atomic": "true"
};
const _hoisted_3 = {
  key: 0,
  ref: "container",
  class: "toast-container position-fixed bottom-0 start-50 translate-middle-x p-3"
};
const _hoisted_4 = { class: "toast-body" };
const _hoisted_5 = ["aria-expanded", "aria-label", "title"];
const _hoisted_6 = ["aria-label"];
const _hoisted_7 = {
  key: 0,
  class: "toast-details"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock(
    Fragment,
    null,
    [
      createCommentVNode(" What a screen reader reads out (WCAG 4.1.3): live regions that are there before the message, so that only\n         their text changes, an error assertively. The card below is what is seen "),
      createElementVNode(
        "div",
        _hoisted_1,
        toDisplayString($data.entry && !$options.isError ? $data.entry.message : ""),
        1
        /* TEXT */
      ),
      createElementVNode(
        "div",
        _hoisted_2,
        toDisplayString($data.entry && $options.isError ? $data.entry.message : ""),
        1
        /* TEXT */
      ),
      $data.entry ? (openBlock(), createElementBlock(
        "div",
        _hoisted_3,
        [
          createElementVNode(
            "div",
            {
              ref: "toast",
              class: normalizeClass(["toast fade show", [$options.toneClass, { showing: !$data.visible }]]),
              onMouseenter: _cache[3] || (_cache[3] = ($event) => $options.interact("hovered", true)),
              onMouseleave: _cache[4] || (_cache[4] = ($event) => $options.interact("hovered", false)),
              onFocusin: _cache[5] || (_cache[5] = ($event) => $options.interact("focused", true)),
              onFocusout: _cache[6] || (_cache[6] = (...args) => $options.onFocusOut && $options.onFocusOut(...args))
            },
            [
              createElementVNode("div", _hoisted_4, [
                createElementVNode(
                  "i",
                  {
                    class: normalizeClass(["toast-icon", $options.iconClass]),
                    "aria-hidden": "true"
                  },
                  null,
                  2
                  /* CLASS */
                ),
                createElementVNode(
                  "span",
                  {
                    class: normalizeClass(["toast-message", { "is-toggle": $options.hasDetails }]),
                    onClick: _cache[0] || (_cache[0] = (...args) => $options.toggleDetails && $options.toggleDetails(...args))
                  },
                  toDisplayString($data.entry.message),
                  3
                  /* TEXT, CLASS */
                ),
                $options.hasDetails ? (openBlock(), createElementBlock("button", {
                  key: 0,
                  type: "button",
                  class: "btn btn-ghost btn-icon-only btn-sm toast-details-toggle",
                  "aria-expanded": $data.detailsOpen ? "true" : "false",
                  "aria-label": $props.detailsLabel,
                  title: $props.detailsLabel,
                  onClick: _cache[1] || (_cache[1] = (...args) => $options.toggleDetails && $options.toggleDetails(...args))
                }, [
                  createElementVNode(
                    "i",
                    {
                      class: normalizeClass(["ti", $data.detailsOpen ? "ti-chevron-down" : "ti-chevron-up"]),
                      "aria-hidden": "true"
                    },
                    null,
                    2
                    /* CLASS */
                  )
                ], 8, _hoisted_5)) : createCommentVNode("v-if", true),
                createElementVNode("button", {
                  type: "button",
                  class: "btn-close toast-close",
                  "aria-label": $props.closeLabel,
                  onClick: _cache[2] || (_cache[2] = (...args) => $options.close && $options.close(...args))
                }, null, 8, _hoisted_6)
              ]),
              $data.detailsOpen ? (openBlock(), createElementBlock("div", _hoisted_7, [
                createElementVNode(
                  "pre",
                  null,
                  toDisplayString($options.detailsText),
                  1
                  /* TEXT */
                )
              ])) : createCommentVNode("v-if", true)
            ],
            34
            /* CLASS, NEED_HYDRATION */
          )
        ],
        512
        /* NEED_PATCH */
      )) : createCommentVNode("v-if", true)
    ],
    64
    /* STABLE_FRAGMENT */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": [], "uses": [] };
export {
  __hhComponent as default
};
//# sourceMappingURL=StatusBar-DihOO2HT.js.map
