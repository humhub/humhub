<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\controllers;

use humhub\helpers\Html;
use humhub\modules\admin\components\Controller;
use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\admin\permissions\ManageSpaces;
use humhub\modules\admin\widgets\SpaceDetail;
use humhub\modules\content\components\ContentContainerDefaultPermissionManager;
use humhub\modules\content\models\Content;
use humhub\modules\space\models\Space;
use humhub\modules\space\Module;
use humhub\modules\user\helpers\AuthHelper;
use humhub\widgets\modal\ListModal;
use Yii;
use yii\web\HttpException;

/**
 * SpaceController provides global space administration.
 *
 * @since 0.5
 */
class SpaceController extends Controller
{
    /**
     * @inheritdoc
     */
    public $adminOnly = false;

    /**
     * @inheritdoc
     */
    public function init()
    {
        $this->subLayout = '@admin/views/layouts/space';
        $this->appendPageTitle(Yii::t('AdminModule.base', 'Spaces'));

        parent::init();
    }

    /**
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [
            ['permissions' => [ManageSettings::class]],
            ['permissions' => [ManageSpaces::class], 'actions' => ['index', 'open', 'detail', 'members']],
        ];
    }

    /**
     * Shows all available spaces
     */
    public function actionIndex()
    {
        if (!Yii::$app->user->can(new ManageSpaces())) {
            return $this->redirect(['settings']);
        }

        return $this->render('index');
    }

    /**
     * The detail of a Space in the Space table (`admin\widgets\SpaceDetail`)
     *
     * @since 1.20
     */
    public function actionDetail($id)
    {
        return $this->renderAjaxContent(SpaceDetail::widget(['space' => $this->findManagedSpace($id)]));
    }

    /**
     * The dialog of a Space's members, from the detail's "Show all": the first
     * {@see ListModal::LIMIT}, then a link to the Space's member administration
     *
     * @since 1.20
     */
    public function actionMembers($id)
    {
        $space = $this->findManagedSpace($id);
        $total = (int)SpaceDetail::memberQuery($space)->count();

        return $this->renderAjaxContent(ListModal::widget([
            'title' => Yii::t('AdminModule.space', '<strong>Members</strong> of {name}', ['name' => Html::encode($space->name)]),
            'entries' => array_map(
                static fn(array $member): array => SpaceDetail::memberItem($member) + ['meta' => $member['user']->displayNameSub],
                SpaceDetail::members($space, ListModal::LIMIT),
            ),
            'total' => $total,
            'more' => [
                'label' => Yii::t('AdminModule.space', 'All {count} members in the Space', ['count' => $total]),
                'url' => $space->createUrl('/space/manage/member'),
            ],
        ]));
    }

    private function findManagedSpace($id): Space
    {
        if (!Yii::$app->user->can(new ManageSpaces())) {
            $this->forbidden();
        }
        $space = Space::findOne(['id' => $id]);
        if ($space === null) {
            throw new HttpException(404);
        }

        return $space;
    }

    /**
     * Deep link into space
     * @throws HttpException
     */
    public function actionOpen($id, $section = null)
    {
        if (!Yii::$app->user->can(ManageSpaces::class)) {
            $this->forbidden();
        }

        $space = Space::findOne(['id' => $id]);
        if ($space === null) {
            throw new HttpException(404);
        }

        if ($section == 'members') {
            return $this->redirect($space->createUrl('/space/manage/member'));
        }
        if ($section == 'owner') {
            return $this->redirect($space->createUrl('/space/manage/member/change-owner'));
        }
        if ($section == 'edit') {
            return $this->redirect($space->createUrl('/space/manage'));
        }
        if ($section == 'modules') {
            return $this->redirect($space->createUrl('/space/manage/module'));
        }
        if ($section == 'delete') {
            return $this->redirect($space->createUrl('/space/manage/default/delete'));
        }
        return $this->redirect($space->getUrl());
    }

    /**
     * General Space Settings
     */
    public function actionSettings()
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('space');
        $form = $module->getDefaultSettings();

        $visibilityOptions = [];

        if (AuthHelper::isGuestAccessEnabled()) {
            $visibilityOptions[Space::VISIBILITY_ALL] = Yii::t('SpaceModule.base', 'Public (Members & Guests)');
        }

        $visibilityOptions[Space::VISIBILITY_REGISTERED_ONLY] = Yii::t('SpaceModule.base', 'Public (Members only)');
        $visibilityOptions[Space::VISIBILITY_NONE] = Yii::t('SpaceModule.base', 'Private (Invisible)');

        $joinPolicyOptions = [
            Space::JOIN_POLICY_NONE => Yii::t('SpaceModule.base', 'Only by invite'),
            Space::JOIN_POLICY_APPLICATION => Yii::t('SpaceModule.base', 'Invite and request'),
            Space::JOIN_POLICY_FREE => Yii::t('SpaceModule.base', 'Everyone can enter'),
        ];

        $contentVisibilityOptions = [
            Content::VISIBILITY_PRIVATE => Yii::t('SpaceModule.base', 'Private'),
            Content::VISIBILITY_PUBLIC => Yii::t('SpaceModule.base', 'Public'),
        ];

        $indexModuleSelection = [
            '' => Yii::t('SpaceModule.manage', 'Stream (Default)'),
            '/space/space/about' => Yii::t('SpaceModule.base', 'About'),
        ];

        if ($form->load(Yii::$app->request->post()) && $form->save()) {
            $this->view->saved();
            return $this->redirect(['settings']);
        }

        return $this->render('settings', [
            'model' => $form,
            'joinPolicyOptions' => $joinPolicyOptions,
            'visibilityOptions' => $visibilityOptions,
            'contentVisibilityOptions' => $contentVisibilityOptions,
            'indexModuleSelection' => $indexModuleSelection,
        ]);
    }

    /**
     * Default Space Permissions
     */
    public function actionPermissions()
    {
        $defaultPermissionManager = new ContentContainerDefaultPermissionManager([
            'contentContainerClass' => Space::class,
        ]);

        $groups = Space::getUserGroups();

        $groupId = Yii::$app->request->get('groupId', Space::USERGROUP_MEMBER);
        if (!array_key_exists($groupId, $groups)) {
            throw new HttpException(500, 'Invalid group id given!');
        }

        // Handle permission state change
        $return = $defaultPermissionManager->handlePermissionStateChange($groupId);

        return $return ?? $this->render('permissions', [
            'defaultPermissionManager' => $defaultPermissionManager,
            'groups' => $groups,
            'groupId' => $groupId,
        ]);
    }
}
