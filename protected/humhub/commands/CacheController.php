<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\commands;

use humhub\components\console\WithoutModuleAutoload;
use humhub\components\InstallationState;
use humhub\services\BootstrapService;
use humhub\services\CacheWarmupService;
use Yii;
use yii\console\ExitCode;
use yii\helpers\Console;

/**
 * Manages application caches.
 *
 * @since 1.19
 */
#[WithoutModuleAutoload(except: ['warm'])]
class CacheController extends \yii\console\controllers\CacheController
{
    /**
     * Builds the theme CSS and publishes the assets of the core and the enabled modules,
     * so the first page requests after a deployment or a flushed cache do not have to.
     *
     * Run it as the user of the web server, otherwise the web server cannot update the
     * published files later.
     *
     * @since 1.20
     */
    public function actionWarm(): int
    {
        if (!Yii::$app->installationState->hasState(InstallationState::STATE_INSTALLED)) {
            $this->stderr("HumHub is not installed yet.\n", Console::FG_RED);
            return ExitCode::UNSPECIFIED_ERROR;
        }

        if (Yii::getAlias('@web', false) === false) {
            $this->stderr("The base URL is not set, see `php yii installer/set-base-url`.\n", Console::FG_RED);
            return ExitCode::CONFIG;
        }

        // Publish with the asset manager of the web application: the console configuration
        // lacks its asset bundle overrides, and a directory published with other options
        // would never be republished.
        $assetManager = (new BootstrapService())->getConfig('web')['components']['assetManager'];

        // Page requests reuse the cached publish state. URLs below `@web` would carry the base URL
        // setting instead of the address of the request, so the first page request caches them.
        if (str_starts_with(Yii::$app->fs->getAssetsMountConfig()->getBaseUrl() . '/', '@web/')) {
            $assetManager['cachePublishState'] = false;
        }

        Yii::$app->set('assetManager', $assetManager);

        $service = new CacheWarmupService();
        $failed = false;

        $failed = $this->reportErrors('Module resources', $service->warmModuleResources()) || $failed;
        $failed = $this->reportErrors('Asset bundles', $service->warmAssetBundles()) || $failed;

        $theme = $service->warmTheme();
        if (is_string($theme)) {
            $this->stderr('Theme CSS: ' . $theme . "\n", Console::FG_RED);
            $failed = true;
        } else {
            $this->stdout('Theme CSS (' . Yii::$app->view->theme->name . '): ' . ($theme ? 'built' : 'already built') . "\n");
        }

        $tables = $service->warmSchemaCache();
        $this->stdout('Database schema: ' . ($tables ? $tables . ' tables cached' : 'schema cache disabled') . "\n");

        return $failed ? ExitCode::UNSPECIFIED_ERROR : ExitCode::OK;
    }

    /**
     * @param string[] $errors
     * @return bool whether there were errors
     */
    private function reportErrors(string $label, array $errors): bool
    {
        if ($errors === []) {
            $this->stdout($label . ": published\n");
            return false;
        }

        $this->stderr($label . ': ' . count($errors) . " failed\n", Console::FG_RED);
        foreach ($errors as $name => $error) {
            $this->stderr('  ' . $name . ': ' . $error . "\n", Console::FG_RED);
        }

        return true;
    }
}
