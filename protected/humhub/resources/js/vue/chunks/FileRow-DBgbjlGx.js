/*!
 * AUTO-GENERATED FILE — do not edit.
 * Compiled from protected/humhub/vue/ via `grunt build-vue --module=core`.
 * See docs/develop/ui-js-vuejs-build.md
 */
import { h as announce, i as i18n, b as client, j as apiUrl } from "./runtime-CIX9x5Lm.js";
import __hhComponent$1 from "./ProgressFrame-ibzmbfRZ.js";
import { reactive, resolveComponent, openBlock, createElementBlock, normalizeClass, createElementVNode, mergeProps, toDisplayString, createCommentVNode, createBlock, Fragment, renderList, createTextVNode } from "vue";
import { f as formatFileSize } from "./fileSize-Clm3OACe.js";
import { _ as _export_sfc } from "./_plugin-vue_export-helper-CKhjWNk8.js";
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
const NAME = /^(subtitles|captions)-([a-z]{2,3}(?:-[A-Za-z0-9]{2,8})*)\.vtt$/;
function parseSubtitleName(name) {
  const match = NAME.exec(String(name || ""));
  return match ? { kind: match[1], language: match[2] } : null;
}
function subtitleTracks(variants2) {
  return (Array.isArray(variants2) ? variants2 : []).flatMap((variant) => {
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
const state = reactive({ guid: null, playing: false, time: 0, duration: null, tracks: [], trackLanguage: null, cue: "" });
const failed = reactive({});
const rows = /* @__PURE__ */ new Map();
let playlist = [];
let audio = null;
let current = null;
let durationKnown = false;
let pendingAnnouncement = null;
const variants = /* @__PURE__ */ new Map();
let trackElements = /* @__PURE__ */ new Map();
const MEDIA_EVENTS = {
  play: syncPlaying,
  pause: syncPlaying,
  playing: onPlaying,
  timeupdate: () => {
    state.time = audio.currentTime;
  },
  durationchange: onDuration,
  loadedmetadata: onDuration,
  ended: playNext,
  error: onError
};
function syncPlaying() {
  state.playing = state.guid !== null && !audio.paused;
}
function onPlaying() {
  syncPlaying();
  if (pendingAnnouncement !== null) {
    announce(i18n.t("FileModule.base", "Now playing {fileName}", { fileName: pendingAnnouncement }));
    pendingAnnouncement = null;
  }
}
function onDuration() {
  if (!durationKnown && Number.isFinite(audio.duration)) {
    state.duration = audio.duration;
  }
}
function onError() {
  if (state.guid === null) {
    return;
  }
  failed[state.guid] = true;
  announce(i18n.t("FileModule.base", "{fileName} can't be played.", { fileName: current.fileName }));
  stop();
}
function onOtherPlay(event) {
  if (audio && event.target !== audio && !audio.paused) {
    audio.pause();
  }
}
function playNext() {
  const index = playlist.findIndex((file) => file.guid === state.guid);
  const next = index === -1 ? null : playlist.slice(index + 1).find((file) => !failed[file.guid]);
  if (!next) {
    stop();
    return;
  }
  play(audio, next);
  pendingAnnouncement = next.fileName;
}
function stop() {
  state.guid = null;
  current = null;
  pendingAnnouncement = null;
  durationKnown = false;
  clearTracks();
  if (audio) {
    audio.pause();
    audio.removeAttribute("src");
    audio.load();
  }
  state.playing = false;
  state.time = 0;
  state.duration = null;
}
function ensureAudio() {
  if (!audio) {
    audio = document.createElement("audio");
    audio.hidden = true;
    audio.preload = "none";
    document.body.appendChild(audio);
    Object.entries(MEDIA_EVENTS).forEach(([name, handler]) => audio.addEventListener(name, handler));
    document.addEventListener("play", onOtherPlay, true);
  }
  return audio;
}
function toggle(file, list = [file]) {
  if (failed[file.guid]) {
    return;
  }
  const element = ensureAudio();
  if (state.guid === file.guid) {
    if (element.paused) {
      start(element);
    } else {
      element.pause();
    }
    return;
  }
  playlist = list;
  play(element, file);
}
function play(element, file) {
  element.pause();
  load(element, file);
  state.guid = file.guid;
  current = file;
  pendingAnnouncement = null;
  state.time = 0;
  state.duration = file.duration || null;
  durationKnown = state.duration !== null;
  start(element);
}
function load(element, file) {
  clearTracks();
  element.src = file.url;
  addTracks(element, file);
}
function fetchVariants(file) {
  if (!variants.has(file.id)) {
    const request = client.get(apiUrl(`file/${file.id}/variants`)).then((response) => subtitleTracks(response && response.results)).catch(() => {
      variants.delete(file.id);
      return [];
    });
    variants.set(file.id, request);
  }
  return variants.get(file.id);
}
document.addEventListener("humhub:file:variants-changed", (event) => {
  const fileId = Number(event.detail?.fileId);
  variants.forEach((request, id) => Number(id) === fileId && variants.delete(id));
  if (audio && current && Number(current.id) === fileId) {
    clearTracks();
    addTracks(audio, current);
  }
});
const primaryLanguage = (language) => String(language || "").toLowerCase().split(/[-_]/)[0];
function preferredLanguage(tracks) {
  const page = primaryLanguage(document.documentElement.lang);
  return (tracks.find((track) => primaryLanguage(track.language) === page) ?? tracks[0])?.language ?? null;
}
function plainText(text) {
  const entities = { "&amp;": "&", "&lt;": "<", "&gt;": ">", "&nbsp;": " ", "&lrm;": "‎", "&rlm;": "‏" };
  return String(text ?? "").replace(/<[^>]*>/g, "").replace(/&(amp|lt|gt|nbsp|lrm|rlm);/g, (entity) => entities[entity]);
}
function updateCue(language, track) {
  if (state.trackLanguage !== language) {
    return;
  }
  state.cue = Array.from(track.activeCues || [], (cue) => plainText(cue.text)).join("\n");
}
function clearTracks() {
  trackElements.forEach((element) => element.remove());
  trackElements = /* @__PURE__ */ new Map();
  state.tracks = [];
  state.trackLanguage = null;
  state.cue = "";
}
function addTracks(element, file) {
  if (!file.id) {
    return;
  }
  fetchVariants(file).then((list) => {
    if (current !== file || trackElements.size > 0 || list.length === 0) {
      return;
    }
    const auto = document.documentElement.getAttribute("data-hh-subtitles") === "auto";
    list.forEach((variant) => {
      const track = document.createElement("track");
      track.kind = variant.kind === "captions" ? "captions" : "subtitles";
      track.srclang = variant.language;
      track.label = languageLabel(variant.language);
      track.src = variant.url;
      element.appendChild(track);
      track.track?.addEventListener("cuechange", () => updateCue(variant.language, track.track));
      trackElements.set(variant.language, track);
    });
    state.tracks = list.map(({ language, kind }) => ({ language, label: languageLabel(language), kind }));
    setTrack(auto ? preferredLanguage(list) : null);
  });
}
function start(element) {
  const promise = element.play();
  if (promise && typeof promise.catch === "function") {
    promise.catch(syncPlaying);
  }
}
function setTrack(language) {
  const shown = language !== null && trackElements.has(language) ? language : null;
  state.trackLanguage = shown;
  state.cue = "";
  trackElements.forEach((element, key) => {
    if (element.track) {
      element.track.mode = key === shown ? "hidden" : "disabled";
    }
  });
  if (shown !== null) {
    updateCue(shown, trackElements.get(shown).track || {});
  }
}
function seek(seconds) {
  if (!audio || state.guid === null) {
    return;
  }
  const max = state.duration ?? Infinity;
  const time = Math.min(Math.max(Number(seconds) || 0, 0), max);
  audio.currentTime = time;
  state.time = time;
}
function register(guid) {
  rows.set(guid, (rows.get(guid) || 0) + 1);
}
function release(guid) {
  const count = (rows.get(guid) || 0) - 1;
  if (count > 0) {
    rows.set(guid, count);
    return;
  }
  rows.delete(guid);
  if (state.guid === guid) {
    stop();
  }
}
function isFailed(guid) {
  return failed[guid] === true;
}
const SEEK_STEP = 5;
function escapeHtml(value) {
  return String(value ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
}
const _sfc_main = {
  name: "FileRow",
  components: { ProgressFrame: __hhComponent$1 },
  props: {
    file: { type: Object, required: true },
    action: { type: String, default: "download", validator: (value) => ["download", "remove"].includes(value) },
    progress: { type: Number, default: null },
    error: { type: String, default: null },
    busy: { type: Boolean, default: false },
    playable: { type: Boolean, default: false },
    playlist: { type: Array, default: null },
    popoverPlacement: { type: String, default: "right" },
    describable: { type: Boolean, default: false },
    altErrorId: { type: String, default: null }
  },
  emits: ["remove", "current", "describe"],
  watch: {
    current(value) {
      if (value) {
        this.$emit("current");
      } else {
        this.keepFocus();
      }
    },
    failed(value) {
      if (value) {
        this.keepFocus();
      }
    },
    // The tooltip of Bootstrap reads its title once, so a created one is told the new label
    playLabel(label) {
      globalThis.bootstrap?.Tooltip?.getInstance(this.$refs.play)?.setContent({ ".tooltip-inner": label });
    },
    describeLabel(label) {
      globalThis.bootstrap?.Tooltip?.getInstance(this.$refs.describe)?.setContent({ ".tooltip-inner": label });
    },
    playable(value) {
      if (value) {
        register(this.file.guid);
        this.registeredGuid = this.file.guid;
      } else {
        this.unregister();
      }
    }
  },
  data() {
    return { lastLanguage: null };
  },
  mounted() {
    if (this.playable) {
      register(this.file.guid);
      this.registeredGuid = this.file.guid;
    }
  },
  beforeUnmount() {
    this.unregister();
  },
  computed: {
    // The file is the track of the shared player, playing or paused
    current() {
      return this.playable && state.guid === this.file.guid;
    },
    playing() {
      return this.current && state.playing;
    },
    // The subtitles of the current file
    tracks() {
      return this.current ? state.tracks : [];
    },
    hasTracks() {
      return this.tracks.length > 0;
    },
    captionsOn() {
      return state.trackLanguage !== null;
    },
    cue() {
      return state.cue;
    },
    // What the select shows while the captions are off: the one a toggle would turn on
    selectedLanguage() {
      return state.trackLanguage ?? this.lastLanguage ?? preferredLanguage(this.tracks);
    },
    // A fixed name: `aria-pressed` tells whether they are on
    captionsLabel() {
      return i18n.t("FileModule.base", "Subtitles");
    },
    trackLabel() {
      return i18n.t("FileModule.base", "Subtitle language");
    },
    failed() {
      return this.playable && isFailed(this.file.guid);
    },
    canPlay() {
      return this.playable && this.linked && !this.failed;
    },
    time() {
      return state.time;
    },
    // The server's value first: it read the whole file, a browser only estimates the length of an MP3 with a
    // variable bitrate and no header
    duration() {
      return this.file.duration || state.duration || null;
    },
    meta() {
      if (this.current) {
        const duration2 = formatDuration(this.duration);
        return duration2 ? `${formatDuration(this.time)} / ${duration2}` : formatDuration(this.time);
      }
      const duration = formatDuration(this.file.duration);
      return duration ? `${duration} · ${this.size}` : this.size;
    },
    playLabel() {
      return this.playing ? i18n.t("FileModule.base", "Pause {fileName}", { fileName: this.file.fileName }) : i18n.t("FileModule.base", "Play {fileName}", { fileName: this.file.fileName });
    },
    failedLabel() {
      return i18n.t("FileModule.base", "This file can't be played.");
    },
    seekLabel() {
      return i18n.t("FileModule.base", "Position in {fileName}", { fileName: this.file.fileName });
    },
    seekValueText() {
      const time = formatDuration(this.time);
      const duration = formatDuration(this.duration);
      return duration ? i18n.t("FileModule.base", "{time} of {duration}", { time, duration }) : time;
    },
    invalid() {
      return Boolean(this.error);
    },
    uploading() {
      return this.progress !== null && !this.invalid;
    },
    // Sent, the server's answer is outstanding
    processing() {
      return this.uploading && this.progress >= 100;
    },
    // A file being uploaded, refused or not uploaded yet has nothing to link to
    linked() {
      return !this.uploading && !this.invalid && Boolean(this.file.viewUrl || this.file.url);
    },
    // Head and tail, so the head can be cut off and the extension stays
    name() {
      const fileName = String(this.file.fileName || "");
      const dot = fileName.lastIndexOf(".");
      return dot > 0 ? { head: fileName.slice(0, dot), tail: fileName.slice(dot) } : { head: fileName, tail: "" };
    },
    size() {
      return formatFileSize(this.file.size);
    },
    downloadLabel() {
      return i18n.t("FileModule.base", "Download {fileName}", { fileName: this.file.fileName });
    },
    canDescribe() {
      return this.describable && this.linked && Boolean(this.file.id) && String(this.file.mimeType || "").startsWith("image/");
    },
    described() {
      return Boolean(this.file.altText);
    },
    altLabel() {
      return i18n.t("FileModule.base", "ALT");
    },
    describeLabel() {
      return this.described ? i18n.t("FileModule.base", "Edit the image description of {fileName}", { fileName: this.file.fileName }) : i18n.t("FileModule.base", "Add an image description to {fileName}", { fileName: this.file.fileName });
    },
    removeLabel() {
      return i18n.t("base", "Remove {label}", { label: this.file.fileName });
    },
    uploadingLabel() {
      return this.processing ? i18n.t("FileModule.base", "Processing {fileName}", { fileName: this.file.fileName }) : i18n.t("FileModule.base", "Uploading {fileName}", { fileName: this.file.fileName });
    },
    // What the mobile app reads off a download link (FileDownload::getFileDataAttributes())
    downloadAttributes() {
      return {
        "data-pjax-prevent": "",
        "data-file-download": "",
        "data-file-url": this.file.downloadUrl || this.file.url,
        "data-file-name": this.file.fileName,
        "data-file-mime": this.file.mimeType
      };
    },
    // The thumbnail popover, initialized by the core `popover` addition (selector `.po`)
    popoverAttributes() {
      if (!this.file.previewUrl || !this.popoverPlacement) {
        return {};
      }
      return {
        class: "po",
        "data-bs-toggle": "popover",
        "data-bs-trigger": "hover",
        "data-bs-placement": this.popoverPlacement,
        "data-bs-container": "body",
        "data-bs-delay": "100",
        "data-bs-html": "true",
        "data-bs-content": `<img alt="${escapeHtml(this.file.altText || this.file.fileName)}" src="${escapeHtml(this.file.previewUrl)}" />`
      };
    }
  },
  methods: {
    unregister() {
      if (this.registeredGuid) {
        release(this.registeredGuid);
        this.registeredGuid = null;
      }
    },
    // The seek line and the play button go away on their own (the track ends, the file fails): when one holds the
    // focus, it moves on to the play button, or to the name link when the file can't be played. Watchers run before
    // the update of the DOM, so the focus is still where it was.
    keepFocus() {
      const active = document.activeElement;
      const lost = ["seek", "play", "captions", "track"].some((ref) => this.$refs[ref] && active === this.$refs[ref]);
      if (!lost) {
        return;
      }
      this.$nextTick(() => {
        const target = this.failed ? "a.file-row-name" : ".file-row-play";
        this.$el.querySelector(target)?.focus();
      });
    },
    onPlay() {
      toggle(this.file, this.playlist || [this.file]);
    },
    onCaptions() {
      if (this.captionsOn) {
        this.lastLanguage = state.trackLanguage;
        setTrack(null);
      } else {
        setTrack(this.selectedLanguage);
      }
    },
    onTrack(event) {
      this.lastLanguage = event.target.value;
      setTrack(event.target.value);
    },
    onSeek(event) {
      seek(Number(event.target.value));
    },
    // Arrow keys step by seconds instead of the range's tiny native step (left and right swap in right-to-left layouts); Page keys, Home and End stay native
    onSeekKey(event) {
      const rtl = getComputedStyle(event.target).direction === "rtl";
      const direction = { ArrowLeft: rtl ? 1 : -1, ArrowRight: rtl ? -1 : 1, ArrowUp: 1, ArrowDown: -1 }[event.key];
      if (direction && !event.altKey && !event.ctrlKey && !event.metaKey) {
        event.preventDefault();
        seek(this.time + direction * SEEK_STEP);
      }
    },
    onRemove() {
      if (!this.busy) {
        this.$emit("remove");
      }
    }
  }
};
const _hoisted_1 = ["data-preview-guid"];
const _hoisted_2 = {
  key: 0,
  class: "file-row-name"
};
const _hoisted_3 = { class: "file-row-name-head" };
const _hoisted_4 = { class: "file-row-name-tail" };
const _hoisted_5 = ["href"];
const _hoisted_6 = { class: "file-row-name-head" };
const _hoisted_7 = { class: "file-row-name-tail" };
const _hoisted_8 = ["href"];
const _hoisted_9 = { class: "file-row-name-head" };
const _hoisted_10 = { class: "file-row-name-tail" };
const _hoisted_11 = { class: "file-row-meta" };
const _hoisted_12 = {
  key: 3,
  class: "invalid-feedback d-block"
};
const _hoisted_13 = {
  key: 4,
  class: "file-row-reason"
};
const _hoisted_14 = {
  key: 1,
  class: "file-row-subtitles"
};
const _hoisted_15 = ["aria-label", "value"];
const _hoisted_16 = ["value"];
const _hoisted_17 = ["aria-label", "aria-pressed", "data-bs-title"];
const _hoisted_18 = ["aria-label", "data-bs-title"];
const _hoisted_19 = ["aria-invalid", "aria-describedby", "data-bs-title"];
const _hoisted_20 = { class: "file-row-alt-label" };
const _hoisted_21 = {
  key: 0,
  class: "ti ti-check",
  "aria-hidden": "true"
};
const _hoisted_22 = { class: "visually-hidden" };
const _hoisted_23 = ["aria-label", "aria-disabled", "aria-busy", "data-bs-title"];
const _hoisted_24 = {
  key: 0,
  class: "spinner-border spinner-border-sm",
  "aria-hidden": "true"
};
const _hoisted_25 = {
  key: 1,
  class: "ti ti-trash",
  "aria-hidden": "true"
};
const _hoisted_26 = ["href", "aria-label", "data-bs-title"];
const _hoisted_27 = ["max", "value", "aria-label", "aria-valuetext"];
const _hoisted_28 = {
  key: 7,
  class: "file-row-caption"
};
function _sfc_render(_ctx, _cache, $props, $setup, $data, $options) {
  const _component_ProgressFrame = resolveComponent("ProgressFrame");
  return openBlock(), createElementBlock("div", {
    class: normalizeClass(["list-group-item file-row", {
      "is-uploading": $options.uploading,
      "is-processing": $options.processing,
      "is-invalid": $options.invalid,
      "is-current": $options.current,
      "is-failed": $options.failed,
      "has-subtitles": $options.hasTracks
    }]),
    role: "listitem",
    "data-preview-guid": $props.file.guid
  }, [
    createElementVNode(
      "i",
      {
        class: normalizeClass(["ti file-row-icon", "ti-" + ($props.file.icon || "file")]),
        "aria-hidden": "true"
      },
      null,
      2
      /* CLASS */
    ),
    createElementVNode(
      "span",
      mergeProps({ class: "file-row-text" }, $options.popoverAttributes),
      [
        !$options.linked ? (openBlock(), createElementBlock("span", _hoisted_2, [
          createElementVNode(
            "span",
            _hoisted_3,
            toDisplayString($options.name.head),
            1
            /* TEXT */
          ),
          createElementVNode(
            "span",
            _hoisted_4,
            toDisplayString($options.name.tail),
            1
            /* TEXT */
          )
        ])) : $props.file.viewUrl ? (openBlock(), createElementBlock("a", {
          key: 1,
          class: normalizeClass(["file-row-name", { highlight: !!$props.file.highlight }]),
          href: $props.file.viewUrl,
          "data-bs-target": "#globalModal"
        }, [
          createElementVNode(
            "span",
            _hoisted_6,
            toDisplayString($options.name.head),
            1
            /* TEXT */
          ),
          createElementVNode(
            "span",
            _hoisted_7,
            toDisplayString($options.name.tail),
            1
            /* TEXT */
          )
        ], 10, _hoisted_5)) : (openBlock(), createElementBlock("a", mergeProps({
          key: 2,
          class: ["file-row-name", { highlight: !!$props.file.highlight }],
          href: $props.file.url,
          target: "_blank",
          rel: "noopener"
        }, $options.downloadAttributes), [
          createElementVNode(
            "span",
            _hoisted_9,
            toDisplayString($options.name.head),
            1
            /* TEXT */
          ),
          createElementVNode(
            "span",
            _hoisted_10,
            toDisplayString($options.name.tail),
            1
            /* TEXT */
          )
        ], 16, _hoisted_8)),
        createElementVNode(
          "span",
          _hoisted_11,
          "(" + toDisplayString($options.meta) + ")",
          1
          /* TEXT */
        ),
        $options.invalid ? (openBlock(), createElementBlock(
          "span",
          _hoisted_12,
          toDisplayString($props.error),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true),
        $options.failed ? (openBlock(), createElementBlock(
          "span",
          _hoisted_13,
          toDisplayString($options.failedLabel),
          1
          /* TEXT */
        )) : createCommentVNode("v-if", true)
      ],
      16
      /* FULL_PROPS */
    ),
    $options.uploading ? (openBlock(), createBlock(_component_ProgressFrame, {
      key: 0,
      class: "file-row-progress",
      value: $props.progress,
      indeterminate: $options.processing,
      label: $options.uploadingLabel
    }, null, 8, ["value", "indeterminate", "label"])) : createCommentVNode("v-if", true),
    $options.hasTracks ? (openBlock(), createElementBlock("span", _hoisted_14, [
      $options.tracks.length > 1 ? (openBlock(), createElementBlock("select", {
        key: 0,
        ref: "track",
        class: "form-select form-select-sm file-row-track",
        "aria-label": $options.trackLabel,
        value: $options.selectedLanguage,
        onChange: _cache[0] || (_cache[0] = (...args) => $options.onTrack && $options.onTrack(...args))
      }, [
        (openBlock(true), createElementBlock(
          Fragment,
          null,
          renderList($options.tracks, (track) => {
            return openBlock(), createElementBlock("option", {
              key: track.language,
              value: track.language
            }, toDisplayString(track.label), 9, _hoisted_16);
          }),
          128
          /* KEYED_FRAGMENT */
        ))
      ], 40, _hoisted_15)) : createCommentVNode("v-if", true),
      createElementVNode("button", {
        ref: "captions",
        type: "button",
        class: "btn btn-ghost btn-sm btn-icon-only file-row-captions",
        "aria-label": $options.captionsLabel,
        "aria-pressed": $options.captionsOn ? "true" : "false",
        "data-bs-title": $options.captionsLabel,
        "data-bs-toggle": "tooltip",
        onClick: _cache[1] || (_cache[1] = (...args) => $options.onCaptions && $options.onCaptions(...args))
      }, [..._cache[7] || (_cache[7] = [
        createElementVNode(
          "i",
          {
            class: "ti ti-badge-cc",
            "aria-hidden": "true"
          },
          null,
          -1
          /* CACHED */
        )
      ])], 8, _hoisted_17)
    ])) : createCommentVNode("v-if", true),
    $options.canPlay ? (openBlock(), createElementBlock("button", {
      key: 2,
      ref: "play",
      type: "button",
      class: "btn btn-ghost btn-sm btn-icon-only file-row-play",
      "aria-label": $options.playLabel,
      "data-bs-title": $options.playLabel,
      "data-bs-toggle": "tooltip",
      onClick: _cache[2] || (_cache[2] = (...args) => $options.onPlay && $options.onPlay(...args))
    }, [
      createElementVNode(
        "i",
        {
          class: normalizeClass(["ti", $options.playing ? "ti-player-pause" : "ti-player-play"]),
          "aria-hidden": "true"
        },
        null,
        2
        /* CLASS */
      )
    ], 8, _hoisted_18)) : createCommentVNode("v-if", true),
    $options.canDescribe ? (openBlock(), createElementBlock("button", {
      key: 3,
      ref: "describe",
      type: "button",
      class: normalizeClass(["btn btn-ghost btn-sm file-row-alt", { "is-described": $options.described }]),
      "aria-invalid": $props.altErrorId ? "true" : null,
      "aria-describedby": $props.altErrorId || null,
      "data-bs-title": $options.describeLabel,
      "data-bs-toggle": "tooltip",
      onClick: _cache[3] || (_cache[3] = ($event) => _ctx.$emit("describe"))
    }, [
      createElementVNode(
        "span",
        _hoisted_20,
        toDisplayString($options.altLabel),
        1
        /* TEXT */
      ),
      $options.described ? (openBlock(), createElementBlock("i", _hoisted_21)) : createCommentVNode("v-if", true),
      _cache[8] || (_cache[8] = createTextVNode()),
      createElementVNode(
        "span",
        _hoisted_22,
        toDisplayString($options.describeLabel),
        1
        /* TEXT */
      )
    ], 10, _hoisted_19)) : createCommentVNode("v-if", true),
    $props.action === "remove" ? (openBlock(), createElementBlock("button", {
      key: 4,
      type: "button",
      class: "btn btn-ghost btn-ghost-danger btn-sm btn-icon-only file-row-action",
      "aria-label": $options.removeLabel,
      "aria-disabled": $props.busy ? "true" : null,
      "aria-busy": $props.busy ? "true" : null,
      "data-bs-title": $options.removeLabel,
      "data-bs-toggle": "tooltip",
      onClick: _cache[4] || (_cache[4] = (...args) => $options.onRemove && $options.onRemove(...args))
    }, [
      $props.busy ? (openBlock(), createElementBlock("span", _hoisted_24)) : (openBlock(), createElementBlock("i", _hoisted_25))
    ], 8, _hoisted_23)) : $options.linked ? (openBlock(), createElementBlock("a", mergeProps({
      key: 5,
      class: "btn btn-ghost btn-sm btn-icon-only file-row-action",
      href: $props.file.downloadUrl || $props.file.url
    }, $options.downloadAttributes, {
      "aria-label": $options.downloadLabel,
      "data-bs-title": $options.downloadLabel,
      "data-bs-toggle": "tooltip"
    }), [..._cache[9] || (_cache[9] = [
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
    ])], 16, _hoisted_26)) : createCommentVNode("v-if", true),
    $options.current ? (openBlock(), createElementBlock("input", {
      key: 6,
      ref: "seek",
      type: "range",
      class: "form-range file-row-seek",
      min: "0",
      max: $options.duration || 0,
      step: "any",
      value: $options.time,
      "aria-label": $options.seekLabel,
      "aria-valuetext": $options.seekValueText,
      onInput: _cache[5] || (_cache[5] = (...args) => $options.onSeek && $options.onSeek(...args)),
      onKeydown: _cache[6] || (_cache[6] = (...args) => $options.onSeekKey && $options.onSeekKey(...args))
    }, null, 40, _hoisted_27)) : createCommentVNode("v-if", true),
    $options.hasTracks && $options.captionsOn ? (openBlock(), createElementBlock(
      "div",
      _hoisted_28,
      toDisplayString($options.cue),
      1
      /* TEXT */
    )) : createCommentVNode("v-if", true)
  ], 10, _hoisted_1);
}
const __hhComponent = /* @__PURE__ */ _export_sfc(_sfc_main, [["render", _sfc_render]]);
__hhComponent.__hhMeta = { "i18n": ["FileModule.base", "base"], "uses": ["progress-frame"] };
export {
  __hhComponent as default
};
//# sourceMappingURL=FileRow-DBgbjlGx.js.map
