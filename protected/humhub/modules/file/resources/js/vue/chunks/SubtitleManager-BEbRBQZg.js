/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from file/vue/ via `grunt build-vue --module=file`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { modal, i18n, announce, log, client, apiUrl } from "@humhub/vue";
import { resolveComponent, openBlock, createElementBlock, createElementVNode, toDisplayString, withModifiers, Fragment, renderList, createCommentVNode, createVNode, withDirectives, vModelSelect, normalizeClass, vModelText, createTextVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-QBmGT9wU.js";
const NAME = /^(subtitles|captions)-([a-z]{2,3}(?:-[A-Za-z0-9]{2,8})*)\.vtt$/;
function parseSubtitleName(name) {
  const match = NAME.exec(String(name || ""));
  return match ? { kind: match[1], language: match[2] } : null;
}
function subtitleTracks(variants) {
  return (Array.isArray(variants) ? variants : []).flatMap((variant) => {
    const parsed = variant && variant.url ? parseSubtitleName(variant.name) : null;
    return parsed ? [{ ...variant, ...parsed }] : [];
  });
}
function languageLabel(language, locale = document.documentElement.lang) {
  try {
    const name = new Intl.DisplayNames([locale || "en"], { type: "language" }).of(language);
    return name ? name.charAt(0).toLocaleUpperCase(locale || "en") + name.slice(1) : language;
  } catch (e) {
    return language;
  }
}
const escapeHtml = (text) => String(text).replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
const _sfc_main = {
  // `PickerInput` and `ExtensionSlot` are core components, resolved through the global registry
  props: {
    /** The id of the platform file. */
    fileId: { type: Number, required: true },
    /** Its guid: a video of a rich text knows its file by it. */
    fileGuid: { type: String, default: null },
    /** Its name, for the messages. */
    fileName: { type: String, default: "" },
    /** The URLs the modal's controller saves and deletes a variant at (POST, JSON `{name, content}` and `{name}`). */
    saveUrl: { type: String, required: true },
    deleteUrl: { type: String, required: true },
    /** The languages to choose from, in the order to list them: `[{code, name}]`, `code` the language of the variants. */
    languages: { type: Array, default: () => [] },
    /** The code (of `languages`) of the current UI language, offered first; empty if the platform has none. */
    uiLanguage: { type: String, default: "" }
  },
  data() {
    return {
      variants: [],
      loading: true,
      failed: false,
      loadError: "",
      busy: false,
      // The open form: `{name, language, kind, content}`, `name` is empty for a new language
      form: null,
      errors: {}
    };
  },
  computed: {
    /** The `PickerInput` options: the languages, the UI language first, the languages that exist left out when adding. */
    languageOptions() {
      const existing = new Set(this.variants.map((variant) => variant.language));
      return this.languages.filter((language) => !existing.has(language.code)).map((language) => ({ id: language.code, text: language.name })).sort((a, b) => (b.id === this.uiLanguage) - (a.id === this.uiLanguage));
    },
    /** The read-only context of the `file.subtitles` extension slot. */
    slotContext() {
      return {
        fileId: this.fileId,
        fileName: this.fileName,
        variants: this.variants,
        reload: this.reload
      };
    },
    contentErrors() {
      return this.errors.content || [];
    },
    /** A file "Load file" could not read, shown below the buttons. */
    fileErrors() {
      return this.errors.file || [];
    },
    /** Messages of the other fields (an unknown name, ...), shown above the form. */
    otherErrors() {
      return Object.keys(this.errors).filter((key) => key !== "content" && key !== "file").flatMap((key) => this.errors[key]);
    },
    loadingLabel: () => i18n.t("base", "Loading..."),
    errorLabel: () => i18n.t("FileModule.base", "The subtitles could not be loaded."),
    emptyLabel: () => i18n.t("FileModule.base", "No subtitles yet."),
    addLabel: () => i18n.t("FileModule.base", "Add language"),
    subtitlesLabel: () => i18n.t("FileModule.base", "Subtitles"),
    captionsLabel: () => i18n.t("FileModule.base", "Captions (with sound descriptions)"),
    languageLabel: () => i18n.t("FileModule.base", "Language"),
    kindLabel: () => i18n.t("FileModule.base", "Type"),
    contentLabel: () => i18n.t("FileModule.base", "WebVTT text"),
    contentHint: () => i18n.t("FileModule.base", "WebVTT, or SRT, which is converted when saving."),
    loadFileLabel: () => i18n.t("FileModule.base", "Load file"),
    saveLabel: () => i18n.t("base", "Save"),
    cancelLabel: () => i18n.t("base", "Cancel")
  },
  mounted() {
    this.load();
  },
  methods: {
    id(name) {
      return `subtitle-${this.fileId}-${name}`;
    },
    /** A JSON POST to the controller of the modal (the platform client sends the CSRF token). */
    post(url, data) {
      return client.post(url, { data: JSON.stringify(data), contentType: "application/json" });
    },
    endpoint() {
      return apiUrl("file/" + this.fileId + "/variants");
    },
    labelOf(code) {
      const language = this.languages.find((item) => item.code === code);
      return language ? language.name : languageLabel(code);
    },
    kindOf(variant) {
      return variant.kind === "captions" ? i18n.t("FileModule.base", "Captions") : i18n.t("FileModule.base", "Subtitles");
    },
    editLabelOf: (variant) => i18n.t("FileModule.base", "Edit {language}", { language: variant.label }),
    downloadLabelOf: (variant) => i18n.t("FileModule.base", "Download {language}", { language: variant.label }),
    deleteLabelOf: (variant) => i18n.t("FileModule.base", "Delete {language}", { language: variant.label }),
    load() {
      return client.get(this.endpoint()).then((response) => {
        const results = Array.isArray(response.results) ? response.results : [];
        this.variants = subtitleTracks(results).map((variant) => ({ ...variant, label: this.labelOf(variant.language) }));
        this.loading = false;
      }).catch((e) => {
        this.failed = true;
        this.loading = false;
        log.error(e);
      });
    },
    /** For an extension that changed the variants: reads the list again and tells the viewer and the audio player. */
    reload() {
      this.announceChange();
      return this.load();
    },
    /** Moves the focus to an element once the view has rendered it. */
    focusAfterRender(find) {
      return this.$nextTick(() => {
        const target = find();
        if (target) {
          target.focus();
        }
      });
    },
    focusEdit(name) {
      return this.focusAfterRender(() => Array.from(this.$el.querySelectorAll(".subtitle-manager-edit")).find((button) => button.dataset.name === name) || this.$el.querySelector(".subtitle-manager-add") || this.$refs.error);
    },
    focusButton(selector, name) {
      return this.focusAfterRender(() => Array.from(this.$el.querySelectorAll(selector)).find((button) => button.dataset.name === name));
    },
    /** The list of the subtitles of the file is out of date: the viewer and the audio player ask again. */
    announceChange() {
      document.dispatchEvent(new CustomEvent("humhub:file:variants-changed", { detail: { fileId: this.fileId, fileGuid: this.fileGuid } }));
    },
    add() {
      if (this.busy) {
        return;
      }
      const first = this.languageOptions[0];
      this.errors = {};
      this.loadError = "";
      this.form = { name: "", language: first ? first.id : "", kind: "subtitles", content: "" };
      this.focusAfterRender(() => this.$refs.language && this.$refs.language.$refs.input);
    },
    edit(variant) {
      if (this.busy) {
        return Promise.resolve();
      }
      this.errors = {};
      this.loadError = "";
      this.busy = true;
      return fetch(variant.url, { credentials: "same-origin" }).then((response) => {
        if (!response.ok) {
          throw new Error("HTTP " + response.status);
        }
        return response.text();
      }).then((content) => {
        this.form = { name: variant.name, language: variant.language, kind: variant.kind, content };
        this.busy = false;
        this.focusAfterRender(() => this.$refs.kind);
      }).catch((e) => {
        this.busy = false;
        this.loadError = i18n.t("FileModule.base", "The subtitles of {language} could not be loaded.", {
          language: variant.label
        });
        log.error(e);
        this.focusButton(".subtitle-manager-edit", variant.name);
      });
    },
    cancel() {
      if (this.busy) {
        return;
      }
      const name = this.form.name;
      this.form = null;
      this.errors = {};
      this.focusEdit(name);
    },
    loadFile(event) {
      const input = event.target;
      const file = input.files && input.files[0];
      if (!file) {
        return;
      }
      delete this.errors.file;
      const reader = new FileReader();
      reader.onload = () => {
        this.form.content = String(reader.result);
        this.errors = {};
        input.value = "";
        this.focusAfterRender(() => this.$refs.content);
      };
      reader.onerror = () => {
        input.value = "";
        log.error(reader.error);
        this.errors = { ...this.errors, file: [i18n.t("FileModule.base", "The file could not be read.")] };
      };
      reader.readAsText(file);
    },
    save() {
      if (this.busy || !this.form) {
        return Promise.resolve();
      }
      const { language, kind, content } = this.form;
      const name = `${kind}-${language}.vtt`;
      const oldName = this.form.name && this.form.name !== name ? this.form.name : "";
      this.busy = true;
      this.errors = {};
      return this.post(this.saveUrl, { name, content }).then(() => oldName && this.post(this.deleteUrl, { name: oldName })).then(() => {
        this.announceChange();
        return this.load();
      }).then(() => {
        this.busy = false;
        this.form = null;
        announce(i18n.t("FileModule.base", "Subtitles saved: {language}", { language: this.labelOf(language) }));
        this.focusEdit(name);
      }).catch((response) => {
        this.busy = false;
        if (response && response.status === 422) {
          this.errors = this.errorsOf(response);
          this.focusAfterRender(() => this.$refs.content);
        } else {
          this.errors = { save: [i18n.t("FileModule.base", "The subtitles could not be saved.")] };
          log.error(response);
          this.focusAfterRender(() => this.$refs.submit);
        }
      });
    },
    /** `{field: [messages]}` of a 422, whichever shape the client hands over. */
    errorsOf(response) {
      const errors = response.errors || response.error && response.error.errors || {};
      const result = {};
      Object.keys(errors).forEach((key) => {
        result[key] = [].concat(errors[key]);
      });
      return result;
    },
    remove(variant) {
      if (this.busy) {
        return Promise.resolve();
      }
      return modal.confirm({
        body: i18n.t("FileModule.base", "Do you want to delete the subtitles {language}?", {
          language: escapeHtml(variant.label)
        })
      }).then((confirmed) => {
        if (!confirmed) {
          return null;
        }
        const index = this.variants.indexOf(variant);
        const neighbour = this.variants[index + 1] || this.variants[index - 1];
        this.busy = true;
        return this.post(this.deleteUrl, { name: variant.name }).then(() => {
          this.announceChange();
          return this.load();
        }).then(() => {
          this.busy = false;
          announce(i18n.t("FileModule.base", "Subtitles deleted: {language}", { language: variant.label }));
          this.focusEdit(neighbour ? neighbour.name : "");
        }).catch((response) => {
          this.busy = false;
          this.loadError = i18n.t("FileModule.base", "The subtitles could not be deleted.");
          log.error(response);
          this.focusButton(".subtitle-manager-delete", variant.name);
        });
      });
    }
  }
};
const _hoisted_1 = { class: "subtitle-manager" };
const _hoisted_2 = {
  key: 0,
  class: "text-center p-2"
};
const _hoisted_3 = {
  class: "visually-hidden",
  role: "status"
};
const _hoisted_4 = {
  key: 0,
  class: "alert alert-danger",
  role: "alert"
};
const _hoisted_5 = {
  key: 1,
  class: "mb-3"
};
const _hoisted_6 = { class: "form-label d-block" };
const _hoisted_7 = { class: "subtitle-manager-language" };
const _hoisted_8 = {
  key: 2,
  class: "mb-3 field-language required"
};
const _hoisted_9 = ["for"];
const _hoisted_10 = { class: "mb-3 field-kind" };
const _hoisted_11 = ["for"];
const _hoisted_12 = ["id"];
const _hoisted_13 = { value: "subtitles" };
const _hoisted_14 = { value: "captions" };
const _hoisted_15 = { class: "mb-3 field-content required" };
const _hoisted_16 = ["for"];
const _hoisted_17 = ["id", "aria-invalid", "aria-describedby"];
const _hoisted_18 = ["id"];
const _hoisted_19 = ["id"];
const _hoisted_20 = { class: "d-flex flex-wrap gap-2" };
const _hoisted_21 = ["aria-disabled", "aria-busy"];
const _hoisted_22 = {
  key: 0,
  class: "hh-loader text-center"
};
const _hoisted_23 = {
  role: "status",
  class: "visually-hidden"
};
const _hoisted_24 = ["aria-disabled"];
const _hoisted_25 = ["aria-disabled", "aria-describedby"];
const _hoisted_26 = ["id"];
const _hoisted_27 = {
  key: 0,
  class: "text-danger",
  role: "alert"
};
const _hoisted_28 = {
  key: 1,
  class: "text-muted subtitle-manager-empty"
};
const _hoisted_29 = {
  key: 2,
  class: "list-group list-group-flush subtitle-manager-list"
};
const _hoisted_30 = { class: "flex-grow-1" };
const _hoisted_31 = { class: "subtitle-manager-label" };
const _hoisted_32 = { class: "text-body-secondary" };
const _hoisted_33 = ["data-name", "aria-disabled", "aria-label", "data-bs-title", "onClick"];
const _hoisted_34 = ["href", "download", "aria-label", "data-bs-title"];
const _hoisted_35 = ["data-name", "aria-disabled", "aria-label", "data-bs-title", "onClick"];
const _hoisted_36 = ["aria-disabled"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_PickerInput = resolveComponent("PickerInput");
  const _component_ExtensionSlot = resolveComponent("ExtensionSlot");
  return openBlock(), createElementBlock("div", _hoisted_1, [
    $data.loading ? (openBlock(), createElementBlock("div", _hoisted_2, [
      _cache[9] || (_cache[9] = createElementVNode(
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
        _hoisted_3,
        toDisplayString($options.loadingLabel),
        1
        /* TEXT */
      )
    ])) : $data.failed ? (openBlock(), createElementBlock(
      "p",
      {
        key: 1,
        ref: "error",
        tabindex: "-1",
        class: "text-danger m-0",
        role: "alert"
      },
      toDisplayString($options.errorLabel),
      513
      /* TEXT, NEED_PATCH */
    )) : $data.form ? (openBlock(), createElementBlock(
      "form",
      {
        key: 2,
        class: "subtitle-manager-form",
        novalidate: "",
        onSubmit: _cache[7] || (_cache[7] = withModifiers((...args) => $options.save && $options.save(...args), ["prevent"]))
      },
      [
        $options.otherErrors.length ? (openBlock(), createElementBlock("div", _hoisted_4, [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.otherErrors, (message, index) => {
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
        ])) : createCommentVNode("v-if", true),
        $data.form.name ? (openBlock(), createElementBlock("div", _hoisted_5, [
          createElementVNode(
            "span",
            _hoisted_6,
            toDisplayString($options.languageLabel),
            1
            /* TEXT */
          ),
          createElementVNode(
            "span",
            _hoisted_7,
            toDisplayString($options.labelOf($data.form.language)),
            1
            /* TEXT */
          )
        ])) : (openBlock(), createElementBlock("div", _hoisted_8, [
          createElementVNode("label", {
            for: $options.id("language"),
            class: "form-label"
          }, toDisplayString($options.languageLabel), 9, _hoisted_9),
          createVNode(_component_PickerInput, {
            id: $options.id("language"),
            ref: "language",
            modelValue: $data.form.language,
            "onUpdate:modelValue": _cache[0] || (_cache[0] = ($event) => $data.form.language = $event),
            options: $options.languageOptions,
            label: $options.languageLabel,
            search: 0,
            "allow-clear": false,
            required: ""
          }, null, 8, ["id", "modelValue", "options", "label"])
        ])),
        createElementVNode("div", _hoisted_10, [
          createElementVNode("label", {
            for: $options.id("kind"),
            class: "form-label"
          }, toDisplayString($options.kindLabel), 9, _hoisted_11),
          withDirectives(createElementVNode("select", {
            id: $options.id("kind"),
            ref: "kind",
            "onUpdate:modelValue": _cache[1] || (_cache[1] = ($event) => $data.form.kind = $event),
            class: "form-select"
          }, [
            createElementVNode(
              "option",
              _hoisted_13,
              toDisplayString($options.subtitlesLabel),
              1
              /* TEXT */
            ),
            createElementVNode(
              "option",
              _hoisted_14,
              toDisplayString($options.captionsLabel),
              1
              /* TEXT */
            )
          ], 8, _hoisted_12), [
            [vModelSelect, $data.form.kind]
          ])
        ]),
        createElementVNode("div", _hoisted_15, [
          createElementVNode("label", {
            for: $options.id("content"),
            class: "form-label"
          }, toDisplayString($options.contentLabel), 9, _hoisted_16),
          createCommentVNode(" Own markup instead of `TextareaField`: the text is WebVTT, set in a monospace font "),
          withDirectives(createElementVNode("textarea", {
            id: $options.id("content"),
            ref: "content",
            "onUpdate:modelValue": _cache[2] || (_cache[2] = ($event) => $data.form.content = $event),
            class: normalizeClass(["form-control font-monospace", { "is-invalid": $options.contentErrors.length }]),
            rows: "12",
            spellcheck: "false",
            "aria-required": "true",
            "aria-invalid": $options.contentErrors.length ? "true" : null,
            "aria-describedby": $options.id("content-hint") + ($options.contentErrors.length ? " " + $options.id("content-error") : ""),
            onInput: _cache[3] || (_cache[3] = ($event) => $data.errors = {})
          }, null, 42, _hoisted_17), [
            [vModelText, $data.form.content]
          ]),
          createElementVNode("div", {
            id: $options.id("content-hint"),
            class: "form-text text-muted"
          }, toDisplayString($options.contentHint), 9, _hoisted_18),
          $options.contentErrors.length ? (openBlock(), createElementBlock("div", {
            key: 0,
            id: $options.id("content-error"),
            class: "invalid-feedback"
          }, [
            (openBlock(true), createElementBlock(
              Fragment,
              null,
              renderList($options.contentErrors, (message, index) => {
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
          ], 8, _hoisted_19)) : createCommentVNode("v-if", true)
        ]),
        createElementVNode("div", _hoisted_20, [
          createElementVNode("button", {
            ref: "submit",
            type: "submit",
            class: "btn btn-primary",
            "aria-disabled": $data.busy ? "true" : null,
            "aria-busy": $data.busy ? "true" : null
          }, [
            $data.busy ? (openBlock(), createElementBlock("span", _hoisted_22, [
              _cache[10] || (_cache[10] = createElementVNode(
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
                _hoisted_23,
                toDisplayString($options.loadingLabel),
                1
                /* TEXT */
              )
            ])) : (openBlock(), createElementBlock(
              Fragment,
              { key: 1 },
              [
                createTextVNode(
                  toDisplayString($options.saveLabel),
                  1
                  /* TEXT */
                )
              ],
              64
              /* STABLE_FRAGMENT */
            ))
          ], 8, _hoisted_21),
          createElementVNode("button", {
            type: "button",
            class: "btn btn-ghost",
            "aria-disabled": $data.busy ? "true" : null,
            onClick: _cache[4] || (_cache[4] = (...args) => $options.cancel && $options.cancel(...args))
          }, toDisplayString($options.cancelLabel), 9, _hoisted_24),
          createElementVNode("button", {
            type: "button",
            class: "btn btn-ghost ms-auto subtitle-manager-load",
            "aria-disabled": $data.busy ? "true" : null,
            "aria-describedby": $options.fileErrors.length ? $options.id("file-error") : null,
            onClick: _cache[5] || (_cache[5] = ($event) => $data.busy || _ctx.$refs.file.click())
          }, [
            _cache[11] || (_cache[11] = createElementVNode(
              "i",
              {
                class: "ti ti-upload",
                "aria-hidden": "true"
              },
              null,
              -1
              /* CACHED */
            )),
            createTextVNode(
              " " + toDisplayString($options.loadFileLabel),
              1
              /* TEXT */
            )
          ], 8, _hoisted_25),
          createElementVNode(
            "input",
            {
              ref: "file",
              type: "file",
              class: "d-none",
              accept: ".vtt,.srt,text/vtt",
              tabindex: "-1",
              "aria-hidden": "true",
              onChange: _cache[6] || (_cache[6] = (...args) => $options.loadFile && $options.loadFile(...args))
            },
            null,
            544
            /* NEED_HYDRATION, NEED_PATCH */
          )
        ]),
        $options.fileErrors.length ? (openBlock(), createElementBlock("div", {
          key: 3,
          id: $options.id("file-error"),
          class: "invalid-feedback d-block",
          role: "alert"
        }, [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.fileErrors, (message, index) => {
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
        ], 8, _hoisted_26)) : createCommentVNode("v-if", true)
      ],
      32
      /* NEED_HYDRATION */
    )) : (openBlock(), createElementBlock(
      Fragment,
      { key: 3 },
      [
        createVNode(_component_ExtensionSlot, {
          name: "file.subtitles",
          context: $options.slotContext
        }, null, 8, ["context"]),
        $data.loadError ? (openBlock(), createElementBlock(
          "p",
          _hoisted_27,
          toDisplayString($data.loadError),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true),
        !$data.variants.length ? (openBlock(), createElementBlock(
          "p",
          _hoisted_28,
          toDisplayString($options.emptyLabel),
          1
          /* TEXT */
        )) : (openBlock(), createElementBlock("ul", _hoisted_29, [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($data.variants, (variant) => {
              return openBlock(), createElementBlock("li", {
                key: variant.name,
                class: "list-group-item d-flex align-items-center gap-2 subtitle-manager-item"
              }, [
                createElementVNode("div", _hoisted_30, [
                  createElementVNode(
                    "span",
                    _hoisted_31,
                    toDisplayString(variant.label),
                    1
                    /* TEXT */
                  ),
                  createElementVNode(
                    "span",
                    _hoisted_32,
                    " · " + toDisplayString($options.kindOf(variant)),
                    1
                    /* TEXT */
                  )
                ]),
                createElementVNode("button", {
                  type: "button",
                  class: "btn btn-ghost btn-sm btn-icon-only subtitle-manager-edit",
                  "data-name": variant.name,
                  "aria-disabled": $data.busy ? "true" : null,
                  "aria-label": $options.editLabelOf(variant),
                  "data-bs-title": $options.editLabelOf(variant),
                  "data-bs-toggle": "tooltip",
                  onClick: ($event) => $options.edit(variant)
                }, [..._cache[12] || (_cache[12] = [
                  createElementVNode(
                    "i",
                    {
                      class: "ti ti-edit",
                      "aria-hidden": "true"
                    },
                    null,
                    -1
                    /* CACHED */
                  )
                ])], 8, _hoisted_33),
                createElementVNode("a", {
                  class: "btn btn-ghost btn-sm btn-icon-only subtitle-manager-download",
                  href: variant.url,
                  download: variant.name,
                  "aria-label": $options.downloadLabelOf(variant),
                  "data-bs-title": $options.downloadLabelOf(variant),
                  "data-bs-toggle": "tooltip"
                }, [..._cache[13] || (_cache[13] = [
                  createElementVNode(
                    "i",
                    {
                      class: "ti ti-download",
                      "aria-hidden": "true"
                    },
                    null,
                    -1
                    /* CACHED */
                  )
                ])], 8, _hoisted_34),
                createElementVNode("button", {
                  type: "button",
                  class: "btn btn-ghost btn-ghost-danger btn-sm btn-icon-only subtitle-manager-delete",
                  "data-name": variant.name,
                  "aria-disabled": $data.busy ? "true" : null,
                  "aria-label": $options.deleteLabelOf(variant),
                  "data-bs-title": $options.deleteLabelOf(variant),
                  "data-bs-toggle": "tooltip",
                  onClick: ($event) => $options.remove(variant)
                }, [..._cache[14] || (_cache[14] = [
                  createElementVNode(
                    "i",
                    {
                      class: "ti ti-trash",
                      "aria-hidden": "true"
                    },
                    null,
                    -1
                    /* CACHED */
                  )
                ])], 8, _hoisted_35)
              ]);
            }),
            128
            /* KEYED_FRAGMENT */
          ))
        ])),
        createElementVNode("button", {
          type: "button",
          class: "btn btn-primary btn-sm subtitle-manager-add",
          "aria-disabled": $data.busy ? "true" : null,
          onClick: _cache[8] || (_cache[8] = (...args) => $options.add && $options.add(...args))
        }, [
          _cache[15] || (_cache[15] = createElementVNode(
            "i",
            {
              class: "ti ti-plus",
              "aria-hidden": "true"
            },
            null,
            -1
            /* CACHED */
          )),
          createTextVNode(
            " " + toDisplayString($options.addLabel),
            1
            /* TEXT */
          )
        ], 8, _hoisted_36)
      ],
      64
      /* STABLE_FRAGMENT */
    ))
  ]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["FileModule.base", "base"], "uses": ["extension-slot", "picker-input"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=SubtitleManager-BEbRBQZg.js.map
