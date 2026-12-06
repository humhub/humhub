/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { a as log, i as i18n } from "./runtime-CIX9x5Lm.js";
import { f as fieldMixin } from "./fieldMixin-CmkOwleu.js";
import { _ as __hhComponent$1, u as uploadFiles } from "./FileHandlerItems-CAUlIMwD.js";
import { resolveComponent, resolveDirective, withDirectives, openBlock, createElementBlock, createElementVNode, normalizeClass, createCommentVNode, createVNode, Fragment, renderList, toDisplayString } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const RICHTEXT_COMPONENT_DATA = "humhub-ui-richtexteditor";
let instanceCounter = 0;
const editorOptions = {
  created(el, binding) {
    Object.entries(binding.value).forEach(([key, value]) => {
      if (value !== null) {
        jQuery(el).data(key, value);
      }
    });
  }
};
const _sfc_main = {
  components: { FileHandlerItems: __hhComponent$1 },
  directives: { editorOptions },
  mixins: [fieldMixin],
  props: {
    instanceKey: { type: String, default: null },
    preset: { type: String, default: null },
    include: { type: Array, default: () => [] },
    exclude: { type: Array, default: () => [] },
    pluginOptions: { type: Object, default: () => ({}) },
    // Names where the text lives (`post`, `comment`, `<module-id>.<field>`), plugins registered
    // with `contexts` are only active in the listed ones
    contextId: { type: String, default: null },
    mentioningUrl: { type: String, default: null },
    layout: { type: String, default: "block" },
    autofocus: { type: Boolean, default: false },
    backupInterval: { type: Number, default: 3 },
    // `true` or `(files) => Promise<file[]>`, see "Files in the text"
    upload: { type: [Boolean, Function], default: false },
    // File handlers (`{label, icon, attributes}`), see "Files in the text"
    handlers: { type: Array, default: () => [] }
  },
  emits: ["scroll-active", "scroll-inactive"],
  data() {
    return {
      // The PHP widget's `AbstractRichTextEditor::BACKUP_COOKIE_KEY`
      backupKey: "RichTextEditor.backup",
      pickerAccept: null,
      editorId: this.instanceKey ? "richtext-" + this.instanceKey.replace(/[^A-Za-z0-9_-]/g, "-") : "richtext-" + ++instanceCounter
    };
  },
  computed: {
    // Of its own: the comment forms of a stream share model and attribute
    errorId() {
      return this.hasError ? `${this.editorId}-error` : null;
    },
    editorExclude() {
      const exclude = [...this.exclude];
      if (this.layout === "block") {
        exclude.push("resizeNav");
      }
      if (!this.upload && !exclude.includes("upload")) {
        exclude.push("upload");
      }
      if (!this.handlers.length && !exclude.includes("file_handler")) {
        exclude.push("file_handler");
      }
      return exclude;
    },
    uploadLabel() {
      return i18n.t("FileModule.base", "Upload files");
    }
  },
  mounted() {
    jQuery(this.$refs.editor).on("scrollActive.richtextField", () => this.$emit("scroll-active")).on("scrollInactive.richtextField", () => this.$emit("scroll-inactive"));
  },
  beforeUnmount() {
    jQuery(this.$refs.editor).off(".richtextField");
    const editor = this.getEditorInstance();
    if (editor && editor.editor && typeof editor.editor.destroy === "function") {
      editor.editor.destroy();
    }
  },
  methods: {
    getEditorInstance() {
      return this.$refs.editor ? jQuery(this.$refs.editor).data(RICHTEXT_COMPONENT_DATA) : null;
    },
    /** @returns {string} the editor's markdown */
    getValue() {
      const editor = this.getEditorInstance();
      return editor ? editor.editor.serialize() : "";
    },
    /**
     * Replaces the editor's content (e.g. to edit an existing text), a draft typed onto it is restored. The
     * editor renders anew: one that had the focus keeps it, with the caret at the end.
     */
    setValue(markdown) {
      const editor = this.getEditorInstance();
      if (editor) {
        const hadFocus = editor.$[0].contains(document.activeElement);
        editor.editor.init(markdown || "");
        editor.$.trigger("restoreBackup");
        if (hadFocus) {
          editor.focus(true);
        }
      }
    },
    /** Empties the editor and drops its draft. */
    clear() {
      const editor = this.getEditorInstance();
      if (editor) {
        editor.$.trigger("clear");
      }
    },
    /** @param {boolean} atEnd with the caret at the end of the text */
    focus(atEnd = false) {
      const editor = this.getEditorInstance();
      if (editor) {
        editor.focus(atEnd);
      }
    },
    /**
     * The editor's `upload` option: the given files (pasted), or the ones the user picks;
     * resolves with none when the picker is cancelled.
     */
    uploadOption(files, { accept = null } = {}) {
      if (files && files.length) {
        return this.uploadFiles(files);
      }
      return new Promise((resolve) => {
        this.resolvePick = resolve;
        this.pickerAccept = accept;
        this.$nextTick(() => {
          this.$refs.picker.value = "";
          this.$refs.picker.click();
        });
      }).then((picked) => picked.length ? this.uploadFiles(picked) : []);
    },
    uploadFiles(files) {
      if (typeof this.upload === "function") {
        return this.upload(files);
      }
      return uploadFiles(files, null, "richtext").then((response) => {
        (response.errors || []).forEach((error) => {
          log.error(error.fileName + ": " + (error.messages || []).join(" "), true);
        });
        return response.results || [];
      });
    },
    onPicked(event) {
      if (this.resolvePick) {
        this.resolvePick(Array.from(event.target.files || []));
        this.resolvePick = null;
      }
    },
    /** @returns {Element} the field's root node */
    getElement() {
      return this.$el;
    }
  }
};
const _hoisted_1 = ["id", "data-preset", "data-include", "data-exclude", "data-plugin-options", "data-context-id", "data-mentioning-url", "data-placeholder", "data-focus", "data-backup-interval", "data-backup-cookie-key"];
const _hoisted_2 = ["accept", "aria-label"];
const _hoisted_3 = {
  key: 1,
  ref: "handlers",
  class: "d-none"
};
const _hoisted_4 = ["id", "name", "aria-label", "aria-describedby"];
const _hoisted_5 = ["id"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_FileHandlerItems = resolveComponent("FileHandlerItems");
  const _directive_editor_options = resolveDirective("editor-options");
  const _directive_additions = resolveDirective("additions");
  return withDirectives((openBlock(), createElementBlock(
    "div",
    {
      class: "richtext-field",
      onInput: _cache[2] || (_cache[2] = (...args) => _ctx.clearOwnError && _ctx.clearOwnError(...args))
    },
    [
      withDirectives(createElementVNode("div", {
        id: $data.editorId,
        ref: "editor",
        class: normalizeClass(["ProsemirrorEditor", $props.layout === "block" ? "plainMenu" : "focusMenu"]),
        "data-ui-widget": "ui.richtext.prosemirror.RichTextEditor",
        "data-ui-init": "",
        "data-preset": $props.preset,
        "data-include": JSON.stringify($props.include),
        "data-exclude": JSON.stringify($options.editorExclude),
        "data-plugin-options": JSON.stringify($props.pluginOptions),
        "data-context-id": $props.contextId,
        "data-mentioning-url": $props.mentioningUrl,
        "data-placeholder": _ctx.placeholder,
        "data-focus": $props.autofocus ? "true" : null,
        "data-backup-interval": $props.instanceKey ? $props.backupInterval : 0,
        "data-backup-cookie-key": $data.backupKey
      }, null, 10, _hoisted_1), [
        [_directive_editor_options, {
          upload: $props.upload ? $options.uploadOption : null,
          fileHandlers: $props.handlers.length ? () => _ctx.$refs.handlers : null
        }]
      ]),
      $props.upload ? (openBlock(), createElementBlock("input", {
        key: 0,
        ref: "picker",
        type: "file",
        class: "d-none",
        multiple: "",
        accept: $data.pickerAccept,
        "aria-label": $options.uploadLabel,
        onChange: _cache[0] || (_cache[0] = (...args) => $options.onPicked && $options.onPicked(...args)),
        onCancel: _cache[1] || (_cache[1] = (...args) => $options.onPicked && $options.onPicked(...args))
      }, null, 40, _hoisted_2)) : createCommentVNode("v-if", true),
      createCommentVNode(" The file handlers the editor's menu offers (its `fileHandlers` option) "),
      $props.handlers.length ? (openBlock(), createElementBlock(
        "ul",
        _hoisted_3,
        [
          createVNode(_component_FileHandlerItems, { handlers: $props.handlers }, null, 8, ["handlers"])
        ],
        512
        /* NEED_PATCH */
      )) : createCommentVNode("v-if", true),
      createElementVNode("textarea", {
        id: $data.editorId + "_input",
        name: _ctx.fieldName,
        class: "d-none",
        "aria-label": _ctx.placeholder,
        "aria-describedby": _ctx.describedBy
      }, null, 8, _hoisted_4),
      _ctx.hasError ? (openBlock(), createElementBlock("div", {
        key: 2,
        id: $options.errorId,
        class: "invalid-feedback d-block"
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList(_ctx.errorMessages, (message, index) => {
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
      ], 8, _hoisted_5)) : createCommentVNode("v-if", true)
    ],
    32
    /* NEED_HYDRATION */
  )), [
    [_directive_additions]
  ]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["FileModule.base"], "uses": ["file-handler-items"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=RichTextField-BxTY4loH.js.map
