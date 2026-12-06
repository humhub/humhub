/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { u as getUploadHandlers, a as log, b as client, j as apiUrl } from "./runtime-CIX9x5Lm.js";
import { openBlock, createElementBlock, Fragment, renderList, createElementVNode, mergeProps, normalizeClass, createCommentVNode, createTextVNode, toDisplayString } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const decided = /* @__PURE__ */ new WeakMap();
function uploadHandlerFor(file) {
  if (!decided.has(file)) {
    decided.set(file, getUploadHandlers().find((handler) => {
      try {
        return handler.accepts(file);
      } catch (e) {
        log.error(e);
        return false;
      }
    }) || null);
  }
  return decided.get(file);
}
function uploadByHandler(file, onProgress, target) {
  const handler = uploadHandlerFor(file);
  if (!handler) {
    return null;
  }
  const controller = new AbortController();
  const promise = Promise.resolve().then(() => handler.upload(file, { onProgress: onProgress || (() => {
  }), signal: controller.signal, target })).then(
    (uploaded) => ({ results: uploaded && uploaded.guid ? [uploaded] : [], errors: [] }),
    (error) => ({ results: [], errors: [{ fileName: file.name, messages: [error && error.message].filter(Boolean) }] })
  );
  promise.abort = () => controller.abort();
  return promise;
}
function uploadByHandlers(files, target, post2) {
  const rest = files.filter((file) => !uploadHandlerFor(file));
  if (rest.length === files.length) {
    return null;
  }
  const answers = files.filter((file) => !rest.includes(file)).map((file) => uploadByHandler(file, null, target));
  return Promise.all(rest.length ? [post2(rest), ...answers] : answers).then((all) => ({
    results: all.flatMap((answer) => answer.results || []),
    errors: all.flatMap((answer) => answer.errors || [])
  }));
}
function uploadFiles(files, onProgress, target = "attachment") {
  return uploadByHandlers(files, target, (rest) => post(rest, onProgress)) || post(files, onProgress);
}
function uploadFile(file, onProgress, target = "attachment") {
  return uploadByHandler(file, onProgress, target) || post([file], onProgress);
}
function post(files, onProgress) {
  const formData = new FormData();
  files.forEach((file) => formData.append("files[]", file));
  return client.post(apiUrl("file"), {
    data: formData,
    // Hand the FormData to the browser untouched: jQuery must neither serialize it nor
    // set a Content-Type, or the multipart boundary is lost.
    processData: false,
    contentType: false,
    dataType: "json",
    // The only reason this goes through a custom xhr factory: upload progress is an
    // XHR-level event jQuery does not surface. Everything else (CSRF header prefilter,
    // Response wrapping, error handling) stays with the platform client.
    xhr: () => {
      const xhr = jQuery.ajaxSettings.xhr();
      if (onProgress && xhr.upload) {
        xhr.upload.addEventListener("progress", (event) => {
          if (event.lengthComputable && event.total > 0) {
            onProgress(Math.round(event.loaded / event.total * 100));
          }
        });
      }
      return xhr;
    }
  });
}
const _sfc_main = {
  props: {
    handlers: { type: Array, default: () => [] }
  }
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(true), createElementBlock(
    Fragment,
    null,
    renderList($props.handlers, (handler, index) => {
      return openBlock(), createElementBlock("li", { key: index }, [
        createElementVNode(
          "a",
          mergeProps({
            class: "dropdown-item",
            href: "#"
          }, { ref_for: true }, handler.attributes, { "data-action-process": "file-handler" }),
          [
            handler.icon ? (openBlock(), createElementBlock(
              "i",
              {
                key: 0,
                class: normalizeClass("dropdown-item-icon ti ti-" + handler.icon),
                "aria-hidden": "true"
              },
              null,
              2
              /* CLASS */
            )) : createCommentVNode("v-if", true),
            createTextVNode(
              toDisplayString(handler.label),
              1
              /* TEXT */
            )
          ],
          16
          /* FULL_PROPS */
        )
      ]);
    }),
    128
    /* KEYED_FRAGMENT */
  );
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": [], "uses": [] };
export {
  __hhComponent as _,
  uploadFile as a,
  uploadHandlerFor as b,
  uploadFiles as u
};
//# sourceMappingURL=FileHandlerItems-CAUlIMwD.js.map
