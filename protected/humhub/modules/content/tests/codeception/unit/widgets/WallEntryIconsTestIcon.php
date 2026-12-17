<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\tests\codeception\unit\widgets;

use humhub\components\Widget;
use humhub\modules\content\components\ContentActiveRecord;

/**
 * A module's icon in the header of a wall entry, for {@see WallEntryIconsTest}.
 */
class WallEntryIconsTestIcon extends Widget
{
    /**
     * @var ContentActiveRecord
     */
    public $object;

    public function run(): string
    {
        return '<span class="test-module-icon" data-content-id="' . $this->object->content->id . '"></span>';
    }
}
