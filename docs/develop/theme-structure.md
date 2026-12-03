# Theme Structure

A theme is a directory under `themes/` (or under a theme module's `themes/<id>/`). Only the files you actually want to override need to be present — everything else comes from the parent theme or core.

## Folder layout

```
themes/mytheme/
├── scss/
│   ├── variables.scss     # $baseTheme + variable overrides
│   ├── build.scss         # entry point, compiled on cache flush
│   ├── _theme.scss        # your own rules
│   ├── _mixins.scss       # optional: SCSS mixin overrides
│   └── _root.scss         # optional: CSS custom-property overrides
├── views/                 # optional: view overrides (see theme-views.md)
├── img/                   # optional: default images, logos
├── js/                    # optional: theme JavaScript
└── font/                  # optional: web fonts
```

Do not edit the bundled `HumHub` or `enterprise` themes directly — updates overwrite them. Create a separate folder and derive from one of them via `$baseTheme`.

## Parent theme

Set the parent at the top of `scss/variables.scss`:

```scss
$baseTheme: "HumHub";       // Community Edition
// $baseTheme: "enterprise"; // Enterprise Edition
```

With a parent set, the theme component loads variables, styles and views from the parent first, then applies your overrides on top. Unmodified view files do not need to exist in your theme — the parent's are used automatically.

Lookup order for any view:

1. Active theme
2. Parent theme (recursive)
3. Core view

## Variables

`variables.scss` carries the Sass variables that drive the colour palette, spacing, typography, etc. Copy individual variables from `protected/humhub/resources/scss/variables.scss` into your theme's `variables.scss` and adjust them. Core variables carry the `!default` flag, and the theme's `variables.scss` is imported before the core one, so the theme's value wins.

The colour variables are mirrored to CSS custom properties on `:root` (Bootstrap's `--bs-*` and HumHub's `--hh-*`, see [Design tokens](#design-tokens)), so prefer the CSS form (`var(--bs-body-color)`) in your rules — it cooperates with runtime theme switching (e.g. dark mode).

## Design tokens

The colours come in three levels (see [Design tokens](concept-design-tokens.md)):

| Level | What | Examples |
|---|---|---|
| Primitive | The Sass variables of `variables.scss`, set by a theme or the Appearance settings | `$accent`, `$body-bg`, `$hh-page-bg`, `$body-color-dark` |
| Semantic | CSS variables naming what a colour is for: Bootstrap's, and HumHub's where Bootstrap has none | `--bs-body-color`, `--bs-secondary-color`, `--bs-body-bg`, `--bs-border-color`, `--hh-page-bg` |
| Component | The variables of one component, referring to semantic tokens | `--bs-btn-hover-bg`, `$dropdown-link-hover-bg`, `$data-table-hover-bg` |

- A theme sets the primitives. A colour variable has the name of its token: `$body-bg` becomes `--bs-body-bg`, `$hh-page-bg` becomes `--hh-page-bg`. A `$hh-*` variable is HumHub's, any other one Bootstrap's.
- `--bs-body-bg` is the surface (panels, cards, dropdowns, fields), as in Bootstrap; the page behind is `--hh-page-bg`.
- A rule uses a semantic or component token, not a literal colour: a colour mode (`data-bs-theme="dark"`) redefines the semantic tokens only, and everything that refers to them follows. Stylelint rejects hex colours and `darken()`/`lighten()` in the core partials. A colour that is right in every mode (white on a coloured badge, a shadow) may stay literal.
- A shade of a token is a `color-mix()` of tokens: e.g. `color-mix(in srgb, var(--bs-emphasis-color) 5%, var(--bs-tertiary-bg))` is a little darker in the light mode and a little lighter in the dark one.
- The dark values are the `*-dark` Sass variables. A theme enables the dark mode by setting `data-bs-theme="dark"` on `<html>` (or on an element, for a part of the page).

Which token to use for what: [Colours](../ui/colours.md), also listing the replacements of the tokens deprecated in 1.20.

Variables are also accessible in PHP via the theme component, mainly useful in mail templates where CSS variables are not supported:

```php
Yii::$app->view->theme->variable('background-color-page');
```

## Build

SCSS is compiled to CSS on cache flush (*Administration → Settings → Flush Cache*). There is no separate build step for themes.

## Cascade layers

The styles of a page are in [cascade layers](https://developer.mozilla.org/en-US/docs/Web/CSS/@layer) (`humhub\helpers\ThemeHelper::CSS_LAYERS`), whose order the page declares before any stylesheet:

| Order | Content |
|---|---|
| `@layer core` | Bootstrap's components and helpers, and the core's `build.scss` (in the `theme.css`) |
| `@layer modules` | The stylesheets of the asset bundles that opt in (`cssOptions = ['layer' => 'modules']`) |
| `@layer theme` | The `build.scss` of the theme, parent theme first (in the `theme.css`) |
| not in a layer | Bootstrap's utilities, the core's `_utilities.scss` and `_vendor.scss`, the custom SCSS of *Administration → Appearance*, the CSS of third-party libraries, `<style>` blocks (`View::registerCss()`) and the module bundles that do not opt in |

A later layer wins against an earlier one whatever the specificity of the selectors, and CSS outside of any layer wins against all layers. So a rule of the theme overrides the core and the modules in the layer without copying their selector or adding `!important`, and such a module's rule overrides the core's:

```scss
// scss/build.scss of the theme: wins against `#topbar-first .nav > li > a` of the core
.topbar a {
    color: var(--bs-body-color);
}
```

- Bootstrap and the core share the `core` layer, so the specificity decides between them as before.
- **Module CSS.** An asset bundle puts its stylesheets into the `modules` layer with `public $cssOptions = ['layer' => 'modules'];` (or per file: `['css/x.css', 'layer' => 'modules']`): `humhub\components\View` imports them with `<style>@import url(…) layer(modules);</style>` instead of a `<link>` (a `<link>` cannot name a layer). This is opt-in in 1.20 and planned to become the default for module bundles in a later release line; a bundle without the option stays outside of the layers and wins against the theme. A stylesheet with options other than `media` (`integrity`, `crossorigin`, `id`, …) stays a `<link>`. The import is an inline `<style>`, so a Content Security Policy needs `'unsafe-inline'` in `style-src` or the nonce. Inline `<style>` blocks of a module are not in a layer; wrap them in `@layer modules { … }`.
- The CSS of third-party libraries (jQuery UI, PhotoSwipe, …) is not in a layer, it wins against the core, the modules in the layer and the theme. The core's rules for these libraries are in `_vendor.scss`, outside of the layers too. A module rule overriding such a library stays in a bundle without the layer, or in an unlayered `<style>`.
- The utilities (`.d-none`, `.mt-2`, …) stay outside of the layers and keep winning (`!important`).
- For `!important` the order of the layers is reversed: an `!important` of the core wins against an `!important` of a module, which wins against an `!important` of the theme, which wins against an `!important` outside of the layers (the utilities, the custom SCSS of the Appearance settings). Override such a declaration with an `!important` in an earlier layer, e.g. `@layer core { … }` against one of a module.
- The variables a core partial declares (e.g. `$data-table-gap` in `_data-table.scss`) can still be set in the theme's `variables.scss`, but a theme's `build.scss` can't read them: they are only defined within the `core` layer. The variables of the core's `variables.scss` and of Bootstrap, and the mixins of `_mixins.scss`, are available everywhere.

## Image sizes

The profile images and space images of the core (`user\widgets\Image`, `space\widgets\Image`, their Vue counterparts `UserImage`/`SpaceImage`, the profile header) set their size inline as `width: var(--hh-content-container-image-width, 32px); height: var(--hh-content-container-image-height, 32px)`. A theme changes the size by these variables, without `!important`; like every CSS variable they are inherited by the images inside:

```scss
// scss/build.scss of the theme: all profile and space images within a box of the theme
.my-theme-box {
    --hh-content-container-image-width: 48px;
    --hh-content-container-image-height: 48px;
}
```

The height limit of a richtext editor (`pluginOptions.maxHeight`) is the variable `--hh-richtext-max-height` in the same way, the height of an empty one with its menu `--hh-richtext-min-height` (6.25rem; 4.5em in the form for new content).

## Icons

Icons are [Tabler Icons](https://tabler.io/icons), rendered by `humhub\widgets\Icon` as `<i class="ti ti-<name>">`; a filled variant is `ti-<name>-filled`. Style them through `.ti` and `.ti-<name>`, and use a Tabler codepoint with `font-family: tabler-icons` (or `tabler-icons-filled`) for glyphs placed via `content`. The library-neutral size and utility classes `icon-sm`, `icon-lg`, `icon-2x` … `icon-10x`, `icon-fw`, `icon-pull-left`, `icon-pull-right` and `icon-spin` live in the core's `_icon.scss`.

## Suppressing default component imports

The core `build.scss` imports a number of optional partials (login, modals, …). Each can be suppressed by a flag in the theme's `variables.scss` — the theme's `build.scss` is imported after the core one, so a flag set there comes too late:

```scss
// scss/variables.scss
$prev-login: true;   // skip core's _login.scss
$prev-modal: true;   // skip core's _modal.scss
```

See the [`build.scss` source](https://github.com/humhub/humhub/blob/develop/protected/humhub/resources/scss/build.scss) for the full list of `$prev-*` flags.
