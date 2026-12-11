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

    // Publish separately so an upgrade cannot serve the previously published 0.x client.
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
