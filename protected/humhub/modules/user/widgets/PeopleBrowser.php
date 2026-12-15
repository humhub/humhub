<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\widgets;

use humhub\components\listing\ListContext;
use humhub\components\VueExtensions;
use humhub\modules\user\assets\UserVueAsset;
use humhub\modules\user\components\UserList;
use humhub\widgets\VueWidget;

/**
 * The People browser (`/people`) as a `<people-browser>` island (`vue/PeopleBrowser.vue`).
 * Only cheap props are rendered — the filter definitions ({@see UserList::definitions()}) and
 * the page header actions ({@see PeopleHeaderActions} as data); the users and the viewer's
 * states load after mounting (see "Initial data: embed or load" in
 * `docs/develop/ui-js-vuejs-components.md`). Until then the placeholder shows the page header
 * and skeleton user cards.
 *
 * The page registers the user cards ({@see VueExtensions::register()}): the cards' `user.card`
 * config (the follow and friendship switches) and the bundles of the modules adding to them —
 * the friendship module's card action among them.
 *
 * @since 1.20
 */
class PeopleBrowser extends VueWidget
{
    protected string $component = 'PeopleBrowser';

    protected ?string $assetBundle = UserVueAsset::class;

    private ?PeopleHeaderActions $headerActions = null;

    /**
     * @inheritdoc
     */
    public function run()
    {
        VueExtensions::register($this->getView(), VueExtensions::USER_CARD);

        return parent::run();
    }

    /**
     * @inheritdoc
     */
    protected function getProps(): array
    {
        return [
            'filters' => (new UserList())->definitions(ListContext::forCurrentUser(UserList::PURPOSE_DIRECTORY)),
            'actions' => $this->getActions(),
        ];
    }

    /**
     * @inheritdoc
     */
    protected function getPlaceholder(): string
    {
        return $this->render('peopleBrowserPlaceholder', [
            'headerActions' => $this->getHeaderActions(),
        ]);
    }

    private function getActions(): array
    {
        return $this->getHeaderActions()->getEntriesData();
    }

    private function getHeaderActions(): PeopleHeaderActions
    {
        return $this->headerActions ??= new PeopleHeaderActions();
    }
}
