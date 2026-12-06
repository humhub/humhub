/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i as i18n, h as announce, b as client, j as apiUrl, s as status, a as log, t as getConfig } from "./runtime-CIX9x5Lm.js";
import { shallowReactive, resolveComponent, resolveDirective, withDirectives, openBlock, createBlock, createElementBlock, createVNode, TransitionGroup, withCtx, Fragment, renderList, toDisplayString, createCommentVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
import __hhComponent$2 from "./ImageAltTextModal-BvmtIgod.js";
const UPLOAD_EVENTS = Object.freeze({
  ITEMS: "upload:items",
  ADD: "upload:add",
  PROGRESS: "upload:progress",
  DONE: "upload:done",
  FAIL: "upload:fail",
  RESET: "upload:reset",
  READY: "upload:ready",
  REMOVE: "upload:remove",
  DESCRIBE: "upload:describe",
  CHECK: "upload:check"
});
const toItem = (item, progress) => ({
  key: item.key,
  file: item.file || {},
  progress: item.progress === void 0 ? progress : item.progress,
  error: item.error || null,
  busy: Boolean(item.busy)
});
const toRow = (item, progress) => shallowReactive(toItem(item, progress));
function connectUploadBridge(host, items = [], options = {}) {
  const rows = shallowReactive(items.map((item) => toRow(item, null)));
  const find = (key) => rows.find((row) => row.key === key);
  const update = (key, changes, applies = () => true) => {
    const row = find(key);
    if (row && applies(row)) {
      Object.assign(row, changes);
    }
  };
  const handlers = {
    [UPLOAD_EVENTS.ITEMS]: (detail) => {
      rows.splice(0, rows.length, ...(Array.isArray(detail) ? detail : []).map((item) => toRow(item, null)));
    },
    [UPLOAD_EVENTS.ADD]: (detail) => {
      const row = find(detail.key);
      if (row) {
        Object.assign(row, toItem(detail, 0));
      } else {
        rows.push(toRow(detail, 0));
      }
    },
    // Whole percents, each once. Only while it uploads: a late progress must not start a finished file again
    [UPLOAD_EVENTS.PROGRESS]: (detail) => {
      const percent = Math.floor(Number(detail.percent) || 0);
      update(detail.key, { progress: percent }, (row) => row.progress !== null && !row.error && row.progress !== percent);
    },
    [UPLOAD_EVENTS.DONE]: (detail) => update(detail.key, {
      ...detail.file ? { file: detail.file } : {},
      progress: null,
      error: null
    }),
    [UPLOAD_EVENTS.FAIL]: (detail) => update(detail.key, {
      progress: null,
      error: detail.message || i18n.t("FileModule.base", "The upload failed.")
    }),
    [UPLOAD_EVENTS.RESET]: () => rows.splice(0),
    // The host reads the answer from its own detail
    [UPLOAD_EVENTS.CHECK]: (detail) => {
      if (options.check && !options.check()) {
        detail.valid = false;
      }
    }
  };
  const listeners = Object.entries(handlers).map(([type, handler]) => {
    const listener = (event) => handler(event.detail || {});
    host.addEventListener(type, listener);
    return [type, listener];
  });
  host.setAttribute("data-upload-ready", "");
  host.dispatchEvent(new CustomEvent(UPLOAD_EVENTS.READY, { bubbles: true }));
  return {
    items: rows,
    remove(item) {
      host.dispatchEvent(new CustomEvent(UPLOAD_EVENTS.REMOVE, {
        bubbles: true,
        detail: { key: item.key, file: item.file }
      }));
    },
    describe(item) {
      host.dispatchEvent(new CustomEvent(UPLOAD_EVENTS.DESCRIBE, {
        bubbles: true,
        detail: { key: item.key, file: item.file }
      }));
    },
    disconnect() {
      listeners.forEach(([type, listener]) => host.removeEventListener(type, listener));
      host.removeAttribute("data-upload-ready");
    }
  };
}
const _sfc_main$1 = {
  name: "UploadRow",
  props: {
    item: { type: Object, required: true },
    action: { type: String, required: true },
    popoverPlacement: { type: String, default: "right" },
    describable: { type: Boolean, default: false },
    altErrorId: { type: String, default: null }
  },
  emits: ["remove", "describe"]
};
function _sfc_render$1(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_FileRow = resolveComponent("FileRow");
  const _directive_additions = resolveDirective("additions");
  return withDirectives((openBlock(), createBlock(_component_FileRow, {
    file: $props.item.file,
    action: $props.action,
    progress: $props.item.progress ?? null,
    error: $props.item.error || null,
    busy: Boolean($props.item.busy),
    "popover-placement": $props.popoverPlacement,
    describable: $props.describable,
    "alt-error-id": $props.altErrorId,
    onRemove: _cache[0] || (_cache[0] = ($event) => _ctx.$emit("remove")),
    onDescribe: _cache[1] || (_cache[1] = ($event) => _ctx.$emit("describe"))
  }, null, 8, ["file", "action", "progress", "error", "busy", "popover-placement", "describable", "alt-error-id"])), [
    [_directive_additions, $props.item.file]
  ]);
}
const __hhComponent$1 = /* @__PURE__ */ _export_sfc(_sfc_main$1, [["render", _sfc_render$1]]);
__hhComponent$1.__hhMeta = { "i18n": [], "uses": ["file-row"] };
const ANNOUNCE_BATCH_MS = 150;
const stateOf = (item) => {
  if (item.error) {
    return "failed";
  }
  return item.progress === null || item.progress === void 0 ? "done" : "uploading";
};
const isDescribable = (item) => stateOf(item) === "done" && Boolean(item.file && item.file.id) && String(item.file.mimeType || "").startsWith("image/");
let listCount = 0;
const setRowHeight = (el) => {
  if (el.offsetHeight) {
    el.style.setProperty("--hh-file-row-height", `${el.offsetHeight}px`);
  }
};
const _sfc_main = {
  name: "UploadList",
  components: { UploadRow: __hhComponent$1, ImageAltTextModal: __hhComponent$2 },
  props: {
    items: { type: Array, default: () => [] },
    action: { type: String, default: "remove", validator: (value) => ["remove", "download"].includes(value) },
    popoverPlacement: { type: String, default: "right" },
    // off, optional or required; the core JS config's `file.upload.altText` without it
    altText: { type: String, default: null }
  },
  emits: ["remove", "described"],
  data() {
    return {
      // The bridge's rows, in place of `items` (island on a `data-upload-bridge` tag)
      bridgeItems: null,
      // Rows still collapsing
      leaving: 0,
      // The row whose image is being described
      describing: null,
      // The keys of the images the last check found without a description
      altMissingKeys: [],
      listNumber: ++listCount
    };
  },
  computed: {
    rows() {
      return this.bridgeItems || this.items;
    },
    altTextMode() {
      return this.altText || (getConfig("file").upload || {}).altText || "off";
    },
    describable() {
      return this.action === "remove" && this.altTextMode !== "off";
    },
    // Of the images the last check found, those still without a description
    altMissing() {
      return this.rows.filter((item) => this.altMissingKeys.includes(item.key) && isDescribable(item) && !item.file.altText);
    },
    altErrorId() {
      return `upload-list-${this.listNumber}-alt-error`;
    },
    altErrorMessage() {
      return i18n.t("FileModule.base", "Please add an image description: {fileNames}", {
        fileNames: this.altMissing.map((item) => item.file.fileName).join(", ")
      });
    },
    // The keys and states of the rows, not their progress: what the watcher below follows
    rowStates() {
      return this.rows.map((item) => `${item.key}:${stateOf(item)}`).join("\n");
    }
  },
  watch: {
    // Before the rows are rendered: the row that goes still holds the focus
    rowStates() {
      this.handOverFocus(this.rows);
      this.announceChanges(this.rows);
      this.keys = this.rows.map((item) => item.key);
    }
  },
  created() {
    this.keys = this.items.map((item) => item.key);
    this.states = new Map(this.items.map((item) => [item.key, stateOf(item)]));
    this.announcements = [];
    this.announceTimer = null;
    this.bridge = null;
  },
  mounted() {
    const host = this.$el.parentElement;
    if (!this.$parent && host && host.hasAttribute("data-upload-bridge")) {
      this.bridge = connectUploadBridge(host, this.items, { check: () => this.checkAltTexts() });
      this.bridgeItems = this.bridge.items;
    }
  },
  beforeUnmount() {
    if (this.bridge) {
      this.bridge.disconnect();
    }
    this.flushAnnouncements();
  },
  methods: {
    // The element of a rendered row
    rowElement(key) {
      const row = (this.$refs.row || []).find((component) => component.item.key === key);
      return row ? row.$el : null;
    },
    remove(item) {
      if (this.bridge) {
        this.bridge.remove(item);
      }
      this.$emit("remove", item);
    },
    /**
     * Whether the form may be sent: with the descriptions required, every uploaded image needs one. Else the
     * list says which images lack one, and focuses the "ALT" of the first.
     *
     * @returns {boolean}
     */
    checkAltTexts() {
      if (!this.describable || this.altTextMode !== "required") {
        return true;
      }
      const missing = this.rows.filter((item) => isDescribable(item) && !item.file.altText);
      this.altMissingKeys = missing.map((item) => item.key);
      if (!missing.length) {
        return true;
      }
      this.$nextTick(() => {
        const button = this.rowElement(missing[0].key)?.querySelector(".file-row-alt");
        if (button) {
          button.focus();
        }
      });
      return false;
    },
    saveAltText(altText) {
      const item = this.describing;
      this.describing = null;
      client.patch(apiUrl(`file/${item.file.id}`), { data: { altText } }).then((response) => {
        const saved = response && response.altText !== void 0 ? response.altText : altText || null;
        if (this.bridge) {
          item.file = { ...item.file, altText: saved };
          this.bridge.describe(item);
        }
        this.$emit("described", item, saved);
      }).catch((response) => {
        const message = response && response.status === 422 && response.errors && response.errors.altText ? response.errors.altText[0] : null;
        if (message) {
          status("error", message);
        } else {
          log.error(response, true);
        }
      });
    },
    handOverFocus(rows) {
      const active = document.activeElement;
      const remaining = new Set(rows.map((item) => item.key));
      const index = this.keys.findIndex((key) => !remaining.has(key) && this.rowElement(key)?.contains(active));
      if (index === -1) {
        return;
      }
      const removed = this.rowElement(this.keys[index]);
      const neighbour = this.keys.slice(index + 1).find((key) => remaining.has(key)) ?? this.keys.slice(0, index).reverse().find((key) => remaining.has(key));
      if (neighbour === void 0) {
        return;
      }
      this.$nextTick(() => {
        const current = document.activeElement;
        if (current && current !== document.body && current.isConnected && !removed.contains(current)) {
          return;
        }
        const row = this.rowElement(neighbour);
        const target = row && (row.querySelector(".file-row-action") || row);
        if (!target) {
          return;
        }
        if (target === row) {
          row.setAttribute("tabindex", "-1");
        }
        target.focus({ preventScroll: true });
      });
    },
    announceChanges(rows) {
      const states = /* @__PURE__ */ new Map();
      rows.forEach((item) => {
        const state = stateOf(item);
        const previous = this.states.get(item.key);
        const fileName = item.file && item.file.fileName;
        if (state === "done" && previous === "uploading") {
          this.queueAnnouncement(i18n.t("FileModule.base", "Uploaded {fileName}", { fileName }));
        } else if (state === "failed" && previous !== "failed") {
          this.queueAnnouncement(i18n.t("FileModule.base", "Could not upload {fileName}: {error}", {
            fileName,
            error: item.error
          }));
        }
        states.set(item.key, state);
      });
      this.states = states;
    },
    queueAnnouncement(message) {
      this.announcements.push(message);
      if (!this.announceTimer) {
        this.announceTimer = setTimeout(() => this.flushAnnouncements(), ANNOUNCE_BATCH_MS);
      }
    },
    flushAnnouncements() {
      clearTimeout(this.announceTimer);
      this.announceTimer = null;
      if (this.announcements.length) {
        announce(this.announcements.join(" "));
        this.announcements = [];
      }
    },
    // Measured without the start state and without a transition, which would otherwise start right here
    onEnter(el) {
      el.style.transition = "none";
      el.classList.remove("file-row-enter-from");
      setRowHeight(el);
      el.classList.add("file-row-enter-from");
      void el.offsetHeight;
      el.style.transition = "";
    },
    onBeforeLeave(el) {
      setRowHeight(el);
      this.leaving++;
    },
    onLeft() {
      this.leaving--;
    }
  }
};
const _hoisted_1 = ["hidden"];
const _hoisted_2 = ["id"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_UploadRow = resolveComponent("UploadRow");
  const _component_ImageAltTextModal = resolveComponent("ImageAltTextModal");
  return openBlock(), createElementBlock("div", {
    class: "list-group file-list",
    hidden: !$options.rows.length && !$data.leaving
  }, [
    createVNode(TransitionGroup, {
      name: "file-row",
      tag: "div",
      class: "file-list-rows",
      role: "list",
      onEnter: $options.onEnter,
      onBeforeLeave: $options.onBeforeLeave,
      onAfterLeave: $options.onLeft,
      onLeaveCancelled: $options.onLeft
    }, {
      default: withCtx(() => [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.rows, (item) => {
            return openBlock(), createBlock(_component_UploadRow, {
              ref_for: true,
              ref: "row",
              key: item.key,
              item,
              action: $props.action,
              "popover-placement": $props.popoverPlacement,
              describable: $options.describable,
              "alt-error-id": $options.altMissing.includes(item) ? $options.altErrorId : null,
              onRemove: ($event) => $options.remove(item),
              onDescribe: ($event) => $data.describing = item
            }, null, 8, ["item", "action", "popover-placement", "describable", "alt-error-id", "onRemove", "onDescribe"]);
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ]),
      _: 1
      /* STABLE */
    }, 8, ["onEnter", "onBeforeLeave", "onAfterLeave", "onLeaveCancelled"]),
    $options.altMissing.length ? (openBlock(), createElementBlock("div", {
      key: 0,
      id: $options.altErrorId,
      class: "invalid-feedback d-block file-list-alt-error"
    }, toDisplayString($options.altErrorMessage), 9, _hoisted_2)) : createCommentVNode("v-if", true),
    $data.describing ? (openBlock(), createBlock(_component_ImageAltTextModal, {
      key: $data.describing.key,
      src: $data.describing.file.previewUrl || null,
      value: $data.describing.file.altText || "",
      required: $options.altTextMode === "required",
      editing: "",
      onSave: $options.saveAltText,
      onCancel: _cache[0] || (_cache[0] = ($event) => $data.describing = null)
    }, null, 8, ["src", "value", "required", "onSave"])) : createCommentVNode("v-if", true)
  ], 8, _hoisted_1);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["ContentModule.richtexteditor", "FileModule.base", "base"], "uses": ["file-row", "hum-hub-form", "image-alt-text-modal", "text-field", "ui-modal", "upload-row"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=UploadList-Dm3ZkmST.js.map
