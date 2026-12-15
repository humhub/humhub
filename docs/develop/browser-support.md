# Browser support

HumHub runs in these browsers and newer, the browser floor:

| Browser | From |
|---|---|
| Chrome, Edge (also on Android) | 111 |
| Firefox (also on Android) | 121 |
| Safari (macOS and iOS) | 16.4 |
| Samsung Internet | 22 |
| Opera | 97 |

It follows from what the core uses, not from the libraries (Bootstrap 5 and Vue 3 support older browsers):

| Requirement | Chrome | Firefox | Safari | Below it |
|---|---|---|---|---|
| Import maps (Vue islands) | 89 | 108 | 16.4 | islands and status messages missing; a notice asks to update the browser |
| `color-mix()` | 111 | 113 | 16.2 | colours wrong |
| `:has()` | 105 | 121 | 15.4 | some styles wrong |

Administrators find it in the upgrade notes (`docs/admin/upgrade-v1.20.md`).

## One source: `browserslist`

The floor is the `browserslist` entry of `package.json`. What reads it:

- **The Vue build** (`vue.build.mjs`) builds the core's and every module's Vue code for it (esbuild targets).
- **Stylelint** (`npm run lint:scss`, the `Stylelint` workflow) with two rules: `plugin/no-unsupported-browser-features`
  checks the versions of the features it knows (caniuse data), `plugin/use-baseline` with `available: 2023` the
  features that became interoperable later (Baseline data), which the first one does not know.
- **ESLint** (`npm run lint:js`, the `JavaScript Tests` workflow, `eslint.config.mjs`): no ECMAScript beyond ES2023, the
  last edition the floor supports in full. Web APIs (DOM, `fetch`, …) are not checked: look a new one up on MDN or
  caniuse.

## Above the floor

A feature newer than the floor is used only as an enhancement: the page works and reads without it. `.stylelintrc.json`
lists what the rules accept:

- what they misread in SCSS: nesting, `@else`, `@function`, `shade-color()`;
- enhancements that just fall away in an older browser or do not apply on touch devices: `backdrop-filter`,
  `forced-color-adjust`, `line-clamp` (with its `-webkit-` form), `overscroll-behavior`, `resize`, `scrollbar-gutter`,
  `scrollbar-width`, `user-select`, `::selection`, cursors, autofill styles.

A single exception in the code carries a `stylelint-disable-next-line` (or `eslint-disable-next-line`) with its reason
on the line above.

## Raising the floor

1. The `browserslist` entry of `package.json`.
2. The ES edition of `eslint.config.mjs` (`flat/restrict-to-es<year>`) and the Baseline year in `.stylelintrc.json`.
3. Rebuild the Vue artifacts (`node vue.build.mjs --module all`); modules rebuild theirs (their `vue-build` workflow
   reports it).
4. The tables above, the upgrade notes of the release, and the browser check
   (`protected/humhub/resources/js/humhub.browser-check.js`) if what breaks the page changes.
