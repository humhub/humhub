<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\assets;

use humhub\components\assets\VueAssetBundle;

/**
 * The Vue runtime (`@humhub/vue`) with the core component set, one file on every page. The runtime is also the legacy
 * module `humhub.modules.vue`.
 *
 * Built from protected/humhub/vue/ via `grunt build-vue --module=core`, see docs/develop/ui-js-vuejs-build.md.
 *
 * @since 1.20
 */
class CoreVueAsset extends VueAssetBundle
{
    /**
     * The runtime with the core components, what the import map points `@humhub/vue` to
     */
    public const RUNTIME = 'js/humhub.core.vue.js';

    /**
     * @inheritdoc
     */
    public $sourcePath = '@humhub/resources';

    /**
     * @inheritdoc
     */
    public $js = [
        self::RUNTIME,
    ];
}
