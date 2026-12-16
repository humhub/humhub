<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\admin\controllers;

use humhub\helpers\Html;
use humhub\compat\HForm;
use humhub\components\access\ControllerAccess;
use humhub\components\export\ArrayColumn;
use humhub\components\export\DateTimeColumn;
use humhub\components\export\SpreadsheetExport;
use humhub\modules\admin\components\Controller;
use humhub\modules\admin\models\forms\PasswordEditForm;
use humhub\modules\admin\models\forms\UserDeleteForm;
use humhub\modules\admin\models\forms\UserEditForm;
use humhub\modules\admin\models\UserSearch;
use humhub\modules\admin\permissions\ManageGroups;
use humhub\modules\admin\permissions\ManageSettings;
use humhub\modules\admin\permissions\ManageUsers;
use humhub\modules\admin\widgets\UserEditMenu;
use humhub\modules\admin\widgets\UserDetail;
use humhub\modules\admin\components\UserTable;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\GroupUser;
use humhub\widgets\modal\ListModal;
use humhub\modules\user\models\forms\Invite as InviteForm;
use humhub\modules\user\models\forms\Registration;
use humhub\modules\user\models\Invite;
use humhub\modules\user\models\Profile;
use humhub\modules\user\models\ProfileField;
use humhub\modules\user\models\User;
use humhub\modules\user\services\UserSourceService;
use humhub\modules\user\services\LinkRegistrationService;
use Yii;
use yii\base\Exception;
use yii\db\Query;
use yii\web\HttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * User management
 *
 * @since 0.5
 */
class UserController extends Controller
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
        parent::init();

        $this->appendPageTitle(Yii::t('AdminModule.base', 'Users'));
        $this->subLayout = '@admin/views/layouts/user';
    }

    /**
     * @inheritdoc
     */
    protected function getAccessRules()
    {
        return [
            [ControllerAccess::RULE_LOGGED_IN_ONLY],
            ['checkCanManageUsers'],
        ];
    }

    public function checkCanManageUsers($rule, $access): bool
    {
        if ($this->getPermissionRedirectUrl($this->action->id) === null) {
            $access->code = 403;
            return false;
        }

        return true;
    }

    /**
     * Get a redirect URL depending on the requested action and current user permissions
     */
    private function getPermissionRedirectUrl(string $actionId = 'index'): ?string
    {
        if (Yii::$app->user->can([ManageUsers::class, ManageGroups::class])) {
            return 'list';
        }

        if ($actionId === 'index') {
            if (Yii::$app->user->can(ManageSettings::class)) {
                return '/admin/authentication';
            }

            if (Yii::$app->user->isGroupManager()) {
                return '/admin/approval';
            }
        }

        return null;
    }

    public function actionIndex()
    {
        if ($redirectUrl = $this->getPermissionRedirectUrl()) {
            return $this->redirect([$redirectUrl]);
        }

        $this->forbidden();
        return null;
    }

    /**
     * Returns a List of Users
     */
    public function actionList()
    {
        $searchModel = Yii::createObject(UserSearch::class);
        $searchModel->status = User::STATUS_ENABLED;
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);
        $showPendingRegistrations = Invite::find()->where(Invite::filterSource())->exists()
            && Yii::$app->user->can([ManageUsers::class, ManageGroups::class]);

        return $this->render('list', [
            'dataProvider' => $dataProvider,
            'searchModel' => $searchModel,
            'showPendingRegistrations' => $showPendingRegistrations,
        ]);
    }

    /**
     * Edits a user, on the pills of the card ([[UserEditMenu]]): the account and, with `?tab=profile`, the profile
     *
     * One action for both, so what guards or adjusts this action (e.g. via [[HForm::EVENT_AFTER_INIT]]) covers each.
     *
     * @return string
     * @throws HttpException
     */
    public function actionEdit()
    {
        $user = UserEditForm::findOne(['id' => Yii::$app->request->get('id')]);

        if ($user === null) {
            throw new HttpException(404, Yii::t('AdminModule.user', 'User not found!'));
        }

        // A ManageUsers/ManageGroups holder must never be able to edit a System
        // Administrator's account (e.g. take it over by changing its e-mail).
        $this->checkUserAccess($user);

        $tab = Yii::$app->request->get('tab', UserEditMenu::TAB_ACCOUNT);

        $user->initGroupSelection();

        if ($user->canEditAdminFields()) {
            $user->scenario = User::SCENARIO_EDIT_ADMIN;
            $user->profile->scenario = Profile::SCENARIO_EDIT_ADMIN;
        }

        $profile = $user->profile;

        if ($user->canEditPassword()) {
            if (!($password = PasswordEditForm::findOne(['user_id' => $user->id]))) {
                $password = new PasswordEditForm();
                $password->user_id = $user->id;
            }
            $password->mustChangePassword = $user->mustChangePassword();
        }

        // Build Form Definition
        $definition = [];
        $definition['elements'] = [];
        // Add User Form
        $definition['elements']['User'] = [
            'type' => 'form',
            'elements' => [
                'id' => [
                    'type' => 'text',
                    'class' => 'form-control',
                    'readonly' => true,
                ],
                'username' => [
                    'type' => 'text',
                    'class' => 'form-control',
                    'maxlength' => 25,
                    'readonly' => !UserSourceService::getForUser($user)->canChangeUsername(),
                ],
                'email' => [
                    'type' => 'text',
                    'class' => 'form-control',
                    'maxlength' => 100,
                    'readonly' => !UserSourceService::getForUser($user)->canChangeEmail(),
                ],
                'groupSelection' => [
                    'id' => 'user_edit_groups',
                    'type' => 'multiselectdropdown',
                    'items' => UserEditForm::getGroupItems(),
                    'options' => [
                        'data-placeholder' => Yii::t('AdminModule.user', 'Select Groups'),
                        'data-placeholder-more' => Yii::t('AdminModule.user', 'Add Groups...'),
                        'data-tags' => 'false',
                    ],
                    'maxSelection' => 250,
                    'isVisible' => Yii::$app->user->can(new ManageGroups()),
                ],
            ],
        ];

        if ($user->canEditAdminFields()) {
            $definition['elements']['User']['elements']['status'] = [
                'type' => 'dropdownlist',
                'class' => 'form-control',
                'items' => User::getStatusOptions(false),
            ];

            $definition['elements']['User']['elements']['visibility'] = [
                'type' => 'dropdownlist',
                'class' => 'form-control',
                'items' => User::getVisibilityOptions(),
            ];
        }

        // Change Password Form
        if ($user->canEditPassword()) {
            $definition['elements']['Password'] = [
                'type' => 'form',
                'title' => Yii::t('AdminModule.user', 'Password'),
                'collapsible' => true,
                'elements' => [
                    'newPassword' => [
                        'type' => 'password',
                        'class' => 'form-control',
                        'maxlength' => 45,
                        'htmlOptions' => ['autocomplete' => 'new-password'],
                    ],
                    'newPasswordConfirm' => [
                        'type' => 'password',
                        'class' => 'form-control',
                        'maxlength' => 45,
                        'htmlOptions' => ['autocomplete' => 'new-password'],
                    ],
                    'mustChangePassword' => [
                        'type' => 'checkbox',
                        'class' => 'form-control',
                        'label' => Yii::t('UserModule.base', 'Force password change upon next login'),
                    ],
                ],
            ];
        }

        // Add Profile Form: the categories that have fields, each a group of the accordion
        $categories = array_filter(
            $profile->getFormDefinition()['elements'],
            fn(array $category): bool => !empty($category['elements']),
        );
        if ($categories !== []) {
            $definition['elements']['Profile'] = [
                'type' => 'form',
                'elements' => array_map(fn($category): array => $category + ['collapsible' => true], $categories),
            ];
        }

        // Get Form Definition
        $definition['buttons'] = [
            'save' => [
                'type' => 'submit',
                'label' => Yii::t('AdminModule.user', 'Save'),
                'class' => 'btn btn-primary',
            ],

        ];

        if ($user->canEditAdminFields() && !$user->isCurrentUser()) {
            $definition['buttons']['delete'] = [
                'type' => 'submit',
                'label' => Yii::t('AdminModule.user', 'Delete'),
                'class' => 'btn btn-danger',
            ];
        }

        $form = new HForm($definition);
        $form->models['User'] = $user;
        $form->models['Profile'] = $profile;
        if ($user->canEditPassword()) {
            $form->models['Password'] = $password;
        }

        // The definition as modules left it (HForm::EVENT_AFTER_INIT) decides on the pills
        $showProfile = isset($form->definition['elements']['Profile']);
        if ($tab === UserEditMenu::TAB_PROFILE && $showProfile) {
            unset($form->definition['elements']['User'], $form->definition['elements']['Password']);
            unset($form->definition['buttons']['delete']);
        } elseif ($tab === UserEditMenu::TAB_ACCOUNT) {
            unset($form->definition['elements']['Profile']);
        } else {
            throw new NotFoundHttpException();
        }
        // Only the parts on this pill are validated and saved, so e.g. an empty required profile field
        // does not block saving the account
        foreach (array_keys($form->models) as $part) {
            if (!isset($form->definition['elements'][$part])) {
                unset($form->models[$part]);
            }
        }

        if ($form->submitted('save') && $form->validate()) {
            if (isset($form->models['Password'])) {
                if (!empty($password->newPassword)) {
                    $password->setPassword($password->newPassword);
                } elseif ($user->canEditAdminFields()) {
                    // Allow admin to save user without password
                    unset($form->models['Password']);
                }
                $user->setMustChangePassword($password->mustChangePassword);
            }
            if ($form->save()) {
                if ($tab === UserEditMenu::TAB_PROFILE) {
                    // As the user's own profile page does, e.g. for the virtual profile fields
                    User::findOne(['id' => $user->id])->save();
                }
                $this->view->saved();
                return $this->redirect(Yii::$app->request->getUrl());
            }
        }

        if ($form->submitted('delete')) {
            return $this->redirect(['delete', 'id' => $user->id]);
        }

        if ($tab === UserEditMenu::TAB_ACCOUNT) {
            $this->groupAccountFields($form);
        } elseif (!$profile->hasErrors()) {
            // The first profile category starts open, or the ones with an error (see FormFieldsCollapsible)
            $first = array_key_first($form->definition['elements']['Profile']['elements']);
            $form->definition['elements']['Profile']['elements'][$first]['open'] = true;
        }

        return $this->render('edit', [
            'hForm' => $form,
            'user' => $user,
            'tabs' => new UserEditMenu(['user' => $user, 'showProfile' => $showProfile]),
        ]);
    }

    /**
     * Shows the fields of the pill "Account" as the groups of an accordion: "General" (open at first), "Access &
     * Visibility" (groups, status, visibility) and "Password"
     *
     * Only for the output: while the form is loaded, validated and saved, the definition keeps the structure modules
     * adjust on [[HForm::EVENT_AFTER_INIT]] (e.g. `['User']['elements']['status']`).
     */
    private function groupAccountFields(HForm $form): void
    {
        $elements = &$form->definition['elements'];
        if (!isset($elements['User'])) {
            return;
        }

        $fields = $elements['User']['elements'];
        $access = array_intersect_key($fields, array_flip(['groupSelection', 'status', 'visibility']));
        if (array_filter($access, fn(array $field) => $field['isVisible'] ?? true) === []) {
            $access = [];
        }

        $groups = [
            'general' => [
                'type' => 'form',
                'title' => Yii::t('AdminModule.user', 'General'),
                'collapsible' => true,
                'open' => true,
                'elements' => array_diff_key($fields, $access),
            ],
        ];
        if ($access !== []) {
            $groups['access'] = [
                'type' => 'form',
                'title' => Yii::t('AdminModule.user', 'Access & Visibility'),
                'collapsible' => true,
                'elements' => $access,
            ];
        }
        // Inside `User`, so the groups join into one accordion; the fields keep their model
        if (isset($elements['Password'], $form->models['Password'])) {
            $groups['Password'] = $elements['Password'];
        }
        unset($elements['Password']);

        $elements['User']['elements'] = $groups;
    }

    /**
     * Shows the form of a new user as two groups of an accordion, both open: "Account" (with the group and the
     * password) and "Profile" (the fields of all profile categories)
     *
     * Only for the output, as [[groupAccountFields()]]: modules adjust the definition on
     * [[Registration::EVENT_AFTER_SET_FORM]] in the structure of the registration.
     */
    private function groupNewUserFields(Registration $form): void
    {
        $elements = &$form->definition['elements'];
        if (!isset($elements['User'])) {
            return;
        }

        // Inside `User`, so the fields keep their model
        foreach (['GroupUser', 'Password'] as $part) {
            if (isset($elements[$part])) {
                $elements['User']['elements'][$part] = $elements[$part];
                unset($elements[$part]);
            }
        }
        $elements['User']['collapsible'] = true;
        $elements['User']['open'] = true;

        if (isset($elements['Profile'])) {
            $fields = [];
            foreach ($elements['Profile']['elements'] ?? [] as $name => $element) {
                if (($element['type'] ?? null) === 'form') {
                    $fields += $element['elements'] ?? [];
                } else {
                    $fields[$name] = $element;
                }
            }
            $elements['Profile'] = [
                'type' => 'form',
                'title' => Yii::t('AdminModule.user', 'Profile'),
                'collapsible' => true,
                'open' => true,
                'elements' => $fields,
            ];
        }
    }

    public function actionAdd()
    {
        $registration = new Registration(enableEmailField: true, enableMustChangePassword: true);
        $registration->enableUserApproval = false;
        $registration->setForm();

        if ($registration->submitted('save') && $registration->register()) {
            return $this->redirect(['edit', 'id' => $registration->getUser()->id]);
        }

        $this->groupNewUserFields($registration);
        $invite = new InviteForm(['target' => LinkRegistrationService::TARGET_ADMIN]);

        return $this->render('add', [
            'hForm' => $registration,
            'canInviteByEmail' => $invite->canInviteByEmail(),
            'canInviteByLink' => $invite->canInviteByLink(),
        ]);
    }

    /**
     * Deletes a user permanently
     * @throws HttpException
     */
    public function actionDelete($id)
    {
        $user = User::findOne(['id' => $id]);

        $this->checkUserAccess($user);

        if ($user->isCurrentUser()) {
            throw new HttpException(400, Yii::t('AdminModule.user', 'You cannot delete yourself!'));
        }

        $model = new UserDeleteForm(['user' => $user]);
        if ($model->load(Yii::$app->request->post()) && $model->performDelete()) {
            $this->view->info(Yii::t('AdminModule.user', 'User deletion process queued.'));
            return $this->redirect(['list']);
        }
        return $this->render('delete', ['model' => $model]);
    }

    public function checkUserAccess(?User $user = null)
    {
        if (!$user instanceof User) {
            throw new HttpException(404, Yii::t('AdminModule.user', 'User not found!'));
        }

        if ($user->isSystemAdmin() && !Yii::$app->user->isAdmin()) {
            throw new HttpException(403);
        }
    }

    /**
     * The detail of a user in the user table (`admin\widgets\UserDetail`)
     *
     * @since 1.20
     */
    public function actionDetail($id)
    {
        return $this->renderAjaxContent(UserDetail::widget(['user' => $this->findManageableUser($id)]));
    }

    /**
     * The dialog of all groups of a user, from the detail's "Show all"
     *
     * @since 1.20
     */
    public function actionGroups($id)
    {
        $user = $this->findManageableUser($id);
        $memberships = UserDetail::groupMemberships($user);
        $shown = array_slice($memberships, 0, ListModal::LIMIT);
        $memberCounts = GroupUser::find()->select(['count' => 'COUNT(*)', 'group_id'])
            ->where(['group_id' => array_map(static fn(GroupUser $membership): int => $membership->group_id, $shown)])
            ->groupBy('group_id')->indexBy('group_id')->column();
        $canManageGroups = Yii::$app->user->can(ManageGroups::class);

        return $this->renderAjaxContent(ListModal::widget([
            'title' => Yii::t('AdminModule.user', '<strong>Groups</strong> of {name}', ['name' => Html::encode($user->displayName)]),
            'entries' => array_map(static fn(GroupUser $membership): array => UserDetail::groupItem($membership, $canManageGroups) + [
                'meta' => Yii::t('AdminModule.user', '{count, plural, =1{1 member} other{# members}}', ['count' => (int)($memberCounts[$membership->group_id] ?? 0)]),
            ], $shown),
            'total' => count($memberships),
        ]));
    }

    /**
     * The dialog of all Spaces of a user the viewer may see, from the detail's "Show all"
     *
     * @since 1.20
     */
    public function actionSpaces($id)
    {
        $user = $this->findManageableUser($id);
        $query = UserDetail::spaceQuery($user);
        $spaces = (clone $query)->limit(ListModal::LIMIT)->all();
        $memberCounts = Membership::find()->select(['count' => 'COUNT(*)', 'space_id'])
            ->where(['space_id' => array_map(static fn(Space $space): int => $space->id, $spaces), 'status' => Membership::STATUS_MEMBER])
            ->groupBy('space_id')->indexBy('space_id')->column();

        return $this->renderAjaxContent(ListModal::widget([
            'title' => Yii::t('AdminModule.user', '<strong>Spaces</strong> of {name}', ['name' => Html::encode($user->displayName)]),
            'entries' => array_map(static fn(Space $space): array => UserDetail::spaceItem($space) + [
                'meta' => Yii::t('AdminModule.user', '{count, plural, =1{1 member} other{# members}}', ['count' => (int)($memberCounts[$space->id] ?? 0)]),
            ], $spaces),
            'total' => (int)$query->count(),
        ]));
    }

    private function findManageableUser($id): User
    {
        $user = User::findOne(['id' => $id]);
        if ($user === null) {
            throw new NotFoundHttpException(Yii::t('AdminModule.user', 'User not found!'));
        }
        if (!(new UserTable())->canManage($user)) {
            $this->forbidden();
        }

        return $user;
    }

    /**
     * Redirect to user profile
     *
     * @param int $id
     * @return \yii\base\Response the response
     * @throws HttpException
     */
    public function actionViewProfile($id)
    {
        $user = User::findOne(['id' => $id]);
        if ($user === null) {
            throw new HttpException(404);
        }

        return $this->redirect($user->getUrl());
    }

    public function actionEnable($id)
    {
        $this->forcePostRequest();

        $user = User::findOne(['id' => $id]);

        $this->checkUserAccess($user);

        $user->status = User::STATUS_ENABLED;
        $user->save();

        return $this->redirect(['list']);
    }

    public function actionDisable($id)
    {
        $this->forcePostRequest();

        $user = User::findOne(['id' => $id]);

        $this->checkUserAccess($user);

        $user->status = User::STATUS_DEACTIVATED;
        $user->save();

        return $this->redirect(['list']);
    }

    /**
     * Redirect to user profile
     *
     * @param int $id
     * @return \yii\base\Response the response
     * @throws HttpException
     */
    public function actionImpersonate($id)
    {
        $this->forcePostRequest();

        $user = User::findOne(['id' => $id]);

        $this->checkUserAccess($user);

        if (!Yii::$app->user->impersonation->start($user)) {
            throw new HttpException(403);
        }

        return $this->goHome();
    }

    /**
     * Export user list as csv or xlsx
     * @param string $format supported format by phpspreadsheet
     * @return Response
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     * @throws Exception
     */
    public function actionExport($format)
    {
        $searchModel = Yii::createObject(UserSearch::class);
        $dataProvider = $searchModel->search(Yii::$app->request->queryParams);

        $exporter = new SpreadsheetExport([
            'dataProvider' => $dataProvider,
            'columns' => $this->collectExportColumns(),
            'resultConfig' => [
                'fileBaseName' => 'humhub_user',
                'writerType' => $format,
            ],
        ]);

        return $exporter->export()->send();
    }

    /**
     * Return array with columns for data export
     */
    private function collectExportColumns(): array
    {
        $userColumns = [
            'id',
            'guid',
            'status',
            'username',
            'email',
            'user_source',
            [
                'class' => ArrayColumn::class,
                'attribute' => 'tags',
            ],
            'language',
            'time_zone',
            [
                'class' => DateTimeColumn::class,
                'attribute' => 'created_at',
            ],
            'created_by',
            [
                'class' => DateTimeColumn::class,
                'attribute' => 'updated_at',
            ],
            'updated_by',
            [
                'class' => DateTimeColumn::class,
                'attribute' => 'last_login',
            ],
            'visibility',
        ];

        $profileColumns = (new Query())
            ->select(['CONCAT(\'profile.\', internal_name)'])
            ->from(ProfileField::tableName())
            ->orderBy(['profile_field_category_id' => SORT_ASC, 'sort_order' => SORT_ASC])
            ->column();

        return array_merge($userColumns, $profileColumns);
    }
}
