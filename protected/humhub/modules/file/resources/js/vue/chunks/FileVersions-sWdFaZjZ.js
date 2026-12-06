/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from file/vue/ via `grunt build-vue --module=file`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { getConfig, i18n, client, apiUrl, log } from "@humhub/vue";
import { resolveComponent, openBlock, createElementBlock, createElementVNode, toDisplayString, Fragment, renderList, createBlock, mergeProps, createCommentVNode, createTextVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-QBmGT9wU.js";
const SIZE_UNITS = ["B", "KB", "MB", "GB", "TB"];
const _sfc_main = {
  props: {
    /** The id of the platform file (not of the record it is attached to). */
    fileId: { type: Number, required: true }
  },
  data() {
    return {
      versions: [],
      loading: true,
      failed: false
    };
  },
  computed: {
    currentLabel: () => i18n.t("FileModule.base", "Current"),
    loadingLabel: () => i18n.t("base", "Loading..."),
    errorLabel: () => i18n.t("FileModule.base", "The versions could not be loaded.")
  },
  mounted() {
    client.get(apiUrl("file/" + this.fileId + "/versions")).then((response) => {
      this.versions = Array.isArray(response.results) ? response.results : [];
      this.loading = false;
    }).catch((e) => {
      this.failed = true;
      this.loading = false;
      log.error(e);
    });
  },
  methods: {
    /** "Jane Doe uploaded v3", or "v3" where nobody is known. */
    titleOf(entry) {
      const version = "v" + entry.version;
      return entry.createdBy ? i18n.t("FileModule.base", "{name} uploaded {version}", { name: entry.createdBy.displayName, version }) : version;
    },
    downloadLabelOf(entry) {
      return i18n.t("FileModule.base", "Download version {version}", { version: entry.version });
    },
    formatDate(stamp) {
      if (!stamp) {
        return "";
      }
      const locale = getConfig("i18n").language || void 0;
      return new Intl.DateTimeFormat(locale, { dateStyle: "medium", timeStyle: "short" }).format(new Date(stamp));
    },
    shortSize(size) {
      let value = Number(size) || 0;
      let unit = 0;
      while (value >= 1024 && unit < SIZE_UNITS.length - 1) {
        value /= 1024;
        unit++;
      }
      const formatted = value.toLocaleString(void 0, { maximumFractionDigits: unit === 0 ? 0 : 1 });
      return `${formatted} ${SIZE_UNITS[unit]}`;
    }
  }
};
const _hoisted_1 = { class: "file-versions" };
const _hoisted_2 = {
  key: 0,
  class: "text-center p-2"
};
const _hoisted_3 = {
  class: "visually-hidden",
  role: "status"
};
const _hoisted_4 = {
  key: 1,
  class: "text-danger m-0"
};
const _hoisted_5 = {
  key: 2,
  class: "list-group list-group-flush file-versions-list"
};
const _hoisted_6 = { class: "file-version-body" };
const _hoisted_7 = { class: "file-version-title" };
const _hoisted_8 = {
  key: 0,
  class: "badge"
};
const _hoisted_9 = { class: "file-version-meta" };
const _hoisted_10 = ["datetime"];
const _hoisted_11 = ["href", "aria-label", "title"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_UserImage = resolveComponent("UserImage");
  return openBlock(), createElementBlock("div", _hoisted_1, [
    $data.loading ? (openBlock(), createElementBlock("div", _hoisted_2, [
      _cache[0] || (_cache[0] = createElementVNode(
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
      _hoisted_4,
      toDisplayString($options.errorLabel),
      1
      /* TEXT */
    )) : (openBlock(), createElementBlock("ol", _hoisted_5, [
      (openBlock(true), createElementBlock(
        Fragment,
        null,
        renderList($data.versions, (entry) => {
          return openBlock(), createElementBlock("li", {
            key: entry.version,
            class: "list-group-item file-version"
          }, [
            entry.createdBy ? (openBlock(), createBlock(
              _component_UserImage,
              mergeProps({
                key: 0,
                ref_for: true
              }, entry.createdBy, {
                size: 32,
                link: false
              }),
              null,
              16
              /* FULL_PROPS */
            )) : createCommentVNode("v-if", true),
            createElementVNode("div", _hoisted_6, [
              createElementVNode("div", _hoisted_7, [
                createTextVNode(
                  toDisplayString($options.titleOf(entry)) + " ",
                  1
                  /* TEXT */
                ),
                entry.current ? (openBlock(), createElementBlock(
                  "span",
                  _hoisted_8,
                  toDisplayString($options.currentLabel),
                  1
                  /* TEXT */
                )) : createCommentVNode("v-if", true)
              ]),
              createElementVNode("div", _hoisted_9, [
                createElementVNode("time", {
                  datetime: entry.createdAt
                }, toDisplayString($options.formatDate(entry.createdAt)), 9, _hoisted_10),
                createTextVNode(
                  " · " + toDisplayString($options.shortSize(entry.size)),
                  1
                  /* TEXT */
                )
              ])
            ]),
            createElementVNode("a", {
              class: "btn btn-ghost btn-icon-only",
              href: entry.downloadUrl,
              "aria-label": $options.downloadLabelOf(entry),
              title: $options.downloadLabelOf(entry)
            }, [..._cache[1] || (_cache[1] = [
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
            ])], 8, _hoisted_11)
          ]);
        }),
        128
        /* KEYED_FRAGMENT */
      ))
    ]))
  ]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["FileModule.base", "base"], "uses": ["user-image"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=FileVersions-sWdFaZjZ.js.map
