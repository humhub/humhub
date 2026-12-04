<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\assets;

use humhub\components\assets\AssetBundle;
use yii\web\View;

/**
 * HumHub Core Api Asset
 */
class CoreApiAsset extends AssetBundle
{
    /**
     * @inheritdoc
     */
    public $sourcePath = '@humhub/resources';

    /**
     * @inheritdoc
     */
    public $defer = false;

    /**
     * @inheritdoc
     */
    public $jsPosition = View::POS_HEAD;

    /**
     * @inheritdoc
     */
    public $js = [
        'js/humhub/humhub.core.js',
        'js/humhub/humhub.i18n.js', // Must be registered before all modules that require('i18n') at definition time
        'js/humhub/humhub.util.js',
        'js/humhub/humhub.url.js',
        'js/humhub/humhub.log.js',
        'js/humhub/humhub.ui.additions.js',
        'js/humhub/humhub.ui.loader.js',
        'js/humhub/humhub.action.js',
        'js/humhub/humhub.ui.widget.js',
        'js/humhub/humhub.ui.view.js',
        'js/humhub/humhub.ui.appearance.js',
        'js/humhub/humhub.ui.focus.js',
        'js/humhub/humhub.ui.tooltip.js',
        'js/humhub/humhub.ui.feed.js',
        'js/humhub/humhub.client.js',
        // The parts of the vue module, in the order they require each other, before its export list (humhub.vue.js)
        'js/humhub/humhub.vueInternal.platform.js',
        'js/humhub/humhub.vueInternal.mount.js',
        'js/humhub/humhub.vueInternal.registry.js',
        'js/humhub/humhub.vueInternal.stateStore.js',
        'js/humhub/humhub.vue.js', // Vue island runtime (`@humhub/vue`), see docs/develop/ui-js-vuejs.md
        'js/humhub/humhub.ui.status.js',
        'js/humhub/humhub.ui.navigation.js', // Required here since we set the active navigation on each call
        'js/humhub/humhub.ui.modal.js', // Should be moved to CoreModuleScriptAssets later
        'js/humhub/humhub.ui.sudo.js', // the sudo mode's dialog, see docs/develop/concept-sudo-mode.md
        'js/humhub/humhub.ui.progress.js',
    ];

    public $depends = [
        IntlMessageFormatAsset::class,
        VueAsset::class,
    ];

}
