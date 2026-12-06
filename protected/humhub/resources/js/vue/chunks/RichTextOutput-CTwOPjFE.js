/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { p as oembed, a as log } from "./runtime-CIX9x5Lm.js";
import { resolveDirective, withDirectives, openBlock, createElementBlock, mergeProps, toDisplayString, createCommentVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const ENVELOPE_ATTRS = {
  "data-ui-richtext": "",
  "data-ui-widget": "ui.richtext.prosemirror.RichText",
  "data-ui-init": ""
};
const OEMBED_LINK = /\]\(oembed:([^)\s]+)/g;
const MAX_OEMBEDS = 10;
const oembedUrls = (message) => {
  const urls = [];
  for (const match of String(message || "").matchAll(OEMBED_LINK)) {
    if (!urls.includes(match[1])) {
      urls.push(match[1]);
    }
    if (urls.length === MAX_OEMBEDS) {
      break;
    }
  }
  return urls;
};
const _sfc_main = {
  props: {
    message: { type: String, default: null },
    // Names where the text lives, as `RichText::output()`'s `contextId`
    contextId: { type: String, default: null }
  },
  data() {
    return {
      ENVELOPE_ATTRS,
      // False while the previews of the current message are being loaded.
      ready: false
    };
  },
  watch: {
    message: { immediate: true, handler: "prepare" }
  },
  methods: {
    prepare(message) {
      const urls = oembedUrls(message);
      if (!urls.length) {
        this.ready = true;
        return;
      }
      this.ready = false;
      const done = () => {
        if (this.message === message) {
          this.ready = true;
        }
      };
      oembed.load(urls, { consent: true, silent: true }).then(done, (error) => {
        log.warn("RichTextOutput: could not load oembed previews, rendering plain links", error);
        done();
      });
    }
  }
};
const _hoisted_1 = { key: 0 };
const _hoisted_2 = ["data-context-id"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _directive_additions = resolveDirective("additions");
  return $props.message && $data.ready ? withDirectives((openBlock(), createElementBlock("div", _hoisted_1, [
    (openBlock(), createElementBlock("div", mergeProps({ key: $props.message }, $data.ENVELOPE_ATTRS, { "data-context-id": $props.contextId }), toDisplayString($props.message), 17, _hoisted_2))
  ])), [
    [_directive_additions]
  ]) : createCommentVNode("v-if", true);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": [], "uses": [] };
export {
  __hhComponent as default
};
//# sourceMappingURL=RichTextOutput-CTwOPjFE.js.map
