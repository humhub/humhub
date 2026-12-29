<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

declare(strict_types=1);

/**
 * @noinspection PhpIllegalPsrClassPathInspection
 */

namespace humhub\tests\codeception\unit\components;

use m250405_072758_1_18_switch_to_humhub_theme_and_disable_themes;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\helpers\FileHelper;

/**
 * An installation updated from 1.17 or older still has a LESS theme in `@themes`, which 1.19
 * no longer loads. Its colors and folder have to be taken over by the migration anyway.
 */
class SwitchToHumHubThemeMigrationTest extends HumHubDbTestCase
{
    private const OLD_THEME = 'OldLessTheme';
    private const OLD_THEME_SETTING_PREFIX = 'theme.var.' . self::OLD_THEME . '.';

    private const COLORS = [
        'Primary' => '#B91E69',
        'Accent' => '#6E0F46',
        'Success' => '#82BE1E',
        'Danger' => '#960A46',
        'Warning' => '#FFAA00',
        'Light' => '#f0f0f0',
    ];

    private string $themesPath;

    private string $themesAlias;

    private ?string $activeTheme = null;

    protected function _before()
    {
        parent::_before();

        require_once Yii::getAlias('@humhub/migrations/m250405_072758_1_18_switch_to_humhub_theme_and_disable_themes.php');

        $this->activeTheme = Yii::$app->settings->get('theme');
        $this->themesAlias = Yii::getAlias('@themes');
        $this->themesPath = Yii::getAlias('@runtime') . '/old-less-themes-test-' . uniqid();
        Yii::setAlias('@themes', $this->themesPath);

        // A pre-1.18 theme: LESS only, no SCSS variables file
        FileHelper::createDirectory($this->themesPath . '/' . self::OLD_THEME . '/less');
        file_put_contents($this->themesPath . '/' . self::OLD_THEME . '/less/variables.less', '@primary: #B91E69;');
        FileHelper::createDirectory($this->themesPath . '/OldParentTheme/less');
    }

    protected function _after()
    {
        Yii::setAlias('@themes', $this->themesAlias);
        FileHelper::removeDirectory($this->themesPath);

        $settings = Yii::$app->settings;
        $settings->set('theme', $this->activeTheme);
        $settings->deleteAll(self::OLD_THEME_SETTING_PREFIX);
        foreach (array_keys(self::COLORS) as $color) {
            $settings->delete('theme' . $color . 'Color');
            $settings->delete('useDefaultTheme' . $color . 'Color');
        }

        parent::_after();
    }

    public function testColorsOfOldLessThemeAreTakenOver(): void
    {
        $this->activateOldTheme([
            'primary' => '#B91E69',
            'info' => '#6E0F46',
            'success' => '#82BE1E',
            'danger' => '#960A46',
            'warning' => '#FFAA00',
            'default' => '#f0f0f0',
        ]);

        $this->migrate();

        foreach (self::COLORS as $color => $value) {
            $this->assertSame($value, Yii::$app->settings->get('theme' . $color . 'Color'), $color);
            $this->assertEquals(0, Yii::$app->settings->get('useDefaultTheme' . $color . 'Color'), $color);
        }
    }

    public function testLessExpressionFallsBackToActiveTheme(): void
    {
        $expected = Yii::$app->view->theme->variables->get('default');
        $this->activateOldTheme([
            'primary' => '#B91E69',
            'default' => 'lighten(@info, 40%)',
        ]);

        $this->migrate();

        $this->assertSame('#B91E69', Yii::$app->settings->get('themePrimaryColor'));
        $this->assertSame($expected, Yii::$app->settings->get('themeLightColor'));
    }

    public function testOldLessThemeFoldersAreRetired(): void
    {
        $this->activateOldTheme(['primary' => '#B91E69']);

        $this->migrate();

        $this->assertDirectoryDoesNotExist($this->themesPath . '/' . self::OLD_THEME);
        $this->assertDirectoryExists($this->themesPath . '/' . self::OLD_THEME . '.bs3.old');
        $this->assertDirectoryDoesNotExist($this->themesPath . '/OldParentTheme');
        $this->assertDirectoryExists($this->themesPath . '/OldParentTheme.bs3.old');
    }

    /**
     * Stores the old theme as active, with its variables cached as 1.17 did
     *
     * @param array<string, string> $variables
     */
    private function activateOldTheme(array $variables): void
    {
        Yii::$app->settings->set('theme', $this->themesPath . '/' . self::OLD_THEME);
        foreach ($variables as $key => $value) {
            Yii::$app->settings->set(self::OLD_THEME_SETTING_PREFIX . $key, $value);
        }
    }

    private function migrate(): void
    {
        ob_start();
        (new m250405_072758_1_18_switch_to_humhub_theme_and_disable_themes(['compact' => true]))->up();
        ob_end_clean();
    }
}
