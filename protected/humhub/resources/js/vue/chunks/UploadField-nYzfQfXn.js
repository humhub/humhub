/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i as i18n, a as log, e as events } from "./runtime-CIX9x5Lm.js";
import { f as fieldMixin } from "./fieldMixin-CmkOwleu.js";
import { a as uploadFile, _ as __hhComponent$2, b as uploadHandlerFor } from "./FileHandlerItems-CAUlIMwD.js";
import { t as tooLargeMessage, m as maxFileSize } from "./fileSize-Clm3OACe.js";
import { resolveComponent, resolveDirective, withDirectives, openBlock, createElementBlock, withModifiers, createBlock, Teleport, createElementVNode, withKeys, Fragment, toDisplayString, createVNode, createCommentVNode, renderList } from "vue";
import __hhComponent$1 from "./UploadList-Dm3ZkmST.js";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const serverMessage = (response) => {
  const errors = response && response.errors && typeof response.errors === "object" ? response.errors : {};
  const messages = Object.values(errors).flat().filter((message) => typeof message === "string" && message);
  if (messages.length) {
    return messages.join(" ");
  }
  return response && typeof response.message === "string" ? response.message : "";
};
function createUploadQueue({ concurrency = 3, upload = uploadFile } = {}) {
  const waiting = [];
  const running = /* @__PURE__ */ new Map();
  let nextKey = 1;
  const failMessage = (response) => {
    const status = response && response.status || 0;
    if (status === 429) {
      return i18n.t("FileModule.base", "Too many uploads. Please try again in a moment.");
    }
    if (status !== 422) {
      log.error(response);
    }
    const message = serverMessage(response);
    if (message) {
      return message;
    }
    if (status === 413) {
      return tooLargeMessage(0);
    }
    if (status === 0) {
      return i18n.t("FileModule.base", "The connection was interrupted.");
    }
    if (status >= 500) {
      return i18n.t("FileModule.base", "The server could not process the file.");
    }
    return i18n.t("FileModule.base", "The upload failed.");
  };
  const settle = (item, handler, ...args) => {
    running.delete(item.key);
    if (!item.aborted && item.handlers[handler]) {
      item.handlers[handler](...args);
    }
    next();
  };
  const start = (item) => {
    running.set(item.key, item);
    const promise = upload(item.file, (percent) => {
      if (!item.aborted && item.handlers.onProgress && percent !== item.percent) {
        item.percent = percent;
        item.handlers.onProgress(percent);
      }
    });
    item.promise = promise;
    promise.then((response) => {
      const file = response && response.results && response.results[0];
      if (file) {
        settle(item, "onDone", file);
        return;
      }
      const messages = (response && response.errors || []).flatMap((error) => error.messages || []);
      settle(item, "onFail", messages.length ? messages.join(" ") : i18n.t("FileModule.base", "The upload failed."));
    }, (response) => {
      if (item.aborted) {
        settle(item, "onFail");
        return;
      }
      settle(item, "onFail", failMessage(response));
    });
  };
  function next() {
    while (running.size < concurrency && waiting.length) {
      start(waiting.shift());
    }
  }
  return {
    /** Queues a file; returns the key for `abort()`. */
    add(file, handlers = {}) {
      const item = { key: nextKey++, file, handlers, aborted: false, promise: null, percent: null };
      waiting.push(item);
      next();
      return item.key;
    },
    /** Cancels a waiting or running upload; an abort fires no handler. */
    abort(key) {
      const index = waiting.findIndex((item2) => item2.key === key);
      if (index !== -1) {
        waiting.splice(index, 1);
        return;
      }
      const item = running.get(key);
      if (item) {
        item.aborted = true;
        if (item.promise && item.promise.abort) {
          item.promise.abort();
        }
      }
    }
  };
}
const UPLOAD_BY_TYPE_ACTION = "file.uploadByType";
const isUploading = (entry) => entry.progress !== null && !entry.error;
const isUploaded = (entry) => entry.progress === null && !entry.error;
const fileEntry = (file) => ({ key: file.guid, file, progress: null, error: null });
let handlerField = null;
let fieldCount = 0;
document.addEventListener("click", (event) => {
  if (event.target instanceof Element && event.target.closest('a[data-action-process="file-handler"]')) {
    handlerField = null;
  }
}, true);
const _sfc_main = {
  components: { FileHandlerItems: __hhComponent$2, UploadList: __hhComponent$1 },
  mixins: [fieldMixin],
  props: {
    modelValue: { type: Array, default: () => [] },
    max: { type: Number, default: 0 },
    accept: { type: String, default: null },
    multiple: { type: Boolean, default: true },
    title: { type: String, default: null },
    handlers: { type: Array, default: () => [] },
    triggerTarget: { type: [Object, String], default: null },
    removeFile: { type: Function, default: null }
  },
  emits: ["update:modelValue", "busy"],
  data() {
    return {
      // The rows: [{key, file, progress, error}], see "File rows" above
      entries: (this.modelValue || []).map(fileEntry),
      // A client-side refusal of the files added (the maximum)
      requestMessages: [],
      // `accept` of the file input for ONE picker opening (an upload-by-type handler),
      // reset as soon as the picker was opened.
      pickerAccept: null,
      fieldNumber: ++fieldCount
    };
  },
  computed: {
    uploading() {
      return this.entries.some(isUploading);
    },
    // Not while the form is busy with this field's own uploads, see "File rows" above
    isDisabled() {
      return this.disabled || this.formBusy && !this.uploading;
    },
    triggerTitle() {
      return this.title || i18n.t("FileModule.base", "Upload files");
    },
    toggleLabel() {
      return i18n.t("base", "More actions");
    },
    allMessages() {
      return [
        ...this.requestMessages,
        // Errors the surrounding form assigned to this attribute (a 422 of the form's
        // own request, e.g. a guid the server rejected).
        ...this.errorMessages
      ];
    },
    // The messages describe the upload button, also the field's own (the maximum)
    errorId() {
      return this.allMessages.length ? `${this.fieldId}-error-${this.fieldNumber}` : null;
    }
  },
  watch: {
    uploading(uploading) {
      this.$emit("busy", uploading);
    },
    // From the parent: the files it dropped leave the rows, the files it added join them
    modelValue(files) {
      const list = files || [];
      const guids = new Set(list.map((file) => file.guid));
      const known = new Set(this.entries.map((entry) => entry.file.guid));
      const kept = this.entries.filter((entry) => !isUploaded(entry) || guids.has(entry.file.guid));
      const added = list.filter((file) => !known.has(file.guid)).map(fileEntry);
      if (kept.length !== this.entries.length || added.length) {
        this.entries = [...kept, ...added];
      }
    }
  },
  created() {
    this.queue = createUploadQueue();
    this.queueKeys = /* @__PURE__ */ new Map();
    this.lastKey = 0;
  },
  mounted() {
    this.$el.addEventListener("humhub:file:attach", this.onAttachEvent);
    events.on("humhub:file:created", this.onFileCreated);
  },
  beforeUnmount() {
    this.$el.removeEventListener("humhub:file:attach", this.onAttachEvent);
    events.off("humhub:file:created", this.onFileCreated);
    if (handlerField === this) {
      handlerField = null;
    }
    this.cancelUploads();
  },
  methods: {
    /**
     * Whether the form may be sent: with the image descriptions required, every uploaded image has one (see
     * `UploadList.checkAltTexts()`, which otherwise says which and focuses its "ALT").
     *
     * @returns {boolean}
     */
    checkAltTexts() {
      return this.$refs.list ? this.$refs.list.checkAltTexts() : true;
    },
    // The row keeps the description its image was given
    onDescribed(item, altText) {
      item.file = { ...item.file, altText };
    },
    openPicker(accept = null) {
      if (this.isDisabled) {
        return;
      }
      this.pickerAccept = accept;
      this.$nextTick(() => {
        if (this.$refs.input) {
          this.$refs.input.click();
        }
      });
    },
    onInputChange(event) {
      const files = Array.from(event.target.files || []);
      event.target.value = "";
      this.pickerAccept = null;
      this.addFiles(files);
    },
    /**
     * Handles a click inside the handler dropdown. Only core's own "upload with this
     * accept type" entries are taken over (see the class docblock); everything else falls
     * through to `humhub.action.js`'s document-level `data-action-click` delegate.
     */
    onHandlerClick(event) {
      const entry = event.target.closest("[data-action-click]");
      if (!entry) {
        return;
      }
      if (entry.getAttribute("data-action-click") !== UPLOAD_BY_TYPE_ACTION) {
        handlerField = this;
        return;
      }
      event.preventDefault();
      event.stopPropagation();
      let accept = null;
      try {
        accept = JSON.parse(entry.getAttribute("data-action-params") || "{}").type || null;
      } catch (error) {
        log.warn("UploadField: could not read data-action-params of a file handler entry", error);
      }
      this.openPicker(accept);
    },
    onDrop(event) {
      this.addFiles(Array.from(event.dataTransfer && event.dataTransfer.files || []));
    },
    onPaste(event) {
      const files = Array.from(event.clipboardData && event.clipboardData.files || []);
      if (files.length) {
        this.addFiles(files);
      }
    },
    /** A file a module's handler created (see the class docblock, "Legacy file handlers"). */
    onFileCreated(event, ...created) {
      if (handlerField !== this) {
        return;
      }
      handlerField = null;
      const files = created.flat().filter(Boolean).map((file) => ({ ...file, fileName: file.fileName || file.name }));
      this.attachFiles(files);
    },
    onAttachEvent(event) {
      this.attachFiles(event.detail && event.detail.files || []);
    },
    /** Adds files that are uploaded already. */
    attachFiles(files) {
      const known = new Set(this.entries.map((entry) => entry.file.guid));
      const added = files.filter((file) => !known.has(file.guid));
      if (added.length) {
        this.entries.push(...added.map(fileEntry));
        this.emitFiles();
      }
    },
    /**
     * Adds browser `File` objects: each gets its row at once and is uploaded in its own
     * request (see "File rows" above). A file over the size limit of uploads (the core JS
     * config's `file.upload.maxFileSize`) is refused in its row without a request.
     *
     * @param {File[]|FileList} files
     */
    addFiles(files) {
      const list = Array.from(files || []);
      this.clearMessages();
      if (!list.length || this.isDisabled) {
        return;
      }
      const limit = maxFileSize();
      const tooLarge = (file) => limit > 0 && file.size > limit && !uploadHandlerFor(file);
      const taken = new Set(this.withinMax(list.filter((file) => !tooLarge(file))));
      list.forEach((file) => {
        if (tooLarge(file)) {
          this.refuse(file, tooLargeMessage(limit));
        } else if (taken.has(file)) {
          this.upload(file);
        }
      });
    },
    /** A file refused before its upload: its row with the reason. */
    refuse(file, error) {
      this.entries.push({ key: ++this.lastKey, file: { fileName: file.name, size: file.size }, progress: null, error });
    },
    upload(file) {
      const key = ++this.lastKey;
      this.entries.push({ key, file: { fileName: file.name, size: file.size }, progress: 0, error: null });
      this.queueKeys.set(key, this.queue.add(file, {
        onProgress: (progress) => this.updateEntry(key, { progress }),
        onDone: (uploaded) => {
          this.queueKeys.delete(key);
          this.updateEntry(key, { file: uploaded, progress: null });
          this.emitFiles();
        },
        onFail: (error) => {
          this.queueKeys.delete(key);
          this.updateEntry(key, { progress: null, error });
        }
      }));
    },
    updateEntry(key, values) {
      const entry = this.entries.find((candidate) => candidate.key === key);
      if (entry) {
        Object.assign(entry, values);
      }
    },
    /** A row's remove button (see "File rows" above). */
    onRemove(item) {
      const entry = this.entries.find((candidate) => candidate.key === item.key);
      if (!entry || entry.busy || isUploaded(entry) && this.isDisabled) {
        return;
      }
      const pending = isUploaded(entry) && this.removeFile ? this.removeFile(entry.file) : null;
      if (!pending) {
        this.dropEntry(entry);
        return;
      }
      entry.busy = true;
      pending.then(() => this.dropEntry(entry), () => {
        entry.busy = false;
      });
    },
    /** Takes a row out of the field. */
    dropEntry(entry) {
      const list = this.$refs.list && this.$refs.list.$el;
      const hadFocus = Boolean(list && list.contains(document.activeElement));
      if (this.queueKeys.has(entry.key)) {
        this.queue.abort(this.queueKeys.get(entry.key));
        this.queueKeys.delete(entry.key);
      }
      this.entries = this.entries.filter((candidate) => candidate.key !== entry.key);
      if (isUploaded(entry)) {
        this.clearMessages();
        this.emitFiles();
      }
      if (hadFocus && !this.entries.length) {
        this.$nextTick(() => {
          const current = document.activeElement;
          if (!current || current === document.body || !current.isConnected || list.contains(current)) {
            this.focus();
          }
        });
      }
    },
    /** Drops every file and cancels the uploads (e.g. after the surrounding form was submitted). */
    clear() {
      this.cancelUploads();
      this.entries = [];
      this.clearMessages();
      this.emitFiles();
    },
    cancelUploads() {
      this.queueKeys.forEach((queueKey) => this.queue.abort(queueKey));
      this.queueKeys.clear();
    },
    /** Emits the uploaded files, in the order of their rows. */
    emitFiles() {
      this.clearOwnError();
      this.$emit("update:modelValue", this.entries.filter(isUploaded).map((entry) => entry.file));
    },
    /**
     * The files that fit into this field's maximum, counting the uploaded files and those
     * still uploading; the files over it are left out with one message, as in the legacy
     * upload widget. The message reuses the key that widget passes to the browser, so
     * translations exist.
     */
    withinMax(files) {
      if (this.max <= 0) {
        return files;
      }
      const room = Math.max(0, this.max - this.entries.filter((entry) => !entry.error).length);
      if (files.length > room) {
        const message = i18n.t(
          "FileModule.base",
          "This upload field only allows a maximum of {n,plural,=1{# file} other{# files}}.",
          { n: this.max }
        );
        this.requestMessages = [message];
        this.$refs.list.queueAnnouncement(message);
      }
      return files.slice(0, room);
    },
    clearMessages() {
      this.requestMessages = [];
    },
    /** `HumHubForm.focusFirstError()` entry point. */
    focus() {
      if (this.$refs.trigger) {
        this.$refs.trigger.focus();
      }
    }
  }
};
const _hoisted_1 = { class: "btn-group btn-group-sm" };
const _hoisted_2 = ["aria-disabled", "aria-describedby", "title", "data-bs-title"];
const _hoisted_3 = ["multiple", "accept", "aria-label", "disabled"];
const _hoisted_4 = {
  type: "button",
  class: "btn btn-light btn-icon-only dropdown-toggle",
  "data-bs-toggle": "dropdown",
  "aria-haspopup": "true",
  "aria-expanded": "false"
};
const _hoisted_5 = { class: "visually-hidden" };
const _hoisted_6 = ["id"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_FileHandlerItems = resolveComponent("FileHandlerItems");
  const _component_UploadList = resolveComponent("UploadList");
  const _directive_additions = resolveDirective("additions");
  return withDirectives((openBlock(), createElementBlock(
    "div",
    {
      class: "vue-upload-field",
      onDrop: _cache[6] || (_cache[6] = withModifiers((...args) => $options.onDrop && $options.onDrop(...args), ["prevent"])),
      onDragover: _cache[7] || (_cache[7] = withModifiers(() => {
      }, ["prevent"])),
      onPaste: _cache[8] || (_cache[8] = (...args) => $options.onPaste && $options.onPaste(...args))
    },
    [
      (openBlock(), createBlock(Teleport, {
        to: $props.triggerTarget,
        disabled: !$props.triggerTarget
      }, [
        createElementVNode("div", _hoisted_1, [
          createElementVNode("span", {
            ref: "trigger",
            class: "btn btn-light fileinput-button tt",
            role: "button",
            tabindex: "0",
            "aria-disabled": $options.isDisabled ? "true" : "false",
            "aria-describedby": $options.errorId,
            "data-bs-toggle": "tooltip",
            "data-placement": "bottom",
            title: $options.triggerTitle,
            "data-bs-title": $options.triggerTitle,
            onClick: _cache[2] || (_cache[2] = ($event) => $options.openPicker()),
            onKeydown: [
              _cache[3] || (_cache[3] = withKeys(withModifiers(($event) => $options.openPicker(), ["prevent"]), ["enter"])),
              _cache[4] || (_cache[4] = withKeys(withModifiers(($event) => $options.openPicker(), ["prevent"]), ["space"]))
            ]
          }, [
            _cache[9] || (_cache[9] = createElementVNode(
              "i",
              {
                class: "ti ti-cloud-upload",
                "aria-hidden": "true"
              },
              null,
              -1
              /* CACHED */
            )),
            createElementVNode("input", {
              ref: "input",
              type: "file",
              class: "d-none",
              multiple: $props.multiple,
              accept: $data.pickerAccept || $props.accept || null,
              "aria-label": $options.triggerTitle,
              disabled: $options.isDisabled,
              onChange: _cache[0] || (_cache[0] = (...args) => $options.onInputChange && $options.onInputChange(...args)),
              onClick: _cache[1] || (_cache[1] = withModifiers(() => {
              }, ["stop"]))
            }, null, 40, _hoisted_3)
          ], 40, _hoisted_2),
          $props.handlers.length ? (openBlock(), createElementBlock(
            Fragment,
            { key: 0 },
            [
              createElementVNode("button", _hoisted_4, [
                createElementVNode(
                  "span",
                  _hoisted_5,
                  toDisplayString($options.toggleLabel),
                  1
                  /* TEXT */
                )
              ]),
              createElementVNode("ul", {
                class: "dropdown-menu dropdown-menu-end",
                onClick: _cache[5] || (_cache[5] = (...args) => $options.onHandlerClick && $options.onHandlerClick(...args))
              }, [
                createVNode(_component_FileHandlerItems, { handlers: $props.handlers }, null, 8, ["handlers"])
              ])
            ],
            64
            /* STABLE_FRAGMENT */
          )) : createCommentVNode("v-if", true)
        ])
      ], 8, ["to", "disabled"])),
      createVNode(_component_UploadList, {
        ref: "list",
        items: $data.entries,
        action: "remove",
        onRemove: $options.onRemove,
        onDescribed: $options.onDescribed
      }, null, 8, ["items", "onRemove", "onDescribed"]),
      $options.allMessages.length ? (openBlock(), createElementBlock("div", {
        key: 0,
        id: $options.errorId,
        class: "invalid-feedback d-block"
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.allMessages, (message, index) => {
            return openBlock(), createElementBlock(
              "div",
              { key: index },
              toDisplayString(message),
              1
              /* TEXT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ], 8, _hoisted_6)) : createCommentVNode("v-if", true)
    ],
    32
    /* NEED_HYDRATION */
  )), [
    [_directive_additions]
  ]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["ContentModule.richtexteditor", "FileModule.base", "base"], "uses": ["file-handler-items", "file-row", "hum-hub-form", "image-alt-text-modal", "text-field", "ui-modal", "upload-list", "upload-row"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=UploadField-nYzfQfXn.js.map
