<?php

declare(strict_types=1);

namespace humhub\assets;

use humhub\components\assets\AssetBundle;
use humhub\components\View;

class IntlMessageFormatAsset extends AssetBundle
{
    public $defer = false;
    public $jsPosition = View::POS_HEAD;
    public $sourcePath = '@npm/intl-messageformat';
    public $publishOptions = [
        'only' => [
            'intl-messageformat.iife.js',
        ],
    ];
    public $js = [
        'intl-messageformat.iife.js',
    ];
}
