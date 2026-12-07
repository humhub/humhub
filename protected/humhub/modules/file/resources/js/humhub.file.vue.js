/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from file/vue/ via `grunt build-vue --module=file`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { i18n, apiUrl, getConfig, client, log, modal, announce, register } from "@humhub/vue";
import { resolveDirective, openBlock, createElementBlock, Fragment, renderList, normalizeStyle, normalizeClass, withDirectives, createElementVNode, toDisplayString, createCommentVNode, resolveComponent, createVNode, createBlock, createTextVNode, mergeProps, withModifiers, vModelSelect, vModelText } from "vue";
function justify(ratios, { width, rowHeight, singleHeight, gap, maxRows }) {
  if (ratios.length === 0 || !(width > 0)) {
    return { rows: [], hidden: 0 };
  }
  const fit = (from, to) => {
    let sum = 0;
    for (let i = from; i <= to; i++) {
      sum += ratios[i];
    }
    return (width - gap * (to - from)) / sum;
  };
  const row = (from, to, height) => ({
    height,
    items: ratios.slice(from, to + 1).map((ratio, offset) => ({ index: from + offset, width: ratio * height }))
  });
  if (ratios.length === 1) {
    return { rows: [row(0, 0, Math.min(singleHeight, fit(0, 0)))], hidden: 0 };
  }
  const rows = [];
  let start = 0;
  let next = 0;
  while (next < ratios.length && rows.length < maxRows) {
    const height = fit(start, next);
    if (height > rowHeight) {
      next++;
      continue;
    }
    const without = next > start ? fit(start, next - 1) : Infinity;
    if (without - rowHeight < rowHeight - height) {
      rows.push(row(start, next - 1, without));
      start = next;
    } else {
      rows.push(row(start, next, height));
      start = ++next;
    }
  }
  if (start < next) {
    rows.push(row(start, next - 1, rowHeight));
  }
  const shown = rows.reduce((count, { items }) => count + items.length, 0);
  return { rows, hidden: ratios.length - shown };
}
const VIDEO_TYPES = {
  webm: "video/webm",
  mp4: "video/mp4",
  ogv: "video/ogg",
  mov: "video/quicktime"
};
const VIDEO_EXTENSIONS = Object.keys(VIDEO_TYPES);
const AUDIO_EXTENSIONS = ["mp3", "wav", "m4a", "aac", "flac"];
function extensionOf(file) {
  const name = String(file.fileName || "");
  const dot = name.lastIndexOf(".");
  return dot === -1 ? "" : name.slice(dot + 1).toLowerCase();
}
function formatDuration(seconds) {
  const total = Number(seconds);
  if (seconds === null || seconds === void 0 || !Number.isFinite(total) || total < 0) {
    return "";
  }
  const whole = Math.floor(total);
  const hours = Math.floor(whole / 3600);
  const minutes = Math.floor(whole % 3600 / 60);
  const secs = String(whole % 60).padStart(2, "0");
  return hours > 0 ? `${hours}:${String(minutes).padStart(2, "0")}:${secs}` : `${minutes}:${secs}`;
}
const _export_sfc = (sfc, props) => {
  const target = sfc.__vccOpts || sfc;
  for (const [key, val] of props) {
    target[key] = val;
  }
  return target;
};
const MAX_ROWS = 2;
const SIZES = { rowHeight: 12, singleHeight: 20, gap: 0.5, width: 36 };
const PREVIEW_SIZE = 400;
let observer = null;
let frame = 0;
const areas = /* @__PURE__ */ new WeakMap();
const changed = /* @__PURE__ */ new Set();
const rootFontSize = () => parseFloat(getComputedStyle(document.documentElement).fontSize) || 16;
function layoutChanged() {
  frame = 0;
  const rem = rootFontSize();
  changed.forEach((el) => {
    const area = areas.get(el);
    area.resize(area.width, rem);
  });
  changed.clear();
}
function resized(entries) {
  entries.forEach(({ target, contentRect }) => {
    const area = areas.get(target);
    const width = Math.round(contentRect.width);
    if (area && width > 0 && width !== area.width) {
      area.width = width;
      changed.add(target);
    }
  });
  if (changed.size > 0 && !frame) {
    frame = requestAnimationFrame(layoutChanged);
  }
}
function observe(el, width, resize) {
  if (typeof ResizeObserver === "undefined") {
    return;
  }
  observer ??= new ResizeObserver(resized);
  areas.set(el, { width, resize });
  observer.observe(el);
}
function unobserve(el) {
  observer?.unobserve(el);
  areas.delete(el);
  changed.delete(el);
}
const NEAR_VIEWPORT = "200px";
const VIDEO_FALLBACK_RATIO = 16 / 9;
const nearCallbacks = /* @__PURE__ */ new Map();
let nearObserver = null;
function whenNear(el, callback) {
  if (typeof IntersectionObserver === "undefined") {
    callback();
    return;
  }
  nearObserver ??= new IntersectionObserver(
    (entries) => entries.forEach(({ target, isIntersecting }) => {
      if (isIntersecting) {
        nearCallbacks.get(target)?.();
        unwatch(target);
      }
    }),
    { rootMargin: NEAR_VIEWPORT }
  );
  nearCallbacks.set(el, callback);
  nearObserver.observe(el);
}
function unwatch(el) {
  nearObserver?.unobserve(el);
  nearCallbacks.delete(el);
}
const hasSize = (file) => file.width > 0 && file.height > 0;
const _sfc_main$3 = {
  name: "AttachedMedia",
  props: {
    // The images and the videos, see AttachedFiles.vue
    media: { type: Array, required: true },
    // The record's group in the media viewer
    galleryId: { type: String, required: true }
  },
  directives: {
    // A video element is watched from its mount to its unmount: a tile that moves to another row gets a new element
    watchVideo: {
      mounted(el, { value, instance }) {
        instance.watchVideo(el, value);
      },
      beforeUnmount(el, { instance }) {
        instance.unwatchVideo(el);
      }
    }
  },
  data() {
    return { box: null, sizes: {}, active: {}, failed: {} };
  },
  computed: {
    layout() {
      const box = this.box || {
        width: SIZES.width * 16,
        rowHeight: SIZES.rowHeight * 16,
        singleHeight: SIZES.singleHeight * 16,
        gap: SIZES.gap * 16
      };
      return justify(this.media.map((file) => this.ratioOf(file)), { ...box, maxRows: MAX_ROWS });
    },
    shownCount() {
      return this.layout.rows.reduce((count, row) => count + row.items.length, 0);
    },
    hiddenMedia() {
      return this.media.slice(this.shownCount);
    }
  },
  created() {
    this.displayed = /* @__PURE__ */ new Set();
    this.videos = /* @__PURE__ */ new Set();
  },
  mounted() {
    const width = this.$el.clientWidth;
    if (width > 0) {
      this.measure(width, rootFontSize());
    }
    observe(this.$el, width, this.measure);
  },
  beforeUnmount() {
    unobserve(this.$el);
    this.videos.forEach((el) => unwatch(el));
    this.videos.clear();
  },
  methods: {
    // The width and the sizes of _file.scss (CSS variables in rem or px), in px
    measure(width, rem) {
      const style = getComputedStyle(this.$el);
      const size = (name, fallback) => {
        const value = style.getPropertyValue(name);
        const number = parseFloat(value);
        if (Number.isNaN(number)) {
          return fallback * rem;
        }
        return value.trim().endsWith("px") ? number : number * rem;
      };
      this.box = {
        width,
        rowHeight: size("--hh-attached-images-row-height", SIZES.rowHeight),
        singleHeight: size("--hh-attached-images-single-height", SIZES.singleHeight),
        gap: size("--hh-attached-images-gap", SIZES.gap)
      };
    },
    px(value) {
      return `${value}px`;
    },
    isVideo(file) {
      return !file.previewUrl;
    },
    videoType(file) {
      return VIDEO_TYPES[extensionOf(file)];
    },
    // The viewer adds the subtitles of a video to its player, see humhub.ui.gallery.js
    // A file the API knows (with an id) may have subtitles
    subtitlesUrl(file) {
      return this.isVideo(file) && file.id ? apiUrl(`file/${file.id}/variants`) : null;
    },
    ratioOf(file) {
      if (hasSize(file)) {
        return file.width / file.height;
      }
      return this.sizes[file.guid]?.ratio ?? (this.isVideo(file) ? VIDEO_FALLBACK_RATIO : 1);
    },
    // From the file, else what the tile measured
    durationText(file) {
      return formatDuration(file.duration ?? this.sizes[file.guid]?.duration);
    },
    measured(video, file) {
      const known = this.sizes[file.guid];
      const size = { ...known };
      if (video.videoWidth > 0 && video.videoHeight > 0) {
        size.ratio = video.videoWidth / video.videoHeight;
      }
      if (Number.isFinite(video.duration)) {
        size.duration = video.duration;
      }
      if (size.ratio !== known?.ratio || size.duration !== known?.duration) {
        this.sizes[file.guid] = size;
      }
    },
    // A video element mounted: loads the frame once the tile is near the viewport
    watchVideo(el, guid) {
      if (this.videos.has(el)) {
        return;
      }
      this.videos.add(el);
      whenNear(el, () => {
        this.active[guid] = true;
      });
    },
    unwatchVideo(el) {
      this.videos.delete(el);
      unwatch(el);
    },
    videoLabel(file) {
      const duration = this.durationText(file);
      const fileName = file.fileName;
      return duration ? i18n.t("FileModule.base", "{fileName}, video, {duration}", { fileName, duration }) : i18n.t("FileModule.base", "{fileName}, video", { fileName });
    },
    isMoreTile(index) {
      return this.layout.hidden > 0 && index === this.shownCount - 1;
    },
    // An image is named by its description for people who cannot see it, given by its author, else its file name
    altOf(file) {
      return file.altText || file.fileName;
    },
    moreLabel() {
      const fileName = this.altOf(this.media[this.shownCount - 1]);
      const count = this.layout.hidden;
      return this.hiddenMedia.every((file) => !this.isVideo(file)) ? i18n.t("FileModule.base", "{fileName}, {count,plural,=1{one more image} other{# more images}}", {
        fileName,
        count
      }) : i18n.t(
        "FileModule.base",
        "{fileName}, {count,plural,=1{one more image or video} other{# more images and videos}}",
        { fileName, count }
      );
    },
    // The preview fits into PREVIEW_SIZE², a larger tile (or a sharper screen) gets the display version and keeps
    // it while the area shrinks. An original that fits into the preview is the preview.
    source(file, width) {
      if (this.displayed.has(file.guid)) {
        return file.displayUrl;
      }
      const fits = hasSize(file) && file.width <= PREVIEW_SIZE && file.height <= PREVIEW_SIZE;
      if (!file.displayUrl || fits) {
        return file.previewUrl;
      }
      const previewWidth = Math.min(PREVIEW_SIZE, PREVIEW_SIZE * this.ratioOf(file));
      if (width * (window.devicePixelRatio || 1) <= previewWidth * 1.25) {
        return file.previewUrl;
      }
      if (this.box) {
        this.displayed.add(file.guid);
      }
      return file.displayUrl;
    }
  }
};
const _hoisted_1$3 = { class: "post-files-images" };
const _hoisted_2$3 = ["data-ui-gallery", "href", "data-ui-gallery-open-url", "data-ui-gallery-subtitles-url", "type", "title", "aria-label"];
const _hoisted_3$3 = ["src", "preload", "onLoadedmetadata", "onError"];
const _hoisted_4$3 = {
  key: 1,
  class: "ti ti-movie post-files-video-icon",
  "aria-hidden": "true"
};
const _hoisted_5$3 = {
  key: 0,
  class: "post-files-video-duration",
  "aria-hidden": "true"
};
const _hoisted_6$3 = {
  key: 3,
  class: "post-files-image-more",
  "aria-hidden": "true"
};
const _hoisted_7$3 = ["data-ui-gallery", "href", "data-ui-gallery-open-url", "data-ui-gallery-src", "title", "aria-label"];
const _hoisted_8$3 = ["src", "alt", "width", "height"];
const _hoisted_9$2 = {
  key: 0,
  class: "post-files-image-more",
  "aria-hidden": "true"
};
const _hoisted_10$2 = ["data-ui-gallery", "href", "data-ui-gallery-open-url", "data-ui-gallery-subtitles-url", "type", "data-ui-gallery-src", "data-ui-gallery-alt", "title"];
function _sfc_render$3(_ctx, _cache, $props, $setup, $data, $options) {
  const _directive_watch_video = resolveDirective("watch-video");
  return openBlock(), createElementBlock("div", _hoisted_1$3, [
    (openBlock(true), createElementBlock(
      Fragment,
      null,
      renderList($options.layout.rows, (row, rowIndex) => {
        return openBlock(), createElementBlock(
          "div",
          {
            key: rowIndex,
            class: "post-files-images-row",
            style: normalizeStyle({ height: $options.px(row.height) })
          },
          [
            (openBlock(true), createElementBlock(
              Fragment,
              null,
              renderList(row.items, (item) => {
                return openBlock(), createElementBlock(
                  Fragment,
                  {
                    key: $props.media[item.index].guid
                  },
                  [
                    $options.isVideo($props.media[item.index]) ? (openBlock(), createElementBlock("a", {
                      key: 0,
                      class: normalizeClass(["post-files-tile post-files-video", { "is-unplayable": $data.failed[$props.media[item.index].guid] }]),
                      style: normalizeStyle({ width: $options.px(item.width) }),
                      "data-ui-gallery": $props.galleryId,
                      href: $props.media[item.index].url,
                      "data-ui-gallery-open-url": $props.media[item.index].viewUrl || null,
                      "data-ui-gallery-subtitles-url": $options.subtitlesUrl($props.media[item.index]),
                      type: $options.videoType($props.media[item.index]),
                      title: $props.media[item.index].fileName,
                      "aria-label": $options.isMoreTile(item.index) ? $options.moreLabel() : $options.videoLabel($props.media[item.index])
                    }, [
                      !$data.failed[$props.media[item.index].guid] ? withDirectives((openBlock(), createElementBlock("video", {
                        key: 0,
                        src: $data.active[$props.media[item.index].guid] ? $props.media[item.index].url + "#t=0.001" : null,
                        preload: $data.active[$props.media[item.index].guid] ? "metadata" : null,
                        muted: "",
                        playsinline: "",
                        "aria-hidden": "true",
                        tabindex: "-1",
                        onLoadedmetadata: ($event) => $options.measured($event.target, $props.media[item.index]),
                        onError: ($event) => $data.failed[$props.media[item.index].guid] = true
                      }, null, 40, _hoisted_3$3)), [
                        [_directive_watch_video, $props.media[item.index].guid]
                      ]) : (openBlock(), createElementBlock("i", _hoisted_4$3)),
                      !$options.isMoreTile(item.index) && !$data.failed[$props.media[item.index].guid] ? (openBlock(), createElementBlock(
                        Fragment,
                        { key: 2 },
                        [
                          _cache[0] || (_cache[0] = createElementVNode(
                            "span",
                            {
                              class: "post-files-video-play",
                              "aria-hidden": "true"
                            },
                            [
                              createElementVNode("i", { class: "ti ti-player-play-filled" })
                            ],
                            -1
                            /* CACHED */
                          )),
                          $options.durationText($props.media[item.index]) ? (openBlock(), createElementBlock(
                            "span",
                            _hoisted_5$3,
                            toDisplayString($options.durationText($props.media[item.index])),
                            1
                            /* TEXT */
                          )) : createCommentVNode("v-if", true)
                        ],
                        64
                        /* STABLE_FRAGMENT */
                      )) : createCommentVNode("v-if", true),
                      $options.isMoreTile(item.index) ? (openBlock(), createElementBlock(
                        "span",
                        _hoisted_6$3,
                        "+" + toDisplayString($options.layout.hidden),
                        1
                        /* TEXT */
                      )) : createCommentVNode("v-if", true)
                    ], 14, _hoisted_2$3)) : (openBlock(), createElementBlock("a", {
                      key: 1,
                      class: "post-files-tile post-files-image",
                      style: normalizeStyle({ width: $options.px(item.width) }),
                      "data-ui-gallery": $props.galleryId,
                      href: $props.media[item.index].url,
                      "data-ui-gallery-open-url": $props.media[item.index].viewUrl || null,
                      "data-ui-gallery-src": $props.media[item.index].displayUrl || null,
                      title: $props.media[item.index].fileName,
                      "aria-label": $options.isMoreTile(item.index) ? $options.moreLabel() : null
                    }, [
                      createElementVNode("img", {
                        loading: "lazy",
                        decoding: "async",
                        src: $options.source($props.media[item.index], item.width),
                        alt: $options.altOf($props.media[item.index]),
                        width: Math.round(item.width),
                        height: Math.round(row.height)
                      }, null, 8, _hoisted_8$3),
                      $options.isMoreTile(item.index) ? (openBlock(), createElementBlock(
                        "span",
                        _hoisted_9$2,
                        "+" + toDisplayString($options.layout.hidden),
                        1
                        /* TEXT */
                      )) : createCommentVNode("v-if", true)
                    ], 12, _hoisted_7$3))
                  ],
                  64
                  /* STABLE_FRAGMENT */
                );
              }),
              128
              /* KEYED_FRAGMENT */
            ))
          ],
          4
          /* STYLE */
        );
      }),
      128
      /* KEYED_FRAGMENT */
    )),
    (openBlock(true), createElementBlock(
      Fragment,
      null,
      renderList($options.hiddenMedia, (file) => {
        return openBlock(), createElementBlock("a", {
          key: file.guid,
          hidden: "",
          "data-ui-gallery": $props.galleryId,
          href: file.url,
          "data-ui-gallery-open-url": file.viewUrl || null,
          "data-ui-gallery-subtitles-url": $options.subtitlesUrl(file),
          type: $options.isVideo(file) ? $options.videoType(file) : null,
          "data-ui-gallery-src": file.displayUrl || null,
          "data-ui-gallery-alt": $options.isVideo(file) ? null : $options.altOf(file),
          title: file.fileName
        }, toDisplayString(file.fileName), 9, _hoisted_10$2);
      }),
      128
      /* KEYED_FRAGMENT */
    ))
  ]);
}
const __hhComponent$3 = /* @__PURE__ */ _export_sfc(_sfc_main$3, [["render", _sfc_render$3]]);
__hhComponent$3.__hhMeta = { "i18n": ["FileModule.base"], "uses": [] };
const LIST_HEAD = 2;
const COLLAPSE_FROM = 4;
let uid = 0;
const _sfc_main$2 = {
  components: { AttachedMedia: __hhComponent$3 },
  props: {
    // File shapes, see the class docblock.
    files: { type: Array, required: true },
    // Scopes the media viewer's gallery to this record's media.
    galleryId: { type: String, required: true },
    // Render the media grid and the audio players at all (`ShowFiles::$preview`).
    preview: { type: Boolean, default: true },
    // Drop the images and videos from the list below - they are already tiles of the media grid. Audio files stay:
    // the list is where they play
    // (the `excludeMediaFilesPreview` setting of the file module).
    excludeMedia: { type: Boolean, default: false }
  },
  data() {
    return { expanded: false };
  },
  computed: {
    // The tiles of the media grid in the files' order: the images, and the videos the browser can play
    media() {
      return this.preview ? this.files.filter((file) => this.isImage(file) || this.isVideo(file)) : [];
    },
    // Without `excludeMedia` all files, otherwise those the grid doesn't render - a media file it has no tile
    // for (an AVI video) stays in the list, so does every audio file.
    listed() {
      if (!this.excludeMedia) {
        return this.files;
      }
      const rendered = new Set(this.media);
      return this.files.filter((file) => !rendered.has(file));
    },
    // The audio files of the list in its order: the next one plays when one ends
    playlist() {
      return this.preview ? this.listed.filter((file) => this.isAudio(file)) : [];
    },
    collapsible() {
      return this.listed.length >= COLLAPSE_FROM;
    },
    listedHead() {
      return this.collapsible ? this.listed.slice(0, LIST_HEAD) : this.listed;
    },
    listedTail() {
      return this.collapsible ? this.listed.slice(LIST_HEAD) : [];
    },
    // The list is what "Show all" controls: the wrapper around the hidden rows has no role, a reference to it
    // would be dropped
    listId() {
      return `attached-files-${this.uid}-list`;
    },
    countId() {
      return `attached-files-${this.uid}-count`;
    },
    countLabel() {
      const total = this.listed.length;
      if (this.expanded) {
        return i18n.t("FileModule.base", "{total,plural,one{# file} other{# files}}", { total });
      }
      return i18n.t("FileModule.base", "{shown} of {total,plural,one{# file} other{# files}}", {
        shown: LIST_HEAD,
        total
      });
    },
    showAllLabel() {
      return i18n.t("FileModule.base", "Show all");
    },
    showLessLabel() {
      return i18n.t("FileModule.base", "Show less");
    }
  },
  created() {
    this.uid = ++uid;
    this.expanded = this.listedTail.some((file) => file.highlight);
  },
  methods: {
    isImage(file) {
      return !!file.previewUrl;
    },
    // A video by its extension, but only without an image preview - an image preview always wins
    isVideo(file) {
      return !file.previewUrl && VIDEO_EXTENSIONS.includes(extensionOf(file));
    },
    isAudio(file) {
      return !file.previewUrl && AUDIO_EXTENSIONS.includes(extensionOf(file));
    },
    isPlayable(file) {
      return this.preview && this.isAudio(file);
    },
    // "Show all" hands the focus on to the first revealed row (docs/ui/keyboard.md, "Moving the focus"),
    // "Show less" keeps it on the button
    toggle() {
      const focused = document.activeElement === this.$refs.toggle;
      this.expanded = !this.expanded;
      if (this.expanded && focused) {
        this.$nextTick(() => this.$refs.more.querySelector(".file-row-name")?.focus());
      }
    }
  }
};
const _hoisted_1$2 = {
  key: 0,
  class: "post-files"
};
const _hoisted_2$2 = {
  key: 1,
  class: "list-group file-list"
};
const _hoisted_3$2 = ["id"];
const _hoisted_4$2 = ["inert"];
const _hoisted_5$2 = {
  class: "file-list-more-inner",
  role: "none"
};
const _hoisted_6$2 = {
  key: 0,
  class: "list-group-item file-row file-list-toggle"
};
const _hoisted_7$2 = ["id"];
const _hoisted_8$2 = ["aria-expanded", "aria-controls", "aria-describedby"];
function _sfc_render$2(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_AttachedMedia = resolveComponent("AttachedMedia");
  const _component_FileRow = resolveComponent("FileRow");
  const _directive_additions = resolveDirective("additions");
  return openBlock(), createElementBlock(
    Fragment,
    null,
    [
      $options.media.length ? (openBlock(), createElementBlock("div", _hoisted_1$2, [
        createVNode(_component_AttachedMedia, {
          media: $options.media,
          "gallery-id": $props.galleryId
        }, null, 8, ["media", "gallery-id"])
      ])) : createCommentVNode("v-if", true),
      $options.listed.length ? withDirectives((openBlock(), createElementBlock("div", _hoisted_2$2, [
        createElementVNode("div", {
          id: $options.collapsible ? $options.listId : null,
          class: "file-list-rows",
          role: "list"
        }, [
          (openBlock(true), createElementBlock(
            Fragment,
            null,
            renderList($options.listedHead, (file) => {
              return openBlock(), createBlock(_component_FileRow, {
                key: file.guid,
                file,
                playable: $options.isPlayable(file),
                playlist: $options.playlist
              }, null, 8, ["file", "playable", "playlist"]);
            }),
            128
            /* KEYED_FRAGMENT */
          )),
          $options.collapsible ? (openBlock(), createElementBlock("div", {
            key: 0,
            ref: "more",
            class: normalizeClass(["file-list-more", { show: $data.expanded }]),
            inert: !$data.expanded,
            role: "none"
          }, [
            createElementVNode("div", _hoisted_5$2, [
              (openBlock(true), createElementBlock(
                Fragment,
                null,
                renderList($options.listedTail, (file) => {
                  return openBlock(), createBlock(_component_FileRow, {
                    key: file.guid,
                    file,
                    playable: $options.isPlayable(file),
                    playlist: $options.playlist,
                    onCurrent: _cache[0] || (_cache[0] = ($event) => $data.expanded = true)
                  }, null, 8, ["file", "playable", "playlist"]);
                }),
                128
                /* KEYED_FRAGMENT */
              ))
            ])
          ], 10, _hoisted_4$2)) : createCommentVNode("v-if", true)
        ], 8, _hoisted_3$2),
        $options.collapsible ? (openBlock(), createElementBlock("div", _hoisted_6$2, [
          _cache[2] || (_cache[2] = createElementVNode(
            "i",
            {
              class: "ti ti-files file-row-icon",
              "aria-hidden": "true"
            },
            null,
            -1
            /* CACHED */
          )),
          createElementVNode("span", {
            id: $options.countId,
            class: "file-row-text"
          }, toDisplayString($options.countLabel), 9, _hoisted_7$2),
          createElementVNode("button", {
            ref: "toggle",
            type: "button",
            class: "btn btn-ghost btn-sm file-row-action",
            "aria-expanded": $data.expanded ? "true" : "false",
            "aria-controls": $options.listId,
            "aria-describedby": $options.countId,
            onClick: _cache[1] || (_cache[1] = (...args) => $options.toggle && $options.toggle(...args))
          }, [
            createTextVNode(
              toDisplayString($data.expanded ? $options.showLessLabel : $options.showAllLabel) + " ",
              1
              /* TEXT */
            ),
            createElementVNode(
              "i",
              {
                class: normalizeClass(["ti", $data.expanded ? "ti-chevron-up" : "ti-chevron-down"]),
                "aria-hidden": "true"
              },
              null,
              2
              /* CLASS */
            )
          ], 8, _hoisted_8$2)
        ])) : createCommentVNode("v-if", true)
      ])), [
        [_directive_additions]
      ]) : createCommentVNode("v-if", true)
    ],
    64
    /* STABLE_FRAGMENT */
  );
}
const __hhComponent$2 = /* @__PURE__ */ _export_sfc(_sfc_main$2, [["render", _sfc_render$2]]);
__hhComponent$2.__hhMeta = { "i18n": ["FileModule.base"], "uses": ["attached-media", "file-row"] };
const SIZE_UNITS = ["B", "KB", "MB", "GB", "TB"];
const _sfc_main$1 = {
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
const _hoisted_1$1 = { class: "file-versions" };
const _hoisted_2$1 = {
  key: 0,
  class: "text-center p-2"
};
const _hoisted_3$1 = {
  class: "visually-hidden",
  role: "status"
};
const _hoisted_4$1 = {
  key: 1,
  class: "text-danger m-0"
};
const _hoisted_5$1 = {
  key: 2,
  class: "list-group list-group-flush file-versions-list"
};
const _hoisted_6$1 = { class: "file-version-body" };
const _hoisted_7$1 = { class: "file-version-title" };
const _hoisted_8$1 = {
  key: 0,
  class: "badge"
};
const _hoisted_9$1 = { class: "file-version-meta" };
const _hoisted_10$1 = ["datetime"];
const _hoisted_11$1 = ["href", "aria-label", "title"];
function _sfc_render$1(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_UserImage = resolveComponent("UserImage");
  return openBlock(), createElementBlock("div", _hoisted_1$1, [
    $data.loading ? (openBlock(), createElementBlock("div", _hoisted_2$1, [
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
        _hoisted_3$1,
        toDisplayString($options.loadingLabel),
        1
        /* TEXT */
      )
    ])) : $data.failed ? (openBlock(), createElementBlock(
      "p",
      _hoisted_4$1,
      toDisplayString($options.errorLabel),
      1
      /* TEXT */
    )) : (openBlock(), createElementBlock("ol", _hoisted_5$1, [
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
            createElementVNode("div", _hoisted_6$1, [
              createElementVNode("div", _hoisted_7$1, [
                createTextVNode(
                  toDisplayString($options.titleOf(entry)) + " ",
                  1
                  /* TEXT */
                ),
                entry.current ? (openBlock(), createElementBlock(
                  "span",
                  _hoisted_8$1,
                  toDisplayString($options.currentLabel),
                  1
                  /* TEXT */
                )) : createCommentVNode("v-if", true)
              ]),
              createElementVNode("div", _hoisted_9$1, [
                createElementVNode("time", {
                  datetime: entry.createdAt
                }, toDisplayString($options.formatDate(entry.createdAt)), 9, _hoisted_10$1),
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
            ])], 8, _hoisted_11$1)
          ]);
        }),
        128
        /* KEYED_FRAGMENT */
      ))
    ]))
  ]);
}
const __hhComponent$1 = /* @__PURE__ */ _export_sfc(_sfc_main$1, [["render", _sfc_render$1]]);
__hhComponent$1.__hhMeta = { "i18n": ["FileModule.base", "base"], "uses": ["user-image"] };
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
register("AttachedFiles", __hhComponent$2, { "module": "file" });
register("FileVersions", __hhComponent$1, { "module": "file" });
register("SubtitleManager", __hhComponent, { "module": "file" });
//# sourceMappingURL=humhub.file.vue.js.map
