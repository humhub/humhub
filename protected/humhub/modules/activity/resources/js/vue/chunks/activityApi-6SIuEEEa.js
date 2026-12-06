/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from activity/vue/ via `grunt build-vue --module=activity`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { resolveComponent, openBlock, createElementBlock, createBlock, resolveDynamicComponent, withCtx, createElementVNode, mergeProps, createCommentVNode, toDisplayString } from "vue";
import { client, apiUrl } from "@humhub/vue";
const _export_sfc = (sfc, props) => {
  const target = sfc.__vccOpts || sfc;
  for (const [key, val] of props) {
    target[key] = val;
  }
  return target;
};
const _sfc_main = {
  props: {
    // Serialized activity (ActivitySerializer::activity()).
    activity: { type: Object, required: true },
    // Whether the space badge is rendered - false inside a container.
    showSpace: { type: Boolean, default: true }
  },
  computed: {
    absoluteTime() {
      return this.activity.createdAt ? new Date(this.activity.createdAt).toLocaleString() : "";
    }
  }
};
const _hoisted_1 = ["data-activity-id"];
const _hoisted_2 = { class: "d-flex activity-box-entry" };
const _hoisted_3 = { class: "flex-shrink-0 me-3 pt-1 img-profile-space" };
const _hoisted_4 = { class: "flex-grow-1 text-break" };
const _hoisted_5 = ["innerHTML"];
const _hoisted_6 = ["datetime", "title"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_UserImage = resolveComponent("UserImage");
  const _component_SpaceImage = resolveComponent("SpaceImage");
  return openBlock(), createElementBlock("div", {
    class: "activity-entry",
    "data-activity-id": $props.activity.id
  }, [
    (openBlock(), createBlock(resolveDynamicComponent($props.activity.url ? "a" : "div"), {
      href: $props.activity.url || null
    }, {
      default: withCtx(() => [
        createElementVNode("div", _hoisted_2, [
          createElementVNode("div", _hoisted_3, [
            $props.activity.user ? (openBlock(), createBlock(
              _component_UserImage,
              mergeProps({ key: 0 }, $props.activity.user, {
                width: 32,
                link: false
              }),
              null,
              16
              /* FULL_PROPS */
            )) : createCommentVNode("v-if", true),
            $props.showSpace && $props.activity.space ? (openBlock(), createBlock(
              _component_SpaceImage,
              mergeProps({ key: 1 }, $props.activity.space, {
                width: 20,
                link: false,
                class: "img-space"
              }),
              null,
              16
              /* FULL_PROPS */
            )) : createCommentVNode("v-if", true)
          ]),
          createElementVNode("div", _hoisted_4, [
            createCommentVNode(" eslint-disable-next-line vue/no-v-html -- server-rendered sentence, see docblock "),
            createElementVNode("span", {
              innerHTML: $props.activity.message
            }, null, 8, _hoisted_5),
            _cache[0] || (_cache[0] = createElementVNode(
              "br",
              null,
              null,
              -1
              /* CACHED */
            )),
            createElementVNode("time", {
              class: "tt time timeago",
              "data-ui-addition": "timeago",
              datetime: $props.activity.createdAt,
              title: $options.absoluteTime
            }, toDisplayString($options.absoluteTime), 9, _hoisted_6)
          ])
        ])
      ]),
      _: 1
      /* STABLE */
    }, 8, ["href"]))
  ], 8, _hoisted_1);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": [], "uses": ["space-image", "user-image"] };
const fetchActivities = ({ cursor = null, limit = null, containerId = null, contentId = null } = {}) => {
  const params = {};
  if (cursor) {
    params.cursor = cursor;
  }
  if (limit) {
    params.limit = limit;
  }
  if (containerId) {
    params.containerId = containerId;
  }
  if (contentId) {
    params.contentId = contentId;
  }
  return client.get(apiUrl("activity", params)).then(normalizePage);
};
const normalizePage = (response) => ({
  results: Array.isArray(response.results) ? response.results : [],
  nextCursor: response.nextCursor ?? null
});
export {
  _export_sfc as _,
  __hhComponent as a,
  fetchActivities as f
};
//# sourceMappingURL=activityApi-6SIuEEEa.js.map
