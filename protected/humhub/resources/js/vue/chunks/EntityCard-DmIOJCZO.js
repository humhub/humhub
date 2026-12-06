/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i as i18n } from "./runtime-CIX9x5Lm.js";
import { openBlock, createElementBlock, normalizeStyle, normalizeClass, renderSlot, Fragment, mergeProps, createElementVNode, createCommentVNode, renderList, toDisplayString, createTextVNode } from "vue";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
const _sfc_main = {
  name: "EntityCard",
  props: {
    title: { type: String, required: true },
    url: { type: String, default: null },
    external: { type: Boolean, default: false },
    subtitle: { type: String, default: null },
    cover: { type: String, default: "banner", validator: (value) => ["banner", "plain", "media", "none"].includes(value) },
    coverUrl: { type: String, default: null },
    imageUrl: { type: String, default: null },
    stats: { type: Array, default: () => [] },
    badgesClass: { type: [String, Array, Object], default: null },
    text: { type: String, default: null },
    tags: { type: Array, default: () => [] },
    maxTags: { type: Number, default: 5 },
    tagUrl: { type: String, default: null },
    // `@filter-tag="…"` of the host: a function prop (Vue 3 passes a listener as `onFilterTag`),
    // so the card knows whether its tags filter
    onFilterTag: { type: Function, default: null },
    actionsLoading: { type: Boolean, default: false }
  },
  emits: ["stat-click"],
  computed: {
    coverClass() {
      if (this.cover === "plain" || this.cover === "none") {
        return "entity-card-cover-plain";
      }
      return this.cover === "media" ? "entity-card-cover-media" : null;
    },
    coverStyle() {
      return this.coverUrl && (this.cover === "banner" || this.cover === "media") ? { backgroundImage: `url(${JSON.stringify(this.coverUrl)})` } : {};
    },
    linkTarget() {
      return this.external ? { target: "_blank", rel: "noopener" } : {};
    },
    visibleTags() {
      return this.tags.map((tag) => String(tag).trim()).filter((tag) => tag !== "").slice(0, this.maxTags);
    },
    tagMode() {
      if (this.onFilterTag) {
        return "filter";
      }
      return this.tagUrl ? "link" : null;
    }
  },
  methods: {
    tagLabel(tag) {
      return i18n.t("base", "Filter by {value}", { value: tag });
    },
    tagHref(tag) {
      return this.tagUrl.replace("{tag}", encodeURIComponent(tag));
    }
  }
};
const _hoisted_1 = { class: "card entity-card" };
const _hoisted_2 = ["href"];
const _hoisted_3 = ["src"];
const _hoisted_4 = ["src"];
const _hoisted_5 = {
  key: 0,
  class: "badge rounded-pill entity-card-pill"
};
const _hoisted_6 = ["data-bs-title", "aria-label", "onClick"];
const _hoisted_7 = ["data-bs-title"];
const _hoisted_8 = { "aria-hidden": "true" };
const _hoisted_9 = { class: "visually-hidden" };
const _hoisted_10 = { class: "entity-card-header" };
const _hoisted_11 = ["href"];
const _hoisted_12 = {
  key: 1,
  class: "entity-card-title"
};
const _hoisted_13 = {
  key: 2,
  class: "entity-card-subtitle"
};
const _hoisted_14 = { class: "entity-card-body" };
const _hoisted_15 = {
  key: 0,
  class: "entity-card-text"
};
const _hoisted_16 = {
  key: 0,
  class: "entity-card-tags"
};
const _hoisted_17 = ["data-bs-title", "aria-label", "onClick"];
const _hoisted_18 = ["href", "data-bs-title", "aria-label"];
const _hoisted_19 = {
  key: 2,
  class: "badge entity-card-tag"
};
const _hoisted_20 = {
  key: 1,
  class: "entity-card-footer"
};
const _hoisted_21 = {
  key: 0,
  type: "button",
  class: "btn btn-light entity-card-action entity-card-placeholder",
  disabled: "",
  "aria-hidden": "true",
  tabindex: "-1"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  return openBlock(), createElementBlock("article", _hoisted_1, [
    $props.cover !== "none" || _ctx.$slots.badges ? (openBlock(), createElementBlock(
      "div",
      {
        key: 0,
        class: normalizeClass(["entity-card-cover", $options.coverClass]),
        style: normalizeStyle($options.coverStyle)
      },
      [
        renderSlot(_ctx.$slots, "image", {}, () => [
          $props.imageUrl ? (openBlock(), createElementBlock(
            Fragment,
            { key: 0 },
            [
              $props.url ? (openBlock(), createElementBlock("a", mergeProps({
                key: 0,
                href: $props.url
              }, $options.linkTarget, {
                "aria-hidden": "true",
                tabindex: "-1"
              }), [
                createElementVNode("img", {
                  src: $props.imageUrl,
                  class: "entity-card-image",
                  width: "80",
                  height: "80",
                  alt: ""
                }, null, 8, _hoisted_3)
              ], 16, _hoisted_2)) : (openBlock(), createElementBlock("img", {
                key: 1,
                src: $props.imageUrl,
                class: "entity-card-image",
                width: "80",
                height: "80",
                alt: ""
              }, null, 8, _hoisted_4))
            ],
            64
            /* STABLE_FRAGMENT */
          )) : createCommentVNode("v-if", true)
        ]),
        $props.stats.length ? (openBlock(), createElementBlock("span", _hoisted_5, [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($props.stats, (stat) => {
              return openBlock(), createElementBlock(
                Fragment,
                {
                  key: stat.kind
                },
                [
                  stat.clickable ? (openBlock(), createElementBlock("button", {
                    key: 0,
                    type: "button",
                    class: normalizeClass(["entity-card-stat", `entity-card-stat-${stat.kind}`]),
                    "data-bs-toggle": "tooltip",
                    "data-bs-title": stat.label,
                    "aria-label": stat.label,
                    onClick: ($event) => _ctx.$emit("stat-click", stat.kind)
                  }, [
                    createElementVNode(
                      "i",
                      {
                        class: normalizeClass(["ti", stat.icon]),
                        "aria-hidden": "true"
                      },
                      null,
                      2
                      /* CLASS */
                    ),
                    createElementVNode(
                      "span",
                      null,
                      toDisplayString(stat.count),
                      1
                      /* TEXT */
                    )
                  ], 10, _hoisted_6)) : (openBlock(), createElementBlock("span", {
                    key: 1,
                    class: normalizeClass(["entity-card-stat", `entity-card-stat-${stat.kind}`]),
                    "data-bs-toggle": "tooltip",
                    "data-bs-title": stat.label
                  }, [
                    createElementVNode(
                      "i",
                      {
                        class: normalizeClass(["ti", stat.icon]),
                        "aria-hidden": "true"
                      },
                      null,
                      2
                      /* CLASS */
                    ),
                    createElementVNode(
                      "span",
                      _hoisted_8,
                      toDisplayString(stat.count),
                      1
                      /* TEXT */
                    ),
                    createElementVNode(
                      "span",
                      _hoisted_9,
                      toDisplayString(stat.label),
                      1
                      /* TEXT */
                    )
                  ], 10, _hoisted_7))
                ],
                64
                /* STABLE_FRAGMENT */
              );
            }),
            128
            /* KEYED_FRAGMENT */
          ))
        ])) : createCommentVNode("v-if", true),
        _ctx.$slots.badges ? (openBlock(), createElementBlock(
          "div",
          {
            key: 1,
            class: normalizeClass(["entity-card-badges", $props.badgesClass])
          },
          [
            renderSlot(_ctx.$slots, "badges")
          ],
          2
          /* CLASS */
        )) : createCommentVNode("v-if", true)
      ],
      6
      /* CLASS, STYLE */
    )) : createCommentVNode("v-if", true),
    createElementVNode("div", _hoisted_10, [
      $props.url ? (openBlock(), createElementBlock("a", mergeProps({
        key: 0,
        class: "entity-card-title",
        href: $props.url
      }, $options.linkTarget), [
        renderSlot(_ctx.$slots, "title", {}, () => [
          createTextVNode(
            toDisplayString($props.title),
            1
            /* TEXT */
          )
        ])
      ], 16, _hoisted_11)) : (openBlock(), createElementBlock("span", _hoisted_12, [
        renderSlot(_ctx.$slots, "title", {}, () => [
          createTextVNode(
            toDisplayString($props.title),
            1
            /* TEXT */
          )
        ])
      ])),
      $props.subtitle !== null ? (openBlock(), createElementBlock(
        "p",
        _hoisted_13,
        toDisplayString($props.subtitle),
        1
        /* TEXT */
      )) : createCommentVNode("v-if", true),
      renderSlot(_ctx.$slots, "subtitle")
    ]),
    createElementVNode("div", _hoisted_14, [
      renderSlot(_ctx.$slots, "default", {}, () => [
        $props.text ? (openBlock(), createElementBlock(
          "p",
          _hoisted_15,
          toDisplayString($props.text),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true)
      ])
    ]),
    renderSlot(_ctx.$slots, "tags", {}, () => [
      $options.visibleTags.length ? (openBlock(), createElementBlock("div", _hoisted_16, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.visibleTags, (tag) => {
            return openBlock(), createElementBlock(
              Fragment,
              { key: tag },
              [
                $options.tagMode === "filter" ? (openBlock(), createElementBlock("button", {
                  key: 0,
                  type: "button",
                  class: "badge entity-card-tag",
                  "data-bs-toggle": "tooltip",
                  "data-bs-title": $options.tagLabel(tag),
                  "aria-label": $options.tagLabel(tag),
                  onClick: ($event) => $props.onFilterTag(tag)
                }, toDisplayString(tag), 9, _hoisted_17)) : $options.tagMode === "link" ? (openBlock(), createElementBlock("a", {
                  key: 1,
                  class: "badge entity-card-tag",
                  href: $options.tagHref(tag),
                  "data-bs-toggle": "tooltip",
                  "data-bs-title": $options.tagLabel(tag),
                  "aria-label": $options.tagLabel(tag)
                }, toDisplayString(tag), 9, _hoisted_18)) : (openBlock(), createElementBlock(
                  "span",
                  _hoisted_19,
                  toDisplayString(tag),
                  1
                  /* TEXT */
                ))
              ],
              64
              /* STABLE_FRAGMENT */
            );
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ])) : createCommentVNode("v-if", true)
    ]),
    $props.actionsLoading || _ctx.$slots.actions ? (openBlock(), createElementBlock("div", _hoisted_20, [
      $props.actionsLoading ? (openBlock(), createElementBlock("button", _hoisted_21, " ")) : renderSlot(_ctx.$slots, "actions", {}, void 0, void 0, 1)
    ])) : createCommentVNode("v-if", true)
  ]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["base"], "uses": [] };
export {
  __hhComponent as default
};
//# sourceMappingURL=EntityCard-DmIOJCZO.js.map
