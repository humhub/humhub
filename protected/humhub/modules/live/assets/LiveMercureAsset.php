<?php

declare(strict_types=1);

namespace humhub\modules\live\assets;

use humhub\components\assets\AssetBundle;

class LiveMercureAsset extends AssetBundle
{
    /**
     * @inheritdoc
     */
    public $sourcePath = '@live/resources/js';

    // A Git update without an asset cache flush can still serve the 0.x client. Give Mercure 1.0 a separate asset URL.
    public $publishOptions = ['only' => ['humhub.live.mercure.js']];

    /**
     * @inheritdoc
     */
    public $js = [
        'humhub.live.mercure.js',
    ];

    /**
     * @inheritdoc
     */
    public $depends = [
        LiveAsset::class,
    ];

}
