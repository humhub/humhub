<?php

use humhub\components\InstallationState;
use humhub\components\Theme;
use humhub\helpers\ThemeHelper;
use humhub\services\ModuleService;
use humhub\modules\user\helpers\LoginBackgroundImageHelper;
use yii\db\Migration;

class m250405_072758_1_18_switch_to_humhub_theme_and_disable_themes extends Migration
{
    /**
     * Settings in which HumHub before 1.20 cached the variables of a theme (`theme.var.<name>.<key>`)
     */
    private const THEME_VARIABLE_SETTING_PREFIX = 'theme.var.';

    /**
     * {@inheritdoc}
     */
    public function safeUp(): void
    {
        if (!Yii::$app->installationState->hasState(InstallationState::STATE_DATABASE_CREATED)) {
            // Skip this migration on install a new instance because it needs only to update old themes
            return;
        }

        $settingsManager = Yii::$app->settings;

        // Copy Login Background image
        /* Migration disabled after v.19
        $oldThemeBasePath = $settingsManager->get('theme');
        foreach (['login-bg.jpg', 'login-bg.png'] as $loginBgFile) {
            $oldFile = $oldThemeBasePath . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . $loginBgFile;
            if (file_exists($oldFile)) {
                LoginBackgroundImageHelper::set($oldFile);
                break;
            }
        }
        */

        // Switch to HumHub theme
        $themeAfterMigration = 'HumHub';
        if ($this->currentThemeIsVariantOf('enterprise-white')) {
            $themeAfterMigration = 'enterprise-white';
            $primaryDefault = '#12a1b3';
            // enterprise-white has no separate info color, it falls back to primary (see enterprise-white/scss/variables.scss)
            $infoDefault = '#12a1b3';
        } elseif ($this->currentThemeIsVariantOf('enterprise')) {
            $themeAfterMigration = 'enterprise';
            $primaryDefault = '#2d3340';
            $infoDefault = '#0582FF';
        } else {
            $primaryDefault = '#435f6f';
            $infoDefault = '#0582FF';
        }

        // Copy Theme colors vars to the Settings manager
        $currentPrimary = $this->getOldThemeVariable('primary');
        $settingsManager->set('themePrimaryColor', $currentPrimary);
        $settingsManager->set(
            'useDefaultThemePrimaryColor',
            ($currentPrimary && strcasecmp((string) $currentPrimary, $primaryDefault) === 0) ? 1 : 0,
        );

        // Note: pre-1.19 themes had no dedicated "accent" color, so we compare against
        // the old theme's "info" default to detect customization, not the new accent default.
        $currentInfo = $this->getOldThemeVariable('info');
        $settingsManager->set('themeAccentColor', $currentInfo);
        $settingsManager->set(
            'useDefaultThemeAccentColor',
            ($currentInfo && strcasecmp((string) $currentInfo, $infoDefault) === 0) ? 1 : 0,
        );

        $currentSuccess = $this->getOldThemeVariable('success');
        $settingsManager->set('themeSuccessColor', $currentSuccess);
        $settingsManager->set(
            'useDefaultThemeSuccessColor',
            ($currentSuccess && strcasecmp((string) $currentSuccess, '#52a11c') === 0) ? 1 : 0,
        );

        $currentDanger = $this->getOldThemeVariable('danger');
        $settingsManager->set('themeDangerColor', $currentDanger);
        $settingsManager->set(
            'useDefaultThemeDangerColor',
            ($currentDanger && strcasecmp((string) $currentDanger, '#FC4A64') === 0) ? 1 : 0,
        );

        $currentWarning = $this->getOldThemeVariable('warning');
        $settingsManager->set('themeWarningColor', $currentWarning);
        $settingsManager->set(
            'useDefaultThemeWarningColor',
            ($currentWarning && strcasecmp((string) $currentWarning, '#FFC107') === 0) ? 1 : 0,
        );

        $currentLight = $this->getOldThemeVariable('default');
        $settingsManager->set('themeLightColor', $currentLight);
        $settingsManager->set(
            'useDefaultThemeLightColor',
            ($currentLight && strcasecmp((string) $currentLight, '#e7e7e7') === 0) ? 1 : 0,
        );

        $hhTheme = ThemeHelper::getThemeByName($themeAfterMigration);
        // Fallback to Humhub theme
        $hhTheme ??= ThemeHelper::getThemeByName('HumHub');
        $hhTheme->activate();

        // Uninstall the Theme Builder module1
        $moduleManager = Yii::$app->moduleManager;
        $themeBuilderModuleId = 'theme-builder';
        $themeBuilderModule = $moduleManager->getModule($themeBuilderModuleId, false);
        if ($themeBuilderModule) {
            (new ModuleService($themeBuilderModule))->remove();
        }

        // Loop over all /themes/* folder and rename all old theme folders to e.g. /themes/Example.bs3.old
        // Not via ThemeHelper::getThemesByPath(), which skips the old LESS themes as they have no SCSS variables file
        $themesPath = Yii::getAlias('@themes');
        foreach (is_dir($themesPath) ? scandir($themesPath) : [] as $themeName) {
            if (
                $themeName === '.'
                || $themeName === '..'
                || str_ends_with($themeName, '.bs3.old')
                || !is_dir($themesPath . DIRECTORY_SEPARATOR . $themeName)
            ) {
                continue;
            }
            if ($themeName === Theme::CORE_THEME_NAME) {
                // The webroot copy of the core theme is retired by m260918_112000 instead,
                // which also repairs the theme setting this migration may have pointed at it
                continue;
            }
            // Rename theme by adding .old
            $oldThemePath = $themesPath . DIRECTORY_SEPARATOR . $themeName . '.bs3.old';
            if (!file_exists($oldThemePath)) {
                rename($themesPath . DIRECTORY_SEPARATOR . $themeName, $oldThemePath);
            }
        }
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        echo "m250405_072758_1_18_switch_to_humhub_theme_and_disable_themes cannot be reverted.\n";

        return false;
    }

    /**
     * Returns a color variable of the theme that was active before the update.
     *
     * A pre-1.18 LESS theme is no longer loaded (it has no SCSS variables file), so the view
     * theme here is the core theme with its default colors. The variables of the old theme are
     * still in the settings, cached under its name (`theme.var.<name>.<key>`).
     * Falls back to the view theme, e.g. for the core theme, a theme without cached variables or
     * a value that is a LESS expression instead of a color.
     */
    private function getOldThemeVariable(string $key): ?string
    {
        $oldThemePath = (string) Yii::$app->settings->get('theme');
        if ($oldThemePath !== '') {
            $value = trim((string) Yii::$app->settings->get(self::THEME_VARIABLE_SETTING_PREFIX . basename($oldThemePath) . '.' . $key));
            if (preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $value)) {
                return $value;
            }
        }

        return Yii::$app->view->theme->variables->get($key);
    }

    private function currentThemeIsVariantOf(string $theme): bool
    {
        $currentThemePath = Yii::$app->settings->get('theme');
        if ($currentThemePath && str_ends_with((string) $currentThemePath, $theme)) {
            return true;
        }

        $parentPaths = Yii::$app->settings->getSerialized('themeParents');
        if (!is_array($parentPaths)) {
            return false;
        }

        foreach ($parentPaths as $parentPath) {
            if (str_ends_with((string) $parentPath, $theme)) {
                return true;
            }
        }

        return false;
    }
}
