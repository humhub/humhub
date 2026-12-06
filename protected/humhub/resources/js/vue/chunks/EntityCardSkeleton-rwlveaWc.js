/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { openBlock, createElementBlock, normalizeClass, createElementVNode, createCommentVNode, Fragment, renderList } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const _sfc_main = {
  name: "EntityCardSkeleton",
  props: {
    cover: { type: String, default: "banner", validator: (value) => ["banner", "plain", "media", "none"].includes(value) },
    subtitle: { type: Boolean, default: true },
    lines: { type: Number, default: 2 },
    showTags: { type: Boolean, default: false },
    icon: { type: Boolean, default: true }
  }
};
const _hoisted_1 = {
  class: "card entity-card entity-card-skeleton placeholder-glow",
  "aria-hidden": "true"
};
const _hoisted_2 = {
  key: 0,
  class: "entity-card-cover entity-card-cover-media placeholder"
};
const _hoisted_3 = { class: "entity-card-header" };
const _hoisted_4 = {
  key: 0,
  class: "placeholder entity-card-skeleton-subtitle"
};
const _hoisted_5 = { class: "entity-card-body" };
const _hoisted_6 = {
  key: 2,
  class: "entity-card-tags"
};
const _hoisted_7 = { class: "entity-card-footer" };
const _hoisted_8 = {
  key: 0,
  class: "placeholder entity-card-skeleton-icon"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("div", _hoisted_1, [
    $props.cover === "media" ? (openBlock(), createElementBlock("div", _hoisted_2)) : $props.cover !== "none" ? (openBlock(), createElementBlock(
      "div",
      {
        key: 1,
        class: normalizeClass(["entity-card-cover", { "entity-card-cover-plain": $props.cover === "plain" }])
      },
      [
        createElementVNode(
          "span",
          {
            class: normalizeClass(["placeholder", $props.cover === "plain" ? "entity-card-skeleton-image" : "entity-card-skeleton-avatar"])
          },
          null,
          2
          /* CLASS */
        )
      ],
      2
      /* CLASS */
    )) : createCommentVNode("v-if", true),
    createElementVNode("div", _hoisted_3, [
      _cache[0] || (_cache[0] = createElementVNode(
        "span",
        { class: "placeholder entity-card-skeleton-title" },
        null,
        -1
        /* CACHED */
      )),
      $props.subtitle ? (openBlock(), createElementBlock("span", _hoisted_4)) : createCommentVNode("v-if", true)
    ]),
    createElementVNode("div", _hoisted_5, [
      (openBlock(true), createElementBlock(
        Fragment,
        null,
        renderList($props.lines, (line) => {
          return openBlock(), createElementBlock(
            "span",
            {
              key: line,
              class: normalizeClass(["placeholder entity-card-skeleton-line", { "entity-card-skeleton-line-short": line === $props.lines }])
            },
            null,
            2
            /* CLASS */
          );
        }),
        128
        /* KEYED_FRAGMENT */
      ))
    ]),
    $props.showTags ? (openBlock(), createElementBlock("div", _hoisted_6, [
      (openBlock(), createElementBlock(
        Fragment,
        null,
        renderList(3, (tag) => {
          return createElementVNode("span", {
            key: tag,
            class: "placeholder entity-card-skeleton-tag"
          });
        }),
        64
        /* STABLE_FRAGMENT */
      ))
    ])) : createCommentVNode("v-if", true),
    createElementVNode("div", _hoisted_7, [
      _cache[1] || (_cache[1] = createElementVNode(
        "span",
        { class: "placeholder entity-card-skeleton-action" },
        null,
        -1
        /* CACHED */
      )),
      $props.icon ? (openBlock(), createElementBlock("span", _hoisted_8)) : createCommentVNode("v-if", true)
    ])
  ]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": [], "uses": [] };
export {
  __hhComponent as default
};
//# sourceMappingURL=EntityCardSkeleton-rwlveaWc.js.map
