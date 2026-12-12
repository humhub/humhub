<?php

declare(strict_types=1);

namespace humhub\modules\file\widgets;

use humhub\widgets\JsWidget;

/**
 * UploadButtonWidget renders an upload button with integrated file input.
 *
 * @package humhub.modules_core.file.widgets
 * @since 1.2
 */
class UploadProgress extends JsWidget
{
    public $jsWidget = "ui.progress.Progress";

    public $visible = false;

    public function getAttributes(): array
    {
        return [
            'style' => 'margin:10px 0px',
        ];
    }

}
