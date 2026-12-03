<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\space\widgets;

use humhub\components\EntityCardAssets;
use humhub\components\listing\ListContext;
use humhub\modules\space\assets\SpaceVueAsset;
use humhub\modules\space\components\SpaceList;
use humhub\widgets\VueWidget;

/**
 * The spaces browser (`/spaces`) as a `<spaces-browser>` island (`vue/SpacesBrowser.vue`).
 * Only cheap props are rendered — the filter definitions ({@see SpaceList::definitions()}) and
 * the page header actions ({@see SpacesHeaderActions} as data); the spaces and the viewer's
 * states load after mounting (see "Initial data: embed or load" in
 * `docs/develop/ui-js-vuejs-components.md`). Until then the placeholder shows the page header
 * and skeleton space cards. The page registers the space cards
 * ({@see EntityCardAssets::register()}): the cards' `space.card` config (button classes, icons)
 * and the bundles of the modules adding to them.
 *
 * @since 1.20
 */
class SpacesBrowser extends VueWidget
{
    protected string $component = 'SpacesBrowser';

    protected ?string $assetBundle = SpaceVueAsset::class;

    private ?SpacesHeaderActions $headerActions = null;

    /**
     * @inheritdoc
     */
    public function run()
    {
        EntityCardAssets::register($this->getView(), EntityCardAssets::TYPE_SPACE);

        return parent::run();
    }

    /**
     * @inheritdoc
     */
    protected function getProps(): array
    {
        return [
            'filters' => (new SpaceList())->definitions(ListContext::forCurrentUser(SpaceList::PURPOSE_DIRECTORY)),
            'actions' => $this->getActions(),
        ];
    }

    /**
     * @inheritdoc
     */
    protected function getPlaceholder(): string
    {
        return $this->render('spacesBrowserPlaceholder', [
            'headerActions' => $this->getHeaderActions(),
        ]);
    }

    private function getActions(): array
    {
        return $this->getHeaderActions()->getEntriesData();
    }

    private function getHeaderActions(): SpacesHeaderActions
    {
        return $this->headerActions ??= new SpacesHeaderActions();
    }
}
