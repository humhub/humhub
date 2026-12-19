<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components;

use humhub\events\VueExtensionsEvent;
use WeakMap;
use yii\base\Event;

/**
 * Loads what extends the Vue islands of a page area: the page says once that it shows the area
 * (user cards, space cards, comments, a module's own cards or entries), and every module that
 * extends it hooks in by the area — registering its bundle (its extension slot entries, menu
 * entries, registered components) and its config. See docs/develop/ui-js-vuejs-extensions.md.
 *
 * ```php
 * // the island of a page showing user cards (its VueWidget's run(), or its view)
 * VueExtensions::register($this->getView(), VueExtensions::USER_CARD);
 *
 * // a module adding to user cards (config.php)
 * [VueExtensions::class, VueExtensions::EVENT_REGISTER, [Events::class, 'onVueExtensionsRegister']],
 *
 * public static function onVueExtensionsRegister(VueExtensionsEvent $event): void
 * {
 *     if ($event->is(VueExtensions::USER_CARD)) {
 *         MailVueAsset::register($event->view);
 *     }
 * }
 * ```
 *
 * @since 1.20
 */
final class VueExtensions
{
    /**
     * @event VueExtensionsEvent triggered (class level) the first time a view registers an area
     */
    public const EVENT_REGISTER = 'register';

    /**
     * Every page (registered by the layout, {@see \humhub\widgets\LayoutAddons}): for a module that
     * simply loads its bundle everywhere instead of on the areas it extends
     */
    public const PAGE = 'page';

    /**
     * User cards (`UserCard.vue`, slots `user.card-*`)
     */
    public const USER_CARD = 'user.card';

    /**
     * Space cards (`SpaceCard.vue`, slots `space.card-*`)
     */
    public const SPACE_CARD = 'space.card';

    /**
     * Comments (`CommentSection.vue`, slots and menu entries `comment.*`)
     */
    public const COMMENT = 'comment';

    /**
     * @var WeakMap<View, array<string, true>>|null the areas each view registered already
     */
    private static ?WeakMap $registered = null;

    /**
     * The page of the view shows the area: triggers {@see self::EVENT_REGISTER} with a
     * {@see VueExtensionsEvent}, once per view and area.
     *
     * @param string $area one of the constants, or a module's own `<module-id>.<name>`
     */
    public static function register(View $view, string $area): void
    {
        self::$registered ??= new WeakMap();
        $areas = self::$registered[$view] ?? [];
        if (isset($areas[$area])) {
            return;
        }
        $areas[$area] = true;
        self::$registered[$view] = $areas;

        Event::trigger(self::class, self::EVENT_REGISTER, new VueExtensionsEvent(['view' => $view, 'area' => $area]));
    }
}
