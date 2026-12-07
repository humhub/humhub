/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from like/vue/ via `grunt build-vue --module=like`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { apiUrl, client, announce, log, i18n, getConfig, register } from "@humhub/vue";
import { resolveComponent, openBlock, createElementBlock, Fragment, createElementVNode, createTextVNode, toDisplayString, createCommentVNode, withKeys, withModifiers, normalizeClass, createVNode, withCtx, createBlock } from "vue";
const _export_sfc = (sfc, props) => {
  const target = sfc.__vccOpts || sfc;
  for (const [key, val] of props) {
    target[key] = val;
  }
  return target;
};
const _sfc_main = {
  props: {
    recordId: { type: Number, required: true },
    likeCount: { type: Number, default: null },
    currentUserLiked: { type: Boolean, default: null }
  },
  data() {
    return {
      liked: this.currentUserLiked,
      count: this.likeCount,
      busy: false,
      showUserList: false
    };
  },
  computed: {
    // Guests never get a liked state from the server (LikeLink always sends
    // `currentUserLiked: false` for them) — the like/unlike anchors and the
    // user-list link are member-only, so ready() must not wait on `liked`.
    ready() {
      return this.guest ? this.count !== null : this.liked !== null && this.count !== null;
    },
    guest() {
      return getConfig("user").isGuest === true;
    },
    loginUrl() {
      return getConfig("user").loginUrl;
    },
    likeLabel() {
      return i18n.t("LikeModule.base", "Like");
    },
    unlikeLabel() {
      return i18n.t("LikeModule.base", "Unlike");
    },
    userListUrl() {
      return apiUrl(`like/${this.recordId}/users`);
    },
    // Same message key the legacy HTML user-list action used for the modal title
    // (`Yii::t('LikeModule.base', "<strong>Users</strong> who like this")`) - kept
    // as trusted, translator-authored markup (rendered via v-html in the template,
    // same trust boundary the legacy `Modal::beginDialog(['title' => $title])` call
    // already had for this exact string - see `humhub\widgets\modal\Modal`'s "not
    // html encoded!" docblock on `$title`), not user input.
    userListTitle() {
      return i18n.t("LikeModule.base", "<strong>Users</strong> who like this");
    },
    // The count opens the list of the users: "Users who like this (2)" rather than "(2)"
    userListLinkLabel() {
      return this.userListTitle.replace(/<[^>]*>/g, "") + " (" + this.count + ")";
    },
    // The header close button's aria-label and the footer Close button's label
    closeLabel() {
      return i18n.t("base", "Close");
    }
  },
  created() {
    if (!this.ready) {
      this.load();
    }
  },
  methods: {
    // What a screen reader says after a toggle: the new state and the count, both shown away from
    // the focus (WCAG 4.1.3)
    stateMessage() {
      if (this.liked) {
        return i18n.t(
          "LikeModule.base",
          "{others,plural,=0{You like this.} =1{You and one other person like this.} other{You and # others like this.}}",
          { others: Math.max(this.count - 1, 0) }
        );
      }
      return i18n.t(
        "LikeModule.base",
        "{count,plural,=0{You no longer like this.} =1{You no longer like this. One person likes this.} other{You no longer like this. # people like this.}}",
        { count: this.count }
      );
    },
    load() {
      client.get(apiUrl(`like/${this.recordId}`)).then((response) => {
        this.liked = response.liked;
        this.count = response.total;
      }).catch((e) => {
        log.error(e, true);
        this.liked = false;
        this.count = 0;
      });
    },
    toggle() {
      if (this.busy) {
        return;
      }
      this.busy = true;
      const endpoint = apiUrl(`like/${this.recordId}`);
      const request = this.liked ? client.del(endpoint) : client.put(endpoint);
      request.then((response) => {
        this.liked = response.liked;
        this.count = response.total;
        this.busy = false;
        announce(this.stateMessage());
        if (this.liked) {
          jQuery(this.$el).trigger("humhub:like:liked");
        }
      }).catch((e) => {
        this.busy = false;
        log.error(e, true);
      });
    }
  }
};
const _hoisted_1 = {
  key: 0,
  class: "likeLinkContainer"
};
const _hoisted_2 = ["href"];
const _hoisted_3 = { class: "likeCount" };
const _hoisted_4 = ["aria-label"];
const _hoisted_5 = { class: "likeCount" };
const _hoisted_6 = ["id", "innerHTML"];
const _hoisted_7 = ["aria-label"];
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_UserList = resolveComponent("UserList");
  const _component_UiModal = resolveComponent("UiModal");
  return $options.ready ? (openBlock(), createElementBlock("span", _hoisted_1, [
    $options.guest ? (openBlock(), createElementBlock(
      Fragment,
      { key: 0 },
      [
        createElementVNode("a", {
          href: $options.loginUrl,
          "data-bs-target": "#globalModal"
        }, [
          _cache[7] || (_cache[7] = createElementVNode(
            "i",
            {
              class: "ti ti-thumb-up",
              "aria-hidden": "true"
            },
            null,
            -1
            /* CACHED */
          )),
          createTextVNode(
            toDisplayString($options.likeLabel),
            1
            /* TEXT */
          )
        ], 8, _hoisted_2),
        createCommentVNode("\n                The `{{ ' ' }}` interpolation is load-bearing, not decorative: legacy\n                `likeLink.php` had this as whitespace (a newline+indent) BETWEEN the anchor\n                and this span, which the browser collapses to a single rendered space. Vue's\n                template compiler (`whitespace: 'condense'`, the default) strips a purely\n                static whitespace-only text node containing a newline entirely rather than\n                collapsing it — an interpolation is not static text, so it survives condensing\n                and keeps rendering \"Like (2)\" instead of \"Like(2)\".\n            "),
        $data.count > 0 ? (openBlock(), createElementBlock(
          Fragment,
          { key: 0 },
          [
            _cache[8] || (_cache[8] = createTextVNode(
              toDisplayString(" "),
              -1
              /* CACHED */
            )),
            createElementVNode(
              "span",
              _hoisted_3,
              "(" + toDisplayString($data.count) + ")",
              1
              /* TEXT */
            )
          ],
          64
          /* STABLE_FRAGMENT */
        )) : createCommentVNode("v-if", true)
      ],
      64
      /* STABLE_FRAGMENT */
    )) : (openBlock(), createElementBlock(
      Fragment,
      { key: 1 },
      [
        createCommentVNode('\n                One element for both states: it keeps the keyboard focus when its text changes (WCAG\n                2.4.3). A button to the screen reader, which a link with `href="#"` would not be.\n            '),
        createElementVNode(
          "a",
          {
            href: "#",
            role: "button",
            class: normalizeClass([$data.liked ? "unlike" : "like", "likeAnchor"]),
            onClick: _cache[0] || (_cache[0] = withModifiers(($event) => $options.toggle(), ["prevent"])),
            onKeydown: _cache[1] || (_cache[1] = withKeys(withModifiers(($event) => $options.toggle(), ["prevent"]), ["space"]))
          },
          [
            createElementVNode(
              "i",
              {
                class: normalizeClass(["ti", $data.liked ? "ti-thumb-up-filled" : "ti-thumb-up"]),
                "aria-hidden": "true"
              },
              null,
              2
              /* CLASS */
            ),
            createTextVNode(
              toDisplayString($data.liked ? $options.unlikeLabel : $options.likeLabel),
              1
              /* TEXT */
            )
          ],
          34
          /* CLASS, NEED_HYDRATION */
        ),
        createCommentVNode(" See the guest branch's own comment above on the `{{ ' ' }}` interpolation. "),
        $data.count > 0 ? (openBlock(), createElementBlock(
          Fragment,
          { key: 0 },
          [
            _cache[9] || (_cache[9] = createTextVNode(
              toDisplayString(" "),
              -1
              /* CACHED */
            )),
            createElementVNode("a", {
              href: "#",
              "aria-label": $options.userListLinkLabel,
              "aria-haspopup": "dialog",
              onClick: _cache[2] || (_cache[2] = withModifiers(($event) => $data.showUserList = true, ["prevent"]))
            }, [
              createElementVNode(
                "span",
                _hoisted_5,
                "(" + toDisplayString($data.count) + ")",
                1
                /* TEXT */
              )
            ], 8, _hoisted_4)
          ],
          64
          /* STABLE_FRAGMENT */
        )) : createCommentVNode("v-if", true)
      ],
      64
      /* STABLE_FRAGMENT */
    )),
    createVNode(_component_UiModal, {
      show: $data.showUserList,
      "onUpdate:show": _cache[6] || (_cache[6] = ($event) => $data.showUserList = $event)
    }, {
      header: withCtx(({ titleId }) => [
        createElementVNode("h5", {
          class: "modal-title",
          id: titleId,
          innerHTML: $options.userListTitle
        }, null, 8, _hoisted_6),
        createElementVNode("button", {
          type: "button",
          class: "btn-close",
          "aria-label": $options.closeLabel,
          onClick: _cache[3] || (_cache[3] = ($event) => $data.showUserList = false)
        }, null, 8, _hoisted_7)
      ]),
      footer: withCtx(() => [
        createElementVNode(
          "button",
          {
            type: "button",
            class: "btn btn-light",
            onClick: _cache[5] || (_cache[5] = ($event) => $data.showUserList = false)
          },
          toDisplayString($options.closeLabel),
          1
          /* TEXT */
        )
      ]),
      default: withCtx(() => [
        $data.showUserList ? (openBlock(), createBlock(_component_UserList, {
          key: 0,
          url: $options.userListUrl,
          onUserClick: _cache[4] || (_cache[4] = ($event) => $data.showUserList = false)
        }, null, 8, ["url"])) : createCommentVNode("v-if", true)
      ]),
      _: 1
      /* STABLE */
    }, 8, ["show"])
  ])) : createCommentVNode("v-if", true);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["LikeModule.base", "base"], "uses": ["ui-modal", "user-list"] };
register("LikeButton", __hhComponent, { "module": "like" });
//# sourceMappingURL=humhub.like.vue.js.map
