<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\access\DelegateAccessValidator;
use humhub\modules\admin\components\Controller;
use humhub\modules\admin\jobs\ReassignGroupDefaultSpaces;
use humhub\modules\admin\models\forms\AddGroupMemberForm;
use humhub\modules\admin\permissions\ManageGroups;
use humhub\modules\queue\helpers\QueueHelper;
use humhub\modules\user\models\forms\EditGroupForm;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\User;
use humhub\modules\user\models\UserPicker;
use Yii;
use yii\db\Query;
use yii\web\ForbiddenHttpException;
use yii\web\HttpException;

/**
 * Group Administration Controller
 *
 * @since 0.5
 */
class GroupController extends Controller
{
    /**
     * @inheritdoc
     */
    public $adminOnly = false;

    public function init(): void
    {
        $this->subLayout = '@admin/views/layouts/user';
        $this->appendPageTitle(Yii::t('AdminModule.base', 'Groups'));

        parent::init();
    }

    /**
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
            ['checkCanManageGroups'],
            ['permissions' => ManageGroups::class, 'actions' => ['manage-permissions', 'delete']],
        ];
    }

    /**
     * Check the current user can manage groups
     *
     * @param array $rule
     * @param DelegateAccessValidator $access
     */
    public function checkCanManageGroups($rule, $access): bool
    {
        if (Yii::$app->user->isAdmin()
            || Yii::$app->user->can(ManageGroups::class)
            || Yii::$app->user->isGroupManager()) {
            return true;
        }

        $access->code = 403;
        return false;
    }

    private function canModifyMembers(): bool
    {
        if (Yii::$app->user->isAdmin() || Yii::$app->user->can(ManageGroups::class)) {
            return true;
        }

        return Yii::$app->user->isGroupManager() && !$this->module->groupManagerCannotModifyMembers;
    }

    /**
     * The group table (`admin\widgets\GroupTable`, its rows from `GET /api/v2/admin/group`)
     */
    public function actionIndex()
    {
        return $this->render('index');
    }

    /**
     * Edits or Creates a user group
     */
    public function actionEdit()
    {
        // Create Group Edit Form
        $group = EditGroupForm::findOne(['id' => Yii::$app->request->get('id')]);

        if (!$group) {
            $group = new EditGroupForm();
        }

        $this->checkGroupAccess($group);

        $wasNew = $group->isNewRecord;

        if ($group->load(Yii::$app->request->post()) && $group->validate() && $group->save()) {
            $this->view->saved();
            if ($wasNew) {
                return $this->redirect([
                    '/admin/group/manage-group-users',
                    'id' => $group->id,
                ]);
            }
            if (!empty($group->updateSpaceMemberships)) {
                $job = new ReassignGroupDefaultSpaces([
                    'groupId' => $group->id,
                    'spaceIds' => $this->getManageableDefaultSpaceIds($group),
                ]);
                if (!QueueHelper::isQueued($job)) {
                    Yii::$app->queue->push($job);
                }

                $this->view->info(Yii::t(
                    'AdminModule.user',
                    'The Space memberships of all group members will be updated. This may take up to several minutes.',
                ));
            }
        }

        $canManage = Yii::$app->user->can(ManageGroups::class);
        $defaultSpaces = $group->getDefaultSpaces();

        // Group managers and users with the ManageGroups permission are allowed to remove
        // default-space associations only for spaces they themselves administer/own (or all with
        // the ManageSpaces permission). Lock the pre-selected spaces they may not remove so the UI
        // doesn't offer a removal control the backend would silently ignore anyway. EditGroupForm::canManageDefaultSpace() is the shared
        // predicate enforced on save, so the lock can't drift apart from the actual rule.
        // SpacePickerField (BasePicker) itself takes care of rendering locked items first.
        $lockedDefaultSpaceGuids = [];
        foreach ($defaultSpaces as $defaultSpace) {
            if (!$group->canManageDefaultSpace($defaultSpace)) {
                $lockedDefaultSpaceGuids[] = $defaultSpace->guid;
            }
        }

        return $this->render('edit', [
            'group' => $group,
            'isCreateForm' => $group->isNewRecord,
            'canManage' => $canManage,
            'defaultSpaces' => $defaultSpaces,
            'lockedDefaultSpaceGuids' => $lockedDefaultSpaceGuids,
        ]);
    }

    public function actionManagePermissions()
    {
        $group = Group::findOne(['id' => Yii::$app->request->get('id')]);

        $this->checkGroupAccess($group);

        if (!$group->isNewRecord) {
            // Save changed permission state
            $return = Yii::$app->user->permissionManager->handlePermissionStateChange($group->id);
        }

        return $return ?? $this->render('permissions', ['group' => $group]);
    }

    /**
     * The members of a group (`admin\widgets\GroupMemberTable`, its rows from
     * `GET /api/v2/admin/group/<id>/member`)
     */
    public function actionManageGroupUsers()
    {
        $group = Group::findOne(['id' => Yii::$app->request->get('id')]);
        $this->checkGroupAccess($group);

        return $this->render('members', ['group' => $group]);
    }

    /**
     * Deletes a group
     *
     * On deletion all group members will be moved to another group.
     */
    public function actionDelete()
    {
        $this->forcePostRequest();
        $group = Group::findOne(['id' => Yii::$app->request->get('id')]);

        $this->checkGroupAccess($group);

        // Double check to be sure the group has no restriction to be deleted:
        if (($deleteRestrictionError = $this->getGroupDeleteRestriction($group)) !== false) {
            $this->view->error($deleteRestrictionError);
            return $this->redirect(['/admin/group/edit', 'id' => $group->id]);
        }

        $group->delete();

        return $this->redirect(['/admin/group']);
    }

    /**
     * The "Add members" dialog of a group's member table (GET), and adding the chosen users (POST).
     */
    public function actionAddMembers()
    {
        if (!$this->canModifyMembers()) {
            throw new ForbiddenHttpException('Cannot add members to the group!');
        }

        $form = new AddGroupMemberForm();

        if (!Yii::$app->request->isPost) {
            $form->groupId = (int)Yii::$app->request->get('id');
            $this->checkGroupAccess($form->getGroup());

            return $this->renderAjax('add-members', ['model' => $form]);
        }

        $form->load(Yii::$app->request->post());

        // Ensure the current user is allowed to manage the group the members are added to
        $this->checkGroupAccess($form->getGroup());

        $url = ['/admin/group/manage-group-users', 'id' => $form->groupId];
        if (!$form->validate() || !$form->save()) {
            return Yii::$app->request->isAjax
                ? $this->renderAjax('add-members', ['model' => $form])
                : $this->redirect($url);
        }

        return Yii::$app->request->isAjax ? $this->htmlRedirect($url) : $this->redirect($url);
    }

    public function actionNewMemberSearch()
    {
        Yii::$app->response->format = 'json';

        $keyword = Yii::$app->request->get('keyword');
        $group = Group::findOne(Yii::$app->request->get('id'));
        $this->checkGroupAccess($group);

        $subQuery = (new Query())->select('*')->from(GroupUser::tableName() . ' g')->where([
            'and',
            'g.user_id=user.id',
            ['g.group_id' => $group->id],
        ]);

        $query = User::find()->visible()->andWhere(['not exists', $subQuery]);

        return UserPicker::filter([
            'keyword' => $keyword,
            'query' => $query,
            'fillUser' => true,
            'fillUserQuery' => $group->getUsers(),
            'disabledText' => Yii::t(
                'AdminModule.user',
                'User is already a member of this group.',
            ),
        ]);
    }

    public function actionAdminUserSearch($keyword, $id)
    {
        $group = Group::findOne(['id' => $id]);
        $this->checkGroupAccess($group);

        return $this->asJson(UserPicker::filter([
            'query' => $group->getUsers(),
            'keyword' => $keyword,
            'fillQuery' => User::find()->visible(),
            'disableFillUser' => false,
        ]));
    }

    /**
     * @param Group $group
     */
    public function checkGroupAccess($group): void
    {
        if (!$group) {
            throw new HttpException(404, Yii::t('AdminModule.user', 'Group not found!'));
        }

        if (!$group->canManage()) {
            throw new HttpException(403, 'No permission to manage this group.');
        }
    }

    /**
     * Returns the ids of the default spaces of the group the current user may manage,
     * see EditGroupForm::canManageDefaultSpace(), or null if he may manage all of them.
     *
     * @param EditGroupForm $group
     * @return int[]|null
     */
    private function getManageableDefaultSpaceIds(EditGroupForm $group): ?array
    {
        $defaultSpaces = $group->getDefaultSpaces();

        $spaceIds = [];
        foreach ($defaultSpaces as $defaultSpace) {
            if ($group->canManageDefaultSpace($defaultSpace)) {
                $spaceIds[] = $defaultSpace->id;
            }
        }

        return count($spaceIds) === count($defaultSpaces) ? null : $spaceIds;
    }

    /**
     * Get a restriction message if the Group cannot be deleted
     *
     * @param Group $group
     * @return string|bool Error message if the Group cannot be deleted, false - if no restrictions to delete the Group
     */
    private function getGroupDeleteRestriction($group)
    {
        if ($group->is_admin_group) {
            return Yii::t('AdminModule.user', 'Administrator group could not be deleted!');
        }

        if ($group->is_default_group) {
            return Yii::t('AdminModule.user', 'Default group can not be deleted!');
        }

        if ($group->is_protected) {
            return Yii::t('AdminModule.user', 'Protected group can not be deleted!');
        }

        return false;
    }
}
