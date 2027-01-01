<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2022 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\space\models;

use humhub\modules\admin\models\forms\SpaceSettingsForm;
use humhub\modules\admin\permissions\ManageSpaces;
use humhub\modules\space\components\UrlValidator;
use humhub\modules\space\Module;
use Yii;
use yii\base\Model;

/**
 * Model class for Advanced Settings of a Space. These settings are mainly stored via the
 * Settings Manager as the Space Model.
 *
 * @since 1.13
 * @author Luke
 */
class AdvancedSettings extends Model
{
    /**
     * @var Space
     */
    public $space;

    /**
     * @var string|null
     */
    public $url = null;

    /**
     * @var string|null
     */
    public $indexUrl = null;

    /**
     * @var string|null
     */
    public $indexGuestUrl = null;

    /**
     * @var string|null
     */
    public $defaultStreamSort = null;

    /**
     * @var bool
     */
    public $hideMembers = false;

    /**
     * @var bool
     */
    public $hideActivities = false;

    /**
     * @var bool
     */
    public $hideAbout = false;

    /**
     * @var bool
     */
    public $hideFollowers = false;

    /**
     * @var bool
     */
    public $showTopicSidebar = false;

    /**
     * Sort order (position) of the topic widget in the space stream sidebar.
     *
     * @var int
     * @since 1.19
     */
    public $topicSidebarSortOrder;

    /**
     * @var int
     */
    public $sortOrder;

    /**
     * @inheritdoc
     */
    public function rules()
    {
        return [
            [['sortOrder', 'topicSidebarSortOrder'], 'required'],
            [['sortOrder', 'topicSidebarSortOrder'], 'integer'],
            [['indexUrl', 'indexGuestUrl', 'defaultStreamSort'], 'string'],
            ['defaultStreamSort', 'in', 'range' => array_keys(SpaceSettingsForm::defaultStreamSortOptions())],
            [['hideMembers', 'hideActivities', 'hideAbout', 'hideFollowers', 'showTopicSidebar'], 'boolean'],
            ['url', UrlValidator::class, 'space' => $this->space],
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'url' => 'URL',
            'indexUrl' => Yii::t('SpaceModule.base', 'Homepage'),
            'indexGuestUrl' => Yii::t('SpaceModule.base', 'Homepage (Non-members)'),
            'defaultStreamSort' => Yii::t('SpaceModule.base', 'Content Sort Order'),
            'hideMembers' => Yii::t('SpaceModule.base', 'Hide Members'),
            'hideActivities' => Yii::t('SpaceModule.base', 'Hide Activity Sidebar Widget'),
            'hideAbout' => Yii::t('SpaceModule.base', 'Hide About Page'),
            'hideFollowers' => Yii::t('SpaceModule.base', 'Hide Followers'),
            'showTopicSidebar' => Yii::t('SpaceModule.base', 'Show topic widget in Stream sidebar'),
            'topicSidebarSortOrder' => Yii::t('SpaceModule.base', 'Topic widget sort order'),
        ];
    }

    /**
     * @inheritdoc
     */
    public function attributeHints()
    {
        return [
            'indexUrl' => Yii::t('SpaceModule.base', 'The default homepage for members of this Space'),
            'indexGuestUrl' => Yii::t('SpaceModule.base', 'The default homepage for non-members and guests visiting this Space'),
            'defaultStreamSort' => Yii::t('SpaceModule.base', 'Order of content in stream'),
            'topicSidebarSortOrder' => Yii::t('SpaceModule.base', 'Lower values move the widget further up in the sidebar. The "Space members" widget uses 30 by default.'),
        ];
    }

    public function loadBySettings()
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('space');

        $settings = $this->space->getSettings();
        $defaultSettings = $module->getDefaultSettings();

        $this->url = $this->space->url;
        $this->indexUrl = $settings->get('indexUrl', $defaultSettings->defaultIndexRoute ? $this->space->createUrl($defaultSettings->defaultIndexRoute) : '');
        $this->indexGuestUrl = $settings->get('indexGuestUrl', $defaultSettings->defaultIndexGuestRoute ? $this->space->createUrl($defaultSettings->defaultIndexGuestRoute) : '');
        $this->defaultStreamSort = $settings->get('defaultStreamSort', $defaultSettings->defaultStreamSort);

        $this->hideMembers = $settings->get('hideMembers', $defaultSettings->defaultHideMembers);
        $this->hideAbout = $settings->get('hideAbout', $defaultSettings->defaultHideAbout);
        $this->hideActivities = $settings->get('hideActivities', $defaultSettings->defaultHideActivities);
        $this->hideFollowers = $settings->get('hideFollowers', $defaultSettings->defaultHideFollowers);
        $this->showTopicSidebar = $settings->get('showTopicSidebar', $defaultSettings->defaultShowTopicSidebar);
        $this->topicSidebarSortOrder = $settings->get('topicSidebarSortOrder', $defaultSettings->defaultTopicSidebarSortOrder);
        $this->sortOrder = $this->space->sort_order;
    }

    /**
     * @inheritdoc
     */
    public function save(): bool
    {
        if (!$this->validate()) {
            return false;
        }

        $settings = $this->space->getSettings();

        $this->space->url = $this->url;

        $oldUrl = $this->space->isAttributeChanged('url') ? (string)$this->space->getOldAttribute('url') : '';

        if (Yii::$app->user->can(ManageSpaces::class)) {
            $this->space->sort_order = $this->sortOrder;
        }

        $this->space->save();

        // After saving, because a Space without a URL gets a new one
        $this->indexUrl = $this->replaceSpaceUrl($this->indexUrl, $oldUrl);
        $this->indexGuestUrl = $this->replaceSpaceUrl($this->indexGuestUrl, $oldUrl);

        if (!empty($this->indexUrl)) {
            $settings->set('indexUrl', $this->indexUrl);
        } else {
            $settings->delete('indexUrl');
        }

        if (!empty($this->indexGuestUrl)) {
            $settings->set('indexGuestUrl', $this->indexGuestUrl);
        } else {
            $settings->delete('indexGuestUrl');
        }

        $settings->set('defaultStreamSort', $this->defaultStreamSort);
        $settings->set('hideMembers', (bool)$this->hideMembers);
        $settings->set('hideAbout', (bool)$this->hideAbout);
        $settings->set('hideActivities', (bool)$this->hideActivities);
        $settings->set('hideFollowers', (bool)$this->hideFollowers);
        $settings->set('showTopicSidebar', (bool)$this->showTopicSidebar);
        $settings->set('topicSidebarSortOrder', (int)$this->topicSidebarSortOrder);

        return true;
    }

    /**
     * Replaces the URL name of the Space in a homepage URL, e.g. `/s/old-name/wiki/page/view?id=1`
     *
     * Other parts of the URL can contain the same text, e.g. the module id, and must not be changed.
     */
    private function replaceSpaceUrl(?string $indexUrl, string $oldUrl): ?string
    {
        if (empty($indexUrl) || $oldUrl === '') {
            return $indexUrl;
        }

        // A Space without a URL name is identified by its GUID
        $newUrl = is_string($this->space->url) && $this->space->url !== '' ? $this->space->url : $this->space->guid;

        return preg_replace_callback(
            '~/s/' . preg_quote($oldUrl, '~') . '(?=[/?#]|$)~',
            fn() => '/s/' . $newUrl,
            $indexUrl,
            1,
        );
    }
}
