<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\helpers;

use Exception;
use humhub\components\Theme;
use humhub\modules\admin\models\forms\ThemeSettingsForm;
use League\Flysystem\FilesystemException;
use League\Uri\Uri;
use RuntimeException;
use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\Exception\SassException;
use ScssPhp\ScssPhp\OutputStyle;
use Yii;
use yii\base\InvalidConfigException;
use yii\helpers\ArrayHelper;

/**
 * ThemeHelper
 *
 * @since 1.3
 */
class ThemeHelper
{
    /**
     * Cascade layers, in this order: the theme wins against the modules and the core, a module against the core,
     * whatever the specificity of their selectors. Bootstrap and the core styles share the `core` layer of the
     * compiled `theme.css`, so specificity decides between them as before; the `theme` layer holds the theme's
     * `build.scss`. The `modules` layer holds the stylesheets of the asset bundles that opt in with
     * `cssOptions = ['layer' => 'modules']` ({@see \humhub\components\View::MODULES_CSS_LAYER}); the view declares
     * the order before any stylesheet. Outside of the layers, and therefore winning against them: the Bootstrap
     * utilities and the core's `_utilities.scss` and `_vendor.scss` (at the end of the `theme.css`), the custom SCSS
     * of the Design settings, the CSS of third-party libraries, and of the module bundles that do not opt in.
     *
     * Beware of `!important`, for which the order is reversed: an `!important` of the core wins against an
     * `!important` of a module, which wins against an `!important` of the theme.
     *
     * @since 1.20
     */
    public const CSS_LAYERS = ['core', 'modules', 'theme'];

    /**
     * The color variables renamed in 1.20, former name => new name. A theme that sets a former name sets the new
     * one, and reading a former name reads the new one (`Theme::variable()`). See `variables-deprecated.scss`.
     *
     * @since 1.20
     * @deprecated since 1.20, for the transition of themes and modules
     */
    public const DEPRECATED_VARIABLES = [
        'text-color-main' => 'body-color',
        'text-color-highlight' => 'body-emphasis-color',
        'text-color-secondary' => 'body-secondary-color',
        'text-color-soft2' => 'body-tertiary-color',
        'background-color-main' => 'body-bg',
        'background-color-secondary' => 'body-tertiary-bg',
        'background-color-page' => 'hh-page-bg',
        'background-color-highlight-soft' => 'hh-accent-bg-soft',
        'background3' => 'border-color',
        'text-color-main-dark' => 'body-color-dark',
        'text-color-highlight-dark' => 'body-emphasis-color-dark',
        'text-color-secondary-dark' => 'body-secondary-color-dark',
        'text-color-soft2-dark' => 'body-tertiary-color-dark',
        'background-color-main-dark' => 'body-bg-dark',
        'background-color-secondary-dark' => 'body-tertiary-bg-dark',
        'background-color-page-dark' => 'hh-page-bg-dark',
        'background-color-highlight-soft-dark' => 'hh-accent-bg-soft-dark',
        'background3-dark' => 'border-color-dark',
        'text-color-accent-contrast' => 'hh-accent-contrast',
        'text-color-primary-contrast' => 'hh-primary-contrast',
        'text-color-secondary-contrast' => 'hh-secondary-contrast',
        'text-color-info-contrast' => 'hh-info-contrast',
        'text-color-success-contrast' => 'hh-success-contrast',
        'text-color-warning-contrast' => 'hh-warning-contrast',
        'text-color-danger-contrast' => 'hh-danger-contrast',
        'text-color-light-contrast' => 'hh-light-contrast',
        'text-color-dark-contrast' => 'hh-dark-contrast',
    ];

    /**
     * The prefix of the cache key of the CSS compiled by {@see resolveVariables()}
     */
    private const RESOLVED_CSS_CACHE_PREFIX = 'theme-resolved-css-';

    /**
     * @var Theme[] loaded themes
     */
    protected static $_themes = null;

    /**
     * @var string[] the CSS compiled by {@see resolveVariables()} in this process, by a hash of what it compiled.
     * Compiling takes a second or more, which a long-running process (a queue worker, a test run) would otherwise
     * pay again after every {@see \humhub\services\ActiveThemeService::flush()}, e.g. when a module is enabled,
     * although nothing the variables come from has changed. Across processes the cache keeps it, see
     * {@see compileResolvedCss()}.
     */
    private static array $resolvedCss = [];

    /**
     * Returns an array of all available themes.
     *
     * @return Theme[] The themes
     */
    public static function getThemes()
    {
        if (static::$_themes !== null) {
            return static::$_themes;
        }

        // Keyed by name, first one wins: a leftover webroot `themes/HumHub` (#8102) must not
        // shadow the core theme wherever it is resolved by name, e.g. in the parent lookup.
        $themes = self::getThemesByPath(Yii::getAlias('@humhub/themes'))
            + self::getThemesByPath(Yii::getAlias('@themes'));

        // Collect themes provided by modules
        foreach (Yii::$app->getModules() as $id => $module) {
            if (is_array($module) || is_string($module)) {
                try {
                    $module = Yii::$app->getModule($id);
                } catch (Exception $ex) {
                    Yii::error(
                        'Could not load module to fetch themes! Module: ' . $id . ' Error: ' . $ex->getMessage(),
                        'ui',
                    );
                    continue;
                }
            }

            $moduleThemePath = $module->getBasePath() . DIRECTORY_SEPARATOR . 'themes';
            if (is_dir($moduleThemePath)) {
                $themes += self::getThemesByPath($moduleThemePath);
            }
        }

        static::$_themes = $themes;
        return $themes;
    }

    /**
     * Returns an array of Theme instances of a given directory
     *
     * @param string $path the theme directory
     * @param array $additionalOptions options for Theme instance
     * @return Theme[]
     */
    public static function getThemesByPath($path, $additionalOptions = [])
    {
        $themes = [];
        $path = realpath($path);
        foreach (scandir($path) as $file) {
            if ($file === '.' || $file === '..' || !is_dir($path . DIRECTORY_SEPARATOR . $file)) {
                continue;
            }

            $theme = static::getThemeByPath($path . DIRECTORY_SEPARATOR . $file, $additionalOptions);
            if ($theme !== null && ($theme->isActive() || !str_ends_with($theme->name, '.bs3.old'))) {
                $themes[$theme->name] = $theme;
            }
        }
        return $themes;
    }


    /**
     * Return a Theme instance by given path
     *
     * @param $path
     * @param array $options additional options for Theme instance
     * @return Theme|null
     */
    public static function getThemeByPath($path, $options = [])
    {
        try {
            /** @var Theme $theme */
            $theme = Yii::createObject(ArrayHelper::merge([
                'class' => Theme::class,
                'basePath' => $path,
                'name' => basename((string)$path),
            ], $options));
        } catch (InvalidConfigException $e) {
            Yii::error('Could not get theme by path "' . $path . '" - Error: ' . $e->getMessage());
            return null;
        }

        // A theme directory without its SCSS variables file is not a usable theme
        // (e.g. an empty `themes/HumHub` skeleton left behind by an update that moved
        // the theme into `protected/humhub`). Loading it would break the SCSS build and,
        // worse, shadow the real core theme in getThemes() since both share the name.
        if (!is_file(ScssHelper::getVariableFile($theme))) {
            Yii::warning('Ignoring invalid theme without SCSS variables file: ' . $path, 'ui');
            return null;
        }

        return $theme;
    }


    /**
     * Returns a Theme by given name
     *
     * @param string $name of the theme
     * @return Theme
     */
    public static function getThemeByName($name)
    {
        foreach (self::getThemes() as $theme) {
            if ($theme->name === $name) {
                return $theme;
            }
        }

        return null;
    }


    /**
     * @param Theme $theme
     * @param bool $includeCustomScss whether the variables of the Custom SCSS overwrite the ones of the theme files
     * @return array
     * @throws SassException if the custom SCSS doesn't compile, only when $includeCustomScss is true
     * @throws RuntimeException if the custom SCSS is malformed, only when $includeCustomScss is true -
     *                          reading without it is free of both, which is the point of the parameter
     */
    public static function getAllVariables(Theme $theme, bool $includeCustomScss = true): array
    {
        $treeThemes = static::getThemeTree($theme);

        // Get variables from theme files
        $coreVariables = ScssHelper::getVariables(Yii::getAlias('@humhub/resources/scss/variables.scss'));
        $variables = $coreVariables;
        foreach (array_reverse($treeThemes) as $treeTheme) {
            $variables = ArrayHelper::merge(
                $variables,
                static::renameDeprecatedVariables(ScssHelper::getVariables(ScssHelper::getVariableFile($treeTheme))),
            );
        }

        $customVariables = $customMaps = '';
        if ($includeCustomScss) {
            // Overwrite with the variables of the Custom SCSS (Administration → Appearance)
            [$customVariables, $customMaps, $otherCustomScss] = ScssHelper::extractVariablesAndMaps(
                Yii::$app->settings->get('themeCustomScss'),
            );
            $variables = ArrayHelper::merge(
                $variables,
                static::renameDeprecatedVariables(ScssHelper::parseVariables($customVariables)),
            );
        }

        return static::resolveVariables(
            ScssHelper::updateLinkedScssVariables($variables),
            $treeThemes,
            $customVariables,
            $customMaps,
            // What the core derives, also where a theme sets it: the core makes a text colour readable all the same
            array_keys(array_filter($coreVariables, fn($value) => static::isDerivedValue($value))),
        );
    }

    /**
     * Replaces the values that are derived from other variables (`darken($body-bg, 7%)`) by what they compile to
     * (`#ededed`), with the colours of Administration → Appearance → Theme, so PHP gets the colours the CSS has, e.g.
     * for the inline styles of an email. A colour comes as `#rrggbb`.
     *
     * Keeps the values as they are if the theme's SCSS doesn't compile. With a custom SCSS, which is the likely cause
     * then, it throws instead: the caller reads again without it (see `ThemeVariables::getAll()`).
     *
     * @param array $variables the variables as read from the SCSS files
     * @param Theme[] $treeThemes the theme and its parents, child first
     * @param string[] $derived names to resolve whatever their value, those the core derives
     * @throws SassException if the SCSS doesn't compile and a custom SCSS is involved
     * @since 1.20
     */
    protected static function resolveVariables(array $variables, array $treeThemes, string $customVariables, string $customMaps, array $derived = []): array
    {
        $names = array_unique(array_merge(
            array_keys(array_filter($variables, fn($value) => static::isDerivedValue($value))),
            array_values(array_intersect($derived, array_keys($variables))),
        ));
        if ($names === []) {
            return $variables;
        }

        $compiler = new Compiler();
        $scss = static::getVariablesScss($compiler, $treeThemes, $customVariables, $customMaps) . 'hh-variables {';
        foreach ($names as $name) {
            $scss .= '@if variable-exists("' . $name . '") and $' . $name . ' != null {'
                . '--' . $name . ': #{if(type-of($' . $name . ') == color and alpha($' . $name . ') == 1, '
                . 'ie-hex-str($' . $name . '), inspect($' . $name . '))};}';
        }
        $scss = str_replace('\\', '/', $scss . '}');

        // The SCSS imports the variables files of the themes, which may change while the process runs, unlike the
        // files of the core and of Bootstrap
        $key = $scss;
        foreach ($treeThemes as $treeTheme) {
            $variablesFile = ScssHelper::getVariableFile($treeTheme);
            $key .= PHP_EOL . $treeTheme->getBasePath() . ':' . (is_file($variablesFile) ? md5_file($variablesFile) : '');
        }
        $key = md5($key);

        if (!isset(self::$resolvedCss[$key])) {
            try {
                self::$resolvedCss[$key] = static::compileResolvedCss($compiler, $scss, $key);
            } catch (SassException $e) {
                if ($customVariables !== '' || $customMaps !== '') {
                    throw $e;
                }
                Yii::warning('Could not resolve the theme variables: ' . $e->getMessage(), 'ui');
                return $variables;
            }
        }
        $css = self::$resolvedCss[$key];

        preg_match_all('/--([\w-]+):\s*(.*?);/', $css, $matches, PREG_SET_ORDER);
        foreach ($matches as [, $name, $value]) {
            // `ie-hex-str()` is `#AARRGGBB`, the colours here are opaque
            $variables[$name] = preg_match('/^#FF([0-9A-F]{6})$/i', $value, $hex) ? '#' . strtolower($hex[1]) : $value;
        }

        return $variables;
    }

    /**
     * Compiles the SCSS of {@see resolveVariables()}, or returns what an earlier process compiled from it, unless a
     * file it imported has changed since. The theme state is rebuilt after every flush of the module cache, e.g. on
     * each visit of Administration → Modules, and compiling takes a second or more.
     *
     * @param string $key the hash of the SCSS and of the variables files of the themes
     * @throws SassException if the SCSS doesn't compile
     */
    private static function compileResolvedCss(Compiler $compiler, string $scss, string $key): string
    {
        $cached = Yii::$app->cache->get(self::RESOLVED_CSS_CACHE_PREFIX . $key);
        if (is_array($cached) && isset($cached['css'], $cached['files'])) {
            $unchanged = true;
            foreach ($cached['files'] as $file => $hash) {
                if (!is_file($file) || md5_file($file) !== $hash) {
                    $unchanged = false;
                    break;
                }
            }
            if ($unchanged) {
                return $cached['css'];
            }
        }

        $result = $compiler->compileString($scss);

        // Hashes rather than modification times: a file may change twice within a second
        $files = [];
        foreach ($result->getIncludedFiles() as $uri) {
            $uri = Uri::new($uri);
            $file = DIRECTORY_SEPARATOR === '\\' ? $uri->toWindowsPath() : $uri->toUnixPath();
            if ($file === null || !is_file($file)) {
                // Not to be checked later, so not to be kept
                return $result->getCss();
            }
            $files[$file] = md5_file($file);
        }
        Yii::$app->cache->set(self::RESOLVED_CSS_CACHE_PREFIX . $key, ['css' => $result->getCss(), 'files' => $files]);

        return $result->getCss();
    }

    /**
     * Whether a value is not a literal: a variable, a function (`darken(#fff, 7%)`), but not a `var()`
     */
    private static function isDerivedValue($value): bool
    {
        return preg_match('/[$(]/', (string)$value) && !str_starts_with(trim((string)$value), 'var(');
    }

    /**
     * Sets the new name of a color variable renamed in 1.20 that a theme sets by its former name, unless the theme
     * sets the new name too (see `variables-deprecated.scss`)
     *
     * @param array $variables the variables of one theme file, or of the custom SCSS
     * @return array
     * @since 1.20
     */
    protected static function renameDeprecatedVariables(array $variables): array
    {
        foreach (static::DEPRECATED_VARIABLES as $former => $new) {
            if (isset($variables[$former]) && !isset($variables[$new])) {
                $variables[$new] = $variables[$former];
            }
        }

        return $variables;
    }


    /**
     * Returns an array of all used themes
     *
     * @param Theme $theme
     * @param bool $includeBaseTheme should the given theme also included in the theme tree
     * @return Theme[] the parent themes
     */
    public static function getThemeTree(Theme $theme, $includeBaseTheme = true)
    {
        if (!$includeBaseTheme) {
            $theme = static::getThemeParent($theme);
            if ($theme === null) {
                return [];
            }
        }

        $parents = [];

        do {
            // check loop
            if (array_key_exists($theme->name, $parents)) {
                Yii::error('Theme parent loop detected: ' . $theme->name, 'ui');
                return $parents;
            }
            $parents[$theme->name] = $theme;
            $theme = static::getThemeParent($theme);
        } while ($theme !== null);

        return $parents;
    }

    /**
     * @param Theme $theme
     * @return Theme|null
     */
    public static function getThemeParent(Theme $theme)
    {
        $themes = static::getThemes();

        $baseTheme = ScssHelper::getVariable(
            ScssHelper::getVariableFile($theme),
            'baseTheme',
        );

        if ($baseTheme && isset($themes[$baseTheme]) && $baseTheme !== $theme->name) {
            return $themes[$baseTheme];
        }

        return null;
    }


    /**
     * @param Theme|null $theme
     * @return bool
     * @since 1.4
     */
    public static function isFluid(?Theme $theme = null)
    {
        if ($theme === null) {
            $theme = Yii::$app->view->theme;
        }

        return $theme->variable('isFluid') == 'true';
    }

    /**
     * Imports Bootstrap, the core and the theme stylesheets into the cascade layers of [[CSS_LAYERS]]
     *
     * @param string[] $themeBuildFiles the `build.scss` of each theme, parent theme first
     * @return string
     * @since 1.20
     */
    protected static function getLayersScss(array $themeBuildFiles): string
    {
        $bootstrapPath = Yii::getAlias('@vendor/twbs/bootstrap/scss');

        // Bootstrap's own entry file, split into the files without CSS output (functions, variables, mixins, the
        // utilities map), its components and helpers, and its utilities. The first are imported outside of the
        // layers: mixins and functions of an import nested in a block are only defined within that block.
        preg_match_all('/^@import "([^"]+)";/m', file_get_contents($bootstrapPath . '/bootstrap.scss'), $matches);
        $global = $components = $utilities = [];
        foreach ($matches[1] as $file) {
            $path = $bootstrapPath . '/' . $file;
            if ($file === 'mixins/banner') {
                continue;
            }
            if (in_array($file, ['functions', 'variables', 'variables-dark', 'maps', 'mixins', 'utilities'], true)) {
                $global[] = $path;
            } elseif ($file === 'utilities/api') {
                $utilities[] = $path;
            } else {
                $components[] = $path;
            }
        }
        $global[] = Yii::getAlias('@humhub/resources/scss/mixins');

        $layers = [
            'core' => [...$components, Yii::getAlias('@humhub/resources/scss/build')],
            'theme' => $themeBuildFiles,
        ];

        $scss = '@import "' . implode('", "', $global) . '";' . PHP_EOL
            . '@layer ' . implode(', ', self::CSS_LAYERS) . ';' . PHP_EOL;
        foreach ($layers as $layer => $files) {
            if ($files !== []) {
                $scss .= '@layer ' . $layer . ' { @import "' . implode('", "', $files) . '"; }' . PHP_EOL;
            }
        }

        // Outside of the layers: the utilities (all `!important`) keep winning against an `!important` of a module
        // outside of the layers, the styles for the third-party libraries against their CSS, which is not in a layer
        // either
        $unlayered = [
            ...$utilities,
            Yii::getAlias('@humhub/resources/scss/utilities'),
            Yii::getAlias('@humhub/resources/scss/vendor'),
        ];

        return $scss . '@import "' . implode('", "', $unlayered) . '";' . PHP_EOL;
    }

    /**
     * The SCSS that defines the variables, the start of every compile of a theme: the colours of Administration →
     * Appearance → Theme, the variables and maps of the Custom SCSS, Bootstrap's functions, the variables of the
     * theme tree, of the core and of Bootstrap, and the maps. Sets the import paths of `$compiler` for it.
     *
     * @param Theme[] $treeThemes the theme and its parents, child first
     * @since 1.20
     */
    protected static function getVariablesScss(Compiler $compiler, array $treeThemes, string $customVariables, string $customMaps): string
    {
        $compiler->setImportPaths(Yii::getAlias('@vendor/twbs/bootstrap/scss'));
        $compiler->addImportPath(Yii::getAlias('@humhub/resources/scss'));
        foreach ($treeThemes as $treeTheme) {
            $compiler->addImportPath($treeTheme->getBasePath() . '/scss');
        }

        // Import Bootstrap's functions and HumHub's
        $imports = [
            Yii::getAlias('@vendor/twbs/bootstrap/scss/functions'),
            Yii::getAlias('@humhub/resources/scss/functions'),
        ];

        // Import variables child theme first, because they have the !default flag
        foreach ($treeThemes as $treeTheme) {
            $variablesFile = $treeTheme->getBasePath() . DIRECTORY_SEPARATOR . 'scss' . DIRECTORY_SEPARATOR . 'variables';
            if (file_exists($variablesFile . '.scss')) {
                $imports[] = $variablesFile;
            }
        }
        $imports[] = Yii::getAlias('@humhub/resources/scss/variables-deprecated');
        $imports[] = Yii::getAlias('@humhub/resources/scss/variables');
        $imports[] = Yii::getAlias('@vendor/twbs/bootstrap/scss/variables');

        // Import maps
        $imports[] = Yii::getAlias('@vendor/twbs/bootstrap/scss/maps');
        $imports[] = Yii::getAlias('@humhub/resources/scss/maps');

        // The colours of Administration → Appearance → Theme: stored where they differ from the theme's own
        $scss = '';
        foreach (ThemeSettingsForm::COLORS as $color) {
            $value = Yii::$app->settings->get(ThemeSettingsForm::colorAttribute($color));
            if ($value) {
                $scss .= '$' . $color . ': ' . $value . ';' . PHP_EOL;
            }
        }

        return $scss
            . $customVariables . PHP_EOL
            . $customMaps . PHP_EOL
            . '@import "' . implode('", "', $imports) . '";' . PHP_EOL;
    }

    /**
     * @param Theme|null $theme
     * @return true|string true if successfully compiled, string if error occurred
     * @throws \yii\base\Exception
     */
    public static function buildCss(?Theme $theme = null, bool $includeCustomScss = true): bool|string
    {
        $theme ??= Yii::$app->view->theme;
        $treeThemes = static::getThemeTree($theme);
        $compiler = new Compiler();

        try {
            [$customVariables, $customMaps, $otherCustomScss] = $includeCustomScss
                ? ScssHelper::extractVariablesAndMaps((string)Yii::$app->settings->get('themeCustomScss'))
                : ['', '', ''];
        } catch (SassException|RuntimeException $e) {
            return static::logAndGetError('Error while compiling the custom SCSS code: ' . $e->getMessage());
        }

        // Compress CSS
        $compiler->setOutputStyle(OutputStyle::COMPRESSED);

        // Bootstrap, the core and the theme stylesheets are compiled into cascade layers, parent theme first
        $themeBuildFiles = [];
        foreach (array_reverse($treeThemes) as $treeTheme) {
            $buildFile = $treeTheme->getBasePath() . DIRECTORY_SEPARATOR . 'scss' . DIRECTORY_SEPARATOR . 'build';
            if (file_exists($buildFile . '.scss')) {
                $themeBuildFiles[] = $buildFile;
            }
        }

        // Set source map
        // TODO improve the source map to deal with multiple import paths
        $compiler->setSourceMap(Compiler::SOURCE_MAP_FILE);
        $compiler->setSourceMapOptions([
            'sourceMapURL' => './theme.map',
            'sourceMapFilename' => 'theme.css',
            'sourceRoot' => $theme->name === Theme::CORE_THEME_NAME ? '../resources/scss/' : '../',
            'sourceMapBasepath' => $theme->name === Theme::CORE_THEME_NAME ? Yii::getAlias(
                '@humhub/resources/scss',
            ) : $theme->getBasePath(),
        ]);

        // Define the output files
        $cssDir = $theme->getPublishedResourcesPath() . DIRECTORY_SEPARATOR . 'css';
        $cssFilePath = $cssDir . DIRECTORY_SEPARATOR . 'theme.css';
        $mapFilePath = $cssDir . DIRECTORY_SEPARATOR . 'theme.map';

        $scssSource = static::getVariablesScss($compiler, $treeThemes, $customVariables, $customMaps)
            . static::getLayersScss($themeBuildFiles)
            // Not in a layer: the Custom SCSS (Administration → Appearance) wins against all of the above
            . $otherCustomScss;

        // Compile to CSS
        try {
            $result = $compiler->compileString(
                str_replace('\\', '/', $scssSource),
            ); // replace backslashes with forward slashes for Windows compatibility
            $css = $result->getCss();
            $map = $result->getSourceMap();
            if (!$css) {
                return static::logAndGetError('Could not compile SCSS');
            }
            Yii::$app->assetManager->fileWrite($cssFilePath, $css);
            Yii::$app->assetManager->fileWrite($mapFilePath, $map);
        } catch (SassException $e) {
            return static::logAndGetError('Saas compiler error: ' . $e->getMessage());
        } catch (FilesystemException $e) {
            return static::logAndGetError('Could not write the CSS: ' . $e->getMessage());
        }

        return true;
    }

    /**
     * @param string $filePath
     * @return string|null null if no error, otherwise a string with the error message
     */
    private static function getFilePermissionError(string $filePath): ?string
    {
        if (file_exists($filePath) && !is_writable($filePath)) {
            return 'File ' . $filePath . ' is not writable. Check files ownership and permissions. Current: ' . substr(
                sprintf('%o', fileperms($filePath)),
                -4,
            );
        }

        return null;
    }

    private static function logAndGetError(string $errorMsg): string
    {
        $fullErrorMsg = 'Error while building the CSS from theme SCSS.' . ' ' . $errorMsg;
        Yii::error($fullErrorMsg);
        return $fullErrorMsg;
    }
}
