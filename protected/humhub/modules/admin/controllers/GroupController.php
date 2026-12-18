<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\controllers;

use humhub\components\access\ControllerAccess;
use humhub\components\access\DelegateAccessValidator;
use humhub\helpers\DataTypeHelper;
use humhub\modules\admin\components\Controller;
use humhub\modules\admin\jobs\ReassignGroupDefaultSpaces;
use humhub\modules\admin\models\forms\AddGroupMemberForm;
use humhub\modules\admin\models\GroupSearch;
use humhub\modules\admin\models\UserSearch;
use humhub\modules\admin\permissions\ManageGroups;
use humhub\modules\queue\helpers\QueueHelper;
use humhub\modules\user\models\forms\EditGroupForm;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\User;
use humhub\modules\user\models\UserPicker;
use Yii;
use yii\db\Query;
use yii\web\BadRequestHttpException;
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

    public function init()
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
            ['permissions' => ManageGroups::class, 'actions' => ['manage-permissions', 'edit-manager-role', 'delete']],
        ];
    }

    /**
     * Check the current user can manage groups
     *
     * @param array $rule
     * @param DelegateAccessValidator $access
     * @return bool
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
     * List all available user groups
     */
    public function actionIndex()
    {
        $searchModel = new GroupSearch();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        return $this->render('index', [
            'dataProvider' => $dataProvider,
            'searchModel' => $searchModel,
        ]);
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
            } else {
                if (!empty($group->updateSpaceMemberships)) {
                    $job = new ReassignGroupDefaultSpaces(['groupId' => $group->id]);
                    if (!QueueHelper::isQueued($job)) {
                        Yii::$app->queue->push($job);
                    }

                    $this->view->info(Yii::t(
                        'AdminModule.user',
                        'The Space memberships of all group members will be updated. This may take up to several minutes.',
                    ));
                }
            }
        }

        $canManage = Yii::$app->user->can(ManageGroups::class);
        $defaultSpaces = $group->getDefaultSpaces();

        // Group managers (users without the global ManageGroups permission who can only manage
        // this group because they are one of its managers) are allowed to remove default-space
        // associations only for spaces they themselves administer/own. Lock the pre-selected
        // spaces they may not remove so the UI doesn't offer a removal control the backend
        // would silently ignore anyway. EditGroupForm::canManageDefaultSpace() is the shared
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

    public function actionManageGroupUsers()
    {
        $group = Group::findOne(['id' => Yii::$app->request->get('id')]);
        $this->checkGroupAccess($group);

        $searchModel = Yii::createObject(UserSearch::class);
        $searchModel->query = $group->getUsers();
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        return $this->render('members', [
            'dataProvider' => $dataProvider,
            'searchModel' => $searchModel,
            'group' => $group,
            'addGroupMemberForm' => new AddGroupMemberForm(),
            'canManage' => Yii::$app->user->can(ManageGroups::class),
            'canModifyMembers' => $this->canModifyMembers(),
        ]);
    }

    public function actionRemoveGroupUser()
    {
        $this->forcePostRequest();

        if (!$this->canModifyMembers()) {
            throw new ForbiddenHttpException('Cannot delete members from the group!');
        }

        $request = Yii::$app->request;
        $group = Group::findOne(['id' => $request->get('id')]);
        $this->checkGroupAccess($group);

        // A single user only, the group count below must be the one of the removed user
        $userId = DataTypeHelper::filterInt($request->get('userId'));
        if ($userId === null) {
            throw new BadRequestHttpException('Invalid user id!');
        }

        $userGroupsCount = GroupUser::find()
            ->where(['user_id' => $userId])
            ->count();

        $error = '';
        if ($userGroupsCount > 1) {
            if (!$group->removeUser($userId)) {
                $error = Yii::t('AdminModule.user', 'The user cannot be removed from this Group!');
            }
        } else {
            $error = Yii::t('AdminModule.user', 'The user cannot be removed from this Group, as users are required to be assigned to at least one Group.');
        }

        if ($request->isAjax) {
            Yii::$app->response->format = 'json';
            return [
                'success' => $error === '',
                'error' => $error,
            ];
        }

        if ($error) {
            $this->view->error($error);
        }

        return $this->redirect([
            '/admin/group/manage-group-users',
            'id' => $group->id,
        ]);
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

    public function actionEditManagerRole()
    {
        $this->forcePostRequest();

        $group = Group::findOne(Yii::$app->request->post('id'));
        $this->checkGroupAccess($group);

        if ($group->is_admin_group) {
            throw new HttpException(400, 'Cannot edit manager role for admin group');
        }

        $value = Yii::$app->request->post('value');

        if ($value === null) {
            throw new HttpException(
                400,
                Yii::t('AdminModule.user', 'No value found!'),
            );
        }

        $groupUser = $group->getGroupUser(User::findOne(Yii::$app->request->post('userId')));
        if ($groupUser === null) {
            throw new HttpException(
                404,
                Yii::t('AdminModule.user', 'Group user not found!'),
            );
        }

        $groupUser->is_group_manager = (bool)$value;

        return $this->asJson(['success' => $groupUser->save()]);
    }

    public function actionAddMembers()
    {
        $this->forcePostRequest();

        if (!$this->canModifyMembers()) {
            throw new ForbiddenHttpException('Cannot add members to the group!');
        }

        $form = new AddGroupMemberForm();
        $form->load(Yii::$app->request->post());

        // Ensure the current user is allowed to manage the group the members are added to
        $this->checkGroupAccess($form->getGroup());

        if ($form->validate()) {
            $form->save();
        }

        return $this->redirect([
            '/admin/group/manage-group-users',
            'id' => $form->groupId,
        ]);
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

        $result = UserPicker::filter([
            'keyword' => $keyword,
            'query' => $query,
            'fillUser' => true,
            'fillUserQuery' => $group->getUsers(),
            'disabledText' => Yii::t(
                'AdminModule.user',
                'User is already a member of this group.',
            ),
        ]);

        return $result;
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
    public function checkGroupAccess($group)
    {
        if (!$group) {
            throw new HttpException(404, Yii::t('AdminModule.user', 'Group not found!'));
        }

        if (!$group->canManage()) {
            throw new HttpException(403, 'No permission to manage this group.');
        }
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
