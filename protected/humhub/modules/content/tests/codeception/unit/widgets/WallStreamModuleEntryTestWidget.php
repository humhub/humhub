<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\tests\codeception\unit\widgets;

use humhub\modules\content\widgets\stream\WallStreamModuleEntryWidget;

/**
 * A module's stream entry, for {@see WallStreamModuleEntryWidgetTest}.
 */
class WallStreamModuleEntryTestWidget extends WallStreamModuleEntryWidget
{
    protected function getTitle()
    {
        return 'Module entry title';
    }

    protected function renderContent()
    {
        return '';
    }
}
