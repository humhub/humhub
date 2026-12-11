<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\models\forms;

use humhub\compat\HForm;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\GroupUser;
use humhub\modules\user\models\Password;
use humhub\modules\user\models\Profile;
use humhub\modules\user\models\User;
use humhub\modules\user\services\AuthClientUserService;
use humhub\modules\user\services\UserSourceService;
use Yii;
use yii\authclient\ClientInterface;
use yii\helpers\ArrayHelper;
use humhub\modules\user\events\UserEvent;

/**
 * Description of Registration
 *
 * @author luke
 */
class Registration extends HForm
{
    /**
     * @event UserEvent triggered after successful registration via the form flow.
     * Fires only for users created through `Registration::register()` (UI self-registration
     * or AuthClient-driven auto-registration via LocalUserSource / LdapUserSource).
     *
     * For a generic "user was created by any UserSource" hook (covering SCIM and
     * config-driven sources too), use `UserSourceService::EVENT_AFTER_CREATE`.
     */
    public const EVENT_AFTER_REGISTRATION = 'afterRegistration';
    public const EVENT_AFTER_SET_FORM = 'afterSetForm';

    /**
     * @var bool|null require user approval by admin after registration.
     */
    public $enableUserApproval = false;

    private ?User $_user = null;

    private ?Password $_password = null;

    /**
     * @var Group Id
     */
    private ?GroupUser $_groupUser = null;

    /**
     * @var Profile
     */
    private $_profile;

    public function __construct(
        $definition = [],
        $primaryModel = null,
        array $config = [],
        /**
         * @var bool show e-mail field
         */
        private readonly bool $enableEmailField = false,
        /**
         * @var bool show password creation form
         */
        private readonly bool $enablePasswordForm = true,
        /**
         * @var bool show checkbox to force to change password on first log in
         */
        private readonly bool $enableMustChangePassword = false,
    ) {
        parent::__construct($definition, $primaryModel, $config);
    }

    /**
     * @inheritdoc
     */
    public function init()
    {
        if (Yii::$app->getModule('user')->settings->get('auth.needApproval')) {
            $this->enableUserApproval = true;
        } else {
            $this->enableUserApproval = false;
        }

        parent::init();
    }

    /**
     * Builds HForm Definition to automatically build form output
     */
    protected function setFormDefinition()
    {
        if (!isset($this->definition['elements']) || !is_array($this->definition['elements'])) {
            $this->definition['elements'] = [];
        }
        $this->definition['elements']['User'] = $this->getUserFormDefinition();
        $this->definition['elements']['GroupUser'] = $this->getGroupFormDefinition();
        if ($this->enablePasswordForm) {
            $this->definition['elements']['Password'] = $this->getPasswordFormDefinition();
        }
        $this->definition['elements']['Profile'] = array_merge(
            ['type' => 'form'],
            $this->getProfile()->getFormDefinition(),
        );
        $this->definition['buttons'] = [
            'save' => [
                'type' => 'submit',
                'class' => 'btn btn-primary',
                'label' => Yii::t('UserModule.auth', 'Create account'),
            ],
        ];
    }

    /**
     * Create User Model form fields required for registration
     *
     * @return array form definition
     */
    protected function getUserFormDefinition()
    {
        $form = [
            'type' => 'form',
            'title' => Yii::t('UserModule.auth', 'Account'),
            'elements' => [],
        ];

        $managed = $this->getManagedAttributes();

        $form['elements']['username'] = [
            'type' => 'text',
            'class' => 'form-control',
            'maxlength' => 25,
            'htmlOptions' => ['autocomplete' => 'username'],
            'readonly' => in_array('username', $managed, true),
        ];
        $form['elements']['time_zone'] = [
            'type' => 'hidden',
            'maxlength' => 25,
        ];
        if ($this->enableEmailField) {
            $form['elements']['email'] = [
                'type' => 'email',
                'class' => 'form-control',
                'htmlOptions' => ['autocomplete' => 'email'],
                'readonly' => in_array('email', $managed, true),
            ];
        }

        return $form;
    }

    /**
     * Managed attributes from the UserSource that owns the new user (LDAP, SCIM…).
     * Empty when the user has no source yet — i.e. anonymous self-registration
     * via the form. Used to render source-owned fields (username, email) as
     * readonly so the user can see what was pre-filled without overriding it.
     */
    private function getManagedAttributes(): array
    {
        $sourceId = $this->getUser()->user_source;
        if (!is_string($sourceId) || $sourceId === '') {
            return [];
        }

        $collection = Yii::$app->userSourceCollection ?? null;
        if ($collection === null || !$collection->hasUserSource($sourceId)) {
            return [];
        }

        return $collection->getUserSource($sourceId)->getManagedAttributes();
    }

    /**
     * Create Password Model form fields required for registration
     *
     * @return array form definition
     */
    protected function getPasswordFormDefinition()
    {
        $form = [
            'type' => 'form',
            'elements' => [
                'newPassword' => [
                    'type' => 'password',
                    'class' => 'form-control',
                    'maxlength' => 255,
                    'htmlOptions' => ['autocomplete' => 'new-password'],
                ],
                'newPasswordConfirm' => [
                    'type' => 'password',
                    'class' => 'form-control',
                    'maxlength' => 255,
                    'htmlOptions' => ['autocomplete' => 'new-password'],
                ],
            ],
        ];

        if ($this->enableMustChangePassword) {
            $form['elements']['mustChangePassword'] = [
                'type' => 'checkbox',
                'class' => 'form-control',
            ];
        }

        return $form;
    }

    protected function getGroupFormDefinition()
    {
        $groupModels = Group::getRegistrationGroups($this->getUser());

        $isDropdown = Yii::$app->getModule('user')->settings->get('auth.showRegistrationUserGroup') && count($groupModels) > 1;
        $groupFieldType = $isDropdown
            ? 'dropdownlist'
            : 'hidden'; // TODO: Completely hide the element instead of current <input type="hidden">

        $groupIdDefinition = [
            'label' => Yii::t('UserModule.auth', 'Group'),
            'type' => $groupFieldType,
            'class' => 'form-control',
            'items' => ArrayHelper::map($groupModels, 'id', 'name'),
        ];

        if ($isDropdown) {
            $groupIdDefinition['prompt'] = Yii::t('UserModule.auth', 'Select');
        } else {
            $groupIdDefinition['value'] = Yii::$app->getModule('user')->getDefaultGroupId();
        }

        return [
            'type' => 'form',
            'elements' => [
                'group_id' => $groupIdDefinition,
            ],
        ];
    }

    /**
     * Set models User, Profile, GroupUser and Password to Form
     */
    public function setModels(): void
    {
        $this->models['User'] = $this->getUser();
        $this->models['Profile'] = $this->getProfile();
        $this->models['GroupUser'] = $this->getGroupUser();
        if ($this->enablePasswordForm) {
            $this->models['Password'] = $this->getPassword();
            if (!isset($this->models['Password']->mustChangePassword)) {
                // Enable the checkbox by default on new user form:
                $this->models['Password']->mustChangePassword = true;
            }
        }
    }

    /**
     * @inheritdoc
     */
    public function validate()
    {
        $groupUser = $this->models['GroupUser'];

        // Only skip group validation when the selector is not shown as a dropdown.
        // When a dropdown is visible, the user must actively select a group.
        $groupFieldType = $this->definition['elements']['GroupUser']['elements']['group_id']['type'] ?? 'hidden';
        if ($groupFieldType !== 'dropdownlist') {
            // Group assignment is optional when not shown as a dropdown
            unset($this->models['GroupUser']);
        }

        $status = parent::validate();
        $this->models['GroupUser'] = $groupUser;

        return $status;
    }

    public function setForm(): void
    {
        $this->setFormDefinition();
        $this->setModels();
        $this->trigger(static::EVENT_AFTER_SET_FORM);
    }

    /**
     * Registers users
     *
     * @return bool state
     */
    public function register(?ClientInterface $authClient = null)
    {
        if (!$this->validate()) {
            return false;
        }

        $this->models['User']->language = Yii::$app->i18n->getAllowedLanguage();
        if ($this->enableUserApproval) {
            $this->models['User']->status = User::STATUS_NEED_APPROVAL;
            $this->models['User']->registrationGroupId = $this->models['GroupUser']->group_id;
        }

        if (!empty($this->models['GroupUser']->group_id)) {
            // Skip adding of the user to a default group if some group is already selected on the registration form
            $this->models['User']->allowAssignDefaultGroup(false);
        }

        if ($this->models['User']->save()) {
            // Save User Profile
            $this->models['Profile']->user_id = $this->models['User']->id;
            $this->models['Profile']->save();

            $this->models['User']->populateRelation('profile', $this->models['Profile']);

            if ($this->models['GroupUser']->validate()) {
                $this->models['GroupUser']->user_id = $this->models['User']->id;
                $this->models['GroupUser']->save();
            }

            if ($this->enablePasswordForm) {
                // Save User Password
                $this->models['Password']->user_id = $this->models['User']->id;
                $this->models['Password']->setPassword($this->models['Password']->newPassword);
                if ($this->models['Password']->save()
                    && $this->enableMustChangePassword) {
                    $this->models['User']->setMustChangePassword($this->models['Password']->mustChangePassword);
                }
            }

            if ($authClient instanceof ClientInterface) {
                (new AuthClientUserService($this->models['User']))->add($authClient);
            }

            UserSourceService::triggerAfterCreate($this->models['User']);
            $this->trigger(self::EVENT_AFTER_REGISTRATION, new UserEvent(['user' => $this->models['User']]));

            return true;
        }

        return false;
    }

    /**
     * Returns User model
     *
     * @return User
     */
    public function getUser()
    {
        if (!$this->_user instanceof User) {
            $this->_user = new User();
            if ($this->enableEmailField) {
                $this->_user->scenario = 'registration_email';
            } else {
                $this->_user->scenario = 'registration';
            }
        }

        return $this->_user;
    }

    /**
     * Returns Profile model
     *
     * @return Profile
     */
    public function getProfile()
    {
        if ($this->_profile === null) {
            $this->_profile = $this->getUser()->profile;
            $this->_profile->scenario = 'registration';
            // Inverse-populate the user relation. Without this, Profile->user
            // resolves via the hasOne(user_id) query and returns null for a
            // not-yet-saved user — Profile::scenarios() / getFormDefinition()
            // would then never see the UserSource and treat every managed
            // attribute (LDAP firstname, etc.) as a writable registration field.
            $this->_profile->populateRelation('user', $this->getUser());
        }

        return $this->_profile;
    }

    /**
     * Returns Password model
     *
     * @return Password
     */
    public function getPassword()
    {
        if (!$this->_password instanceof Password) {
            $this->_password = new Password();
            $this->_password->scenario = 'registration';
        }

        return $this->_password;
    }

    /**
     * Returns Password model
     *
     * @return Password
     */
    public function getGroupUser()
    {
        if (!$this->_groupUser instanceof GroupUser) {
            $this->_groupUser = new GroupUser();
            $this->_groupUser->scenario = GroupUser::SCENARIO_REGISTRATION;

            // assign default value for group_id
            $registrationGroups = Group::getRegistrationGroups($this->getUser());
            if (count($registrationGroups) === 1) {
                $this->_groupUser->group_id = $registrationGroups[0]->id;
            }
        }

        return $this->_groupUser;
    }


    public function getErrors()
    {
        $errors = [];

        if ($this->models['User']->hasErrors()) {
            $errors = array_merge($errors, $this->models['User']->getErrors());
        }

        if ($this->models['Profile']->hasErrors()) {
            $errors = array_merge($errors, $this->models['Profile']->getErrors());
        }

        return $errors;
    }
}
