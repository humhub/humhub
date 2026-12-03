<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components;

use humhub\events\EntityCardAssetsEvent;
use WeakMap;
use yii\base\Event;

/**
 * What a page with entity cards of a type needs (`EntityCard.vue`, see docs/ui/entity-card.md):
 * the page says once that it shows cards of the type, and everything that contributes to such
 * cards hooks in by the type — the core modules register their card's bundle and config
 * (`user.card`, `space.card`), the modules that add entries to the cards' extension slots load
 * their bundle.
 *
 * ```php
 * // the island of a module page showing user cards (its VueWidget's run(), or its view)
 * EntityCardAssets::register($this->getView(), EntityCardAssets::TYPE_USER);
 *
 * // a module adding to user cards (config.php)
 * [EntityCardAssets::class, EntityCardAssets::EVENT_REGISTER, [Events::class, 'onEntityCardAssetsRegister']],
 *
 * public static function onEntityCardAssetsRegister(EntityCardAssetsEvent $event): void
 * {
 *     if ($event->is(EntityCardAssets::TYPE_USER)) {
 *         MailVueAsset::register($event->view);
 *     }
 * }
 * ```
 *
 * @since 1.20
 */
final class EntityCardAssets
{
    /**
     * @event EntityCardAssetsEvent triggered (class level) the first time a view registers a card type
     */
    public const EVENT_REGISTER = 'register';

    /**
     * User cards (`UserCard.vue`)
     */
    public const TYPE_USER = 'user';

    /**
     * Space cards (`SpaceCard.vue`)
     */
    public const TYPE_SPACE = 'space';

    /**
     * @var WeakMap<View, array<string, true>>|null the types each view registered already
     */
    private static ?WeakMap $registered = null;

    /**
     * The page of the view shows cards of the type: triggers {@see self::EVENT_REGISTER} with
     * an {@see EntityCardAssetsEvent}, once per view and type.
     *
     * @param string $type `user`, `space`, or a module's own type `<module-id>.<name>`
     */
    public static function register(View $view, string $type): void
    {
        self::$registered ??= new WeakMap();
        $types = self::$registered[$view] ?? [];
        if (isset($types[$type])) {
            return;
        }
        $types[$type] = true;
        self::$registered[$view] = $types;

        Event::trigger(self::class, self::EVENT_REGISTER, new EntityCardAssetsEvent(['view' => $view, 'type' => $type]));
    }
}
