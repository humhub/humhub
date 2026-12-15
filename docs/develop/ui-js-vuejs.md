# Vue.js Integration

> **Status: implemented since 1.20** ([#8403](https://github.com/humhub/humhub/pull/8403)): the Vue runtime (`@humhub/vue`, native ES modules behind an import map: registry, overrides, mounting by custom elements, loading on first use), build tooling, the `VueComponent`/`VueWidget` PHP widgets, the core component set, extension slots and menu entries, the `HumHubForm` suite, and islands for the like link, the comment section, notifications, activities, the space chooser, membership and friendship buttons, attached files, the content context menu and the status bar — all fed by the platform's own HTTP API (`/api/v2`, see [HTTP API framework](concept-api.md)). Open work is listed in the [Roadmap](ui-js-vuejs-roadmap.md). This document defines the architecture for integrating Vue.js into HumHub as an island framework on top of the existing JavaScript layer ([overview](ui-js-overview.md)).

## Chapters

This document covers motivation, goals, constraints and the overall architecture — the conceptual anchor for the rest of the design, which is split into focused chapters:

- [Components](ui-js-vuejs-components.md) — authoring and using components: an [overview diagram](ui-js-vuejs-components.md#overview) of the component kit, module file layout, the core component set, the registry, mounting, the `VueComponent` PHP widget, and the composable bridge into existing platform services.
- [Build tooling](ui-js-vuejs-build.md) — `grunt build-vue`/`watch`/`no-minify`, the committed-artifact contract, development mode, and the vitest test infrastructure.
- [Extending islands](ui-js-vuejs-extensions.md) — extension slots, menu entries, server-described menu entries, module data served by a module's own endpoint, domain events, and migrating a legacy widget-stack extension.
- [Legacy interop](ui-js-vuejs-interop.md) — `v-additions`, `RichTextOutput`, the rich text editor, and other patterns for bridging into pre-existing jQuery widgets.
- [Form suite](ui-js-vuejs-forms.md) — `HumHubForm`, native field components, `SubmitButton`, the Yii-parity markup/naming convention, the error contract, and `RichTextField` as a legacy-citizen field.
- [Picker](ui-js-vuejs-picker.md) — `PickerField`, the picker and enhanced select replacing Select2 in PHP and Vue forms: the native `<select>` bridge, sources, image descriptions and the `BasePicker` family.
- [Roadmap](ui-js-vuejs-roadmap.md) — the open work in core.

## Motivation

HumHub renders its UI server-side through Yii views and widgets, with interactivity added by the jQuery-based `humhub.module` system. For rich, state-heavy components (comment sections, pickers, choosers) this model leads to complex imperative DOM code and server round-trips for every partial update.

The goal is to gradually replace server-side rendered interactive components with Vue.js components — starting with small leaves like the like button and growing into larger sections like comments — while keeping everything else exactly as it is.

## Goals and non-goals

**Goals**

- Individual Vue components ("islands") embedded in server-rendered pages — including nesting across module boundaries (e.g. a like button inside the comment section).
- Full integration with the existing platform: PJAX navigation, AJAX-injected content (modals, stream), `registerJsConfig`, the client i18n layer, asset bundles, themes.
- Extensible by modules: any module can ship its own components and hook into extension points of other modules' components.
- **No npm/node requirement for installing or running HumHub, and none for module developers who don't touch `.vue` files.** Compiled artifacts are committed to the repository; only developers actively editing Vue sources run a watcher.
- A shared Vue runtime loaded exactly once; a module's components loaded only when one of them is used, one file per module.

**Non-goals**

- No single-page application. There is no client-side router; navigation stays with Yii/PJAX.
- No Vue server-side rendering / hydration. Islands render client-side; initial data is embedded in the HTML so no extra requests are needed on page load.
- No replacement of the existing `humhub.module` system. Legacy JS and Vue islands coexist indefinitely and communicate over the existing event bus.

## Constraints

Two platform constraints shape the whole design:

1. **CSP without `unsafe-eval`.** HumHub's Content-Security-Policy forbids runtime code generation in all rule sets. Vue's runtime template compiler generates render code as strings and evaluates them at runtime, which the policy blocks — it is therefore unusable. Only the **runtime-only** build of Vue can ship, which means all templates must be compiled ahead of time — `.vue` single-file components (SFCs) require a compile step by definition. The question is not *whether* to build, only *where and when*.
2. **The production pipeline has no JS bundler.** `grunt build-assets` (`php yii asset`) concatenates and minifies finished JavaScript files; it cannot compile SFCs. Module developers today need zero npm tooling — a property worth preserving.

Consequence: **compiled artifacts are committed** (see [Build tooling](ui-js-vuejs-build.md#build-tooling)), exactly like the pre-built richtext editor is consumed today. They are native ES modules, published as they are: the browser resolves their imports through the page's import map, and the asset pipeline leaves them out of its concatenated bundles.

Import maps set the browser floor of the islands: Safari and iOS 16.4, Chrome and Android WebView 89, Firefox 108.

## Architecture overview

```
┌────────────────────────────────────────────────────────────┐
│ Server-rendered page (Yii views, widgets, themes)          │
│   <script type="importmap"> vue, @humhub/vue               │
│                                                            │
│   <like-button content-id="42"></like-button>   ← island   │
│   <comment-section ...>                          ← island   │
│      └─ <LikeButton> inside its Vue template               │
└────────────────────────────────────────────────────────────┘
             ▲ custom elements: mount when connected,
             │ unmount when gone
┌────────────────────────────────────────────────────────────┐
│ @humhub/vue — the runtime (protected/humhub/vue/runtime/)  │
│   registry · overrides · mounting · loader ·               │
│   bridges to client/i18n/modal/event/log                   │
│   also the legacy module humhub.modules.vue                │
└────────────────────────────────────────────────────────────┘
             ▲ register(), a module's bundle loaded on first use
┌────────────────────────────────────────────────────────────┐
│ Per-module artifacts (committed ES modules)                │
│   resources/js/humhub.<module>.vue.js, one per module      │
└────────────────────────────────────────────────────────────┘
             ▲ import 'vue'
┌────────────────────────────────────────────────────────────┐
│ Vue 3 runtime-only, ES module build (once per page)        │
└────────────────────────────────────────────────────────────┘
```

## Pilots and migration path

1. **`LikeButton`** — the minimal leaf. Proves registry, tag mounting, the `client`/`i18n` bridge, and the PJAX lifecycle end to end, in a component small enough to review in one sitting.
2. **Comment section** — the flagship, implemented. `humhub\modules\comment\widgets\Comments`
   renders a `<comment-section>` island (`CommentVueAsset`; the runtime loads the like module's
   bundle for the nested `<LikeButton>`) fed by the API's serialized comment window (`comment\serializers\CommentSerializer`) - no
   comment HTML is server-rendered anymore. It exercises every piece of the architecture
   this document describes: cross-module nesting (`<LikeButton>` inside `CommentEntry.vue`),
   list state (show-more both directions with real counts, one level of collapsed replies),
   the `events` bridge (live updates via
   `humhub:modules:comment:live:NewComment`), and a form. The form is built on the
   [`HumHubForm` suite](ui-js-vuejs-forms.md): the richtext editor as a `RichTextField`
   (the editor widget booted client-side, see
   [Form suite: rich text](ui-js-vuejs-forms.md#rich-text)) and attachments as an
   `UploadField`. `CommentLink` (the "Comment (n)" link/count
   badge in a wall entry) intentionally stays a plain PHP widget with a tiny
   `humhub.comment.js` bridge (`toggleComment` dispatches a DOM CustomEvent the island
   listens for) - islandizing it too is a possible future step, not required for the pattern
   to hold.

After the pilots, the working rule is: **new interactive UI is built in Vue; existing server-rendered widgets are migrated opportunistically** — the PHP widget API stays, its internals become an island. An island reads and writes through endpoints of the platform's HTTP API (`/api/v2`, next to the module that owns the data), and the widget inlines the first state the island needs so a page renders without an extra request.
