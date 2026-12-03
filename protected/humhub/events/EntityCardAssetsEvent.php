<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\events;

use humhub\components\EntityCardAssets;
use humhub\components\View;
use yii\base\Event;

/**
 * The event of {@see EntityCardAssets::register()}: a page shows entity cards of a type, so whoever
 * contributes to such cards (an extension slot entry, a card's config) registers its asset
 * bundle and its config on the `view` now.
 *
 * @since 1.20
 */
class EntityCardAssetsEvent extends Event
{
    /**
     * @var View the view of the page that shows the cards
     */
    public View $view;

    /**
     * @var string the card type: `user`, `space`, or a module's own `<module-id>.<name>`
     */
    public string $type;

    /**
     * @return bool whether the cards are of the type given
     */
    public function is(string $type): bool
    {
        return $this->type === $type;
    }
}
