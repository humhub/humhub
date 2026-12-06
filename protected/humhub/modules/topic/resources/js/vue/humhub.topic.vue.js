/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from topic/vue/ via `grunt build-vue --module=topic`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { client, apiUrl, register, registerFilterType, registerPickerSource } from "@humhub/vue";
import { resolveComponent, openBlock, createBlock, withCtx, createElementVNode, createElementBlock, toDisplayString, createCommentVNode, normalizeStyle } from "vue";
const _export_sfc = (sfc, props) => {
  const target = sfc.__vccOpts || sfc;
  for (const [key, val] of props) {
    target[key] = val;
  }
  return target;
};
const _sfc_main = {
  name: "TopicFilterControl",
  props: {
    filter: { type: Object, required: true },
    modelValue: { type: [String, Number, Array], default: () => [] },
    inputId: { type: String, default: null }
  },
  emits: ["update:modelValue"],
  computed: {
    containerId() {
      return this.filter.props?.containerId ?? null;
    }
  },
  methods: {
    params(params) {
      return this.containerId === null ? params : { ...params, containerId: this.containerId };
    },
    search(q, pageSize) {
      return client.get(apiUrl("topic/picker", this.params({ q, pageSize }))).then((response) => response.results || []);
    },
    resolve(ids) {
      return client.get(apiUrl("topic/picker", { ids: ids.join(","), ...this.params({}), pageSize: ids.length })).then((response) => response.results || []);
    },
    itemLabel(topic) {
      return topic.name;
    },
    // A chip names a foreign container only in its tooltip: the chip stays short.
    itemTitle(topic) {
      return this.isForeign(topic) ? `${topic.name} (${topic.container.name})` : null;
    },
    // Without a colour the star keeps the neutral colour of its class.
    starStyle(topic) {
      return topic.color ? { color: topic.color } : null;
    },
    isForeign(topic) {
      return !!topic.container && String(topic.container.id) !== String(this.containerId);
    }
  }
};
const _hoisted_1 = {
  key: 0,
  class: "topic-filter-container"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_PickerFilterControl = resolveComponent("PickerFilterControl");
  return openBlock(), createBlock(_component_PickerFilterControl, {
    filter: $props.filter,
    "model-value": $props.modelValue,
    "input-id": $props.inputId,
    multiple: true,
    search: $options.search,
    resolve: $options.resolve,
    "item-label": $options.itemLabel,
    "item-title": $options.itemTitle,
    block: "topic-filter",
    "onUpdate:modelValue": _cache[0] || (_cache[0] = ($event) => _ctx.$emit("update:modelValue", $event))
  }, {
    option: withCtx(({ item }) => [
      createElementVNode(
        "i",
        {
          class: "ti ti-star topic-filter-star",
          style: normalizeStyle($options.starStyle(item)),
          "aria-hidden": "true"
        },
        null,
        4
        /* STYLE */
      )
    ]),
    "option-detail": withCtx(({ item }) => [
      $options.isForeign(item) ? (openBlock(), createElementBlock(
        "span",
        _hoisted_1,
        toDisplayString(item.container.name),
        1
        /* TEXT */
      )) : createCommentVNode("v-if", true)
    ]),
    chip: withCtx(() => [..._cache[1] || (_cache[1] = [
      createElementVNode(
        "i",
        {
          class: "ti ti-star topic-filter-star",
          "aria-hidden": "true"
        },
        null,
        -1
        /* CACHED */
      )
    ])]),
    _: 1
    /* STABLE */
  }, 8, ["filter", "model-value", "input-id", "search", "resolve", "item-label", "item-title"]);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": [], "uses": ["picker-filter-control"] };
const PAGE_SIZE = 20;
const topicPickerSource = ({ params }) => ({
  // A topic added in the picker shows the module icon, as a topic without colour.
  newImage: { type: "icon", name: params.icon || "star" },
  search(term) {
    if (term === "" && !params.containerId) {
      return Promise.resolve([]);
    }
    const query = { q: term, pageSize: PAGE_SIZE };
    if (params.containerId) {
      query.containerId = params.containerId;
    }
    return client.get(apiUrl("topic/picker", query)).then((response) => (response.results || []).map((topic) => ({
      id: String(topic.id),
      text: topic.name,
      image: topic.color ? { type: "color", color: topic.color } : { type: "icon", name: params.icon || "star" }
    })));
  }
});
Object.entries(/* @__PURE__ */ Object.assign({ "./TopicFilterControl.vue": __hhComponent })).forEach(([path, component]) => {
  register(path.slice("./".length, -".vue".length), component);
});
registerFilterType("topic", "TopicFilterControl");
registerPickerSource("topic", topicPickerSource);
//# sourceMappingURL=humhub.topic.vue.js.map
