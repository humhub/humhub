<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\events;

use humhub\components\View;
use humhub\components\VueExtensions;
use yii\base\Event;

/**
 * The event of {@see VueExtensions::register()}: a page shows an area of Vue islands, so whoever
 * extends that area registers its asset bundle and its config on the `view` now.
 *
 * @since 1.20
 */
class VueExtensionsEvent extends Event
{
    /**
     * @var View the view of the page that shows the area
     */
    public View $view;

    /**
     * @var string the area: one of the {@see VueExtensions} constants, or a module's own `<module-id>.<name>`
     */
    public string $area;

    /**
     * @return bool whether the area is the one given
     */
    public function is(string $area): bool
    {
        return $this->area === $area;
    }
}
