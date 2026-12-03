<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user;

use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\space\models\Space;
use humhub\modules\user\components\PeopleDetailsTemplate;
use humhub\modules\user\models\Group;
use humhub\modules\user\permissions\CanMention;
use humhub\widgets\Icon;
use Yii;

/**
 * User Module
 */
class Module extends \humhub\components\Module
{
    /**
     * @inheritdoc
     */
    public $controllerNamespace = 'humhub\modules\user\controllers';

    /**
     * @var bool option to translate all invite mails except self invites to the default language (true) or user language (false)
     */
    public $sendInviteMailsInGlobalLanguage = true;

    /**
     * @var bool default state of remember me checkbox on login page
     */
    public $loginRememberMeDefault = true;

    /**
     * @var int number of seconds that the user can remain in logged-in status if remember me is clicked on login
     */
    public $loginRememberMeDuration = 2592000;

    /**
     * @var string redirect url after logout (if not set, home url will be used)
     */
    public $logoutUrl = null;

    /**
     * @since 1.14
     * @var string|array|null the route for password recovery
     */
    public $passwordRecoveryRoute = ['/user/password-recovery'];

    /**
     * @var string the default route for user profiles
     */
    public $profileDefaultRoute = null;

    /**
     * @var int the default pagination size of the user list lightbox
     * @see widgets\UserListBox
     */
    public $userListPaginationSize = 8;

    /**
     * @var bool allow admin users to modify user profile image and banner
     * @since 1.2
     * @see widgets\ProfileHeader
     */
    public $adminCanChangeUserProfileImages = false;

    /**
     * @var string Regular expression to check username characters
     * @note Example to allow more characters: /^[\p{L}\d_\-@#$%^&*\(\)\[\]\{\}+=<>:;,.?!|~"\'\\\\]+$/iu
     * @since 1.8
     */
    public $validUsernameRegexp = '/^[\p{L}\d_\-@\.]+$/iu';

    /**
     * @var int maximum username length
     * @since 1.3
     */
    public $maximumUsernameLength = 50;

    /**
     * @var int minimum username length
     * @since 1.2
     */
    public $minimumUsernameLength = 4;

    /**
     * @var callable a callback that returns the user displayName
     * @since 1.2
     */
    public $displayNameCallback = null;

    /**
     * @var callable a callback that returns the user displayName sub text
     */
    public $displayNameSubCallback = null;

    /**
     * @var bool defines if the user following is disabled or not.
     * @since 1.2
     */
    public $disableFollow = false;

    /**
     * The default classes of {@see self::$cardButtonClasses}.
     */
    private const DEFAULT_CARD_BUTTON_CLASSES = [
        'friendClass' => 'btn btn-primary',
        'friendStateClass' => 'btn btn-light',
        'friendPendingClass' => 'btn btn-ghost',
        'friendTogglerClass' => 'btn btn-light',
        'friendGroupClass' => 'btn-group',
        'followClass' => 'btn btn-accent',
        'followingClass' => 'btn btn-light',
        'placeholderClass' => 'btn btn-light',
    ];

    /**
     * @var array the classes of the buttons of every user card (`UserCard.vue`, the People
     * directory's included) — the `FriendshipButton` (`friendClass` of "add friend",
     * `friendStateClass` of the states that follow — received request, friends —,
     * `friendPendingClass` of the sent request, `friendTogglerClass` and `friendGroupClass` of the
     * received request's dropdown), the `UserFollowButton` (`followClass`, `followingClass`) and
     * the disabled placeholder shown while the viewer's state loads (`placeholderClass`): the
     * design system's user card — Add friend primary, Follow accent, Pending ghost, the other
     * states light (the defaults). A theme or a module may change any of them in the module
     * configuration — the keys given replace the defaults, the others stay, e.g.
     * `'modules' => ['user' => ['cardButtonClasses' => ['followClass' => 'btn btn-primary']]]`; a
     * module adding a card action may add a class of its own. See {@see self::getCardConfig()}.
     * @since 1.20
     */
    public array $cardButtonClasses = [];

    /**
     * @var bool defines mark user e-mail field as required
     * @since 1.2.2
     */
    public $emailRequired = true;

    /**
     * @var array profile field names to keep after user soft deletion
     * @since 1.3
     */
    public $softDeleteKeepProfileFields = ['firstname', 'lastname'];

    /**
     * @var bool include user contents on profile stream
     * @since 1.5
     */
    public $includeAllUserContentsOnProfile = true;

    /**
     * @var array defines empty additional rules for password validation
     */
    public $passwordStrength = [];

    /**
     * Password hint to display in the registration and password changing forms
     * E.g.: 'Minimum 8 characters, at least one uppercase letter, one lowercase letter and one number'
     * Can be translated via the `UserModule.base` file (see https://docs.humhub.org/docs/admin/translations#overwrite-translation-messages)
     * If empty, no hint will be displayed, except if the passwordStrength has only one rule.
     * @var null|string
     * @since 1.17
     */
    public $passwordHint = null;

    /**
     * @var bool disable profile stream
     * @since 1.6
     */
    public $profileDisableStream = false;

    /**
     * Account login blocking times after attempted incorrect logins.
     * Format: Number of tries => Time delay in seconds.
     * @since 1.8
     * @var int[]
     */
    public $failedLoginDelayTimes = [
        // No delay for less than 3 failed attempts
        2 => 10,
        6 => 20,
    ];


    /**
     * @var array Forbidden names to register
     * @since 1.11
     */
    public $forbiddenUsernames = [];

    /**
     * @var string include user's email address in searches
     * @since 1.11
     */
    public $includeEmailInSearch = true;

    /**
     * Reduce filters based on already active filters
     * @var bool
     * @since 1.16
     */
    public $peopleEnableNestedFilters = true;

    /**
     * @var string|null Twig template of the details of the People cards, shown below the profile fields
     * selected in the People settings ("Information 1-3"), which can be set to "None" to show the template only.
     * Each visible profile field is available by its internal name (formatted, HTML encoded), its raw value
     * under `raw`. The template renders one HTML block, line breaks are up to the template, e.g.
     * ```
     * {{ city }}<br>
     * <a href="https://example.com/?room={{ raw.room|url_encode }}" target="_blank">{{ room }}</a>
     * ```
     * @see PeopleDetailsTemplate
     * @since 1.19.1
     */
    public ?string $peopleCardDetailsTemplate = null;

    /**
     * @var string[] Twig tags allowed in the template of "Template" profile fields, which are rendered in a sandbox
     * @see \humhub\modules\user\models\fieldtype\Template
     * @since 1.19.1
     */
    public array $profileFieldTemplateAllowedTags = ['apply', 'for', 'if', 'set', 'verbatim', 'with'];

    /**
     * @var string[] Twig filters allowed in the template of "Template" profile fields.
     * The `raw` filter is not allowed by default, as the profile field values must stay HTML encoded.
     * @see \humhub\modules\user\models\fieldtype\Template
     * @since 1.19.1
     */
    public array $profileFieldTemplateAllowedFilters = [
        'abs', 'batch', 'capitalize', 'column', 'date', 'date_modify', 'default', 'e', 'escape', 'filter',
        'find', 'first', 'format', 'join', 'json_encode', 'keys', 'last', 'length', 'lower', 'map', 'merge',
        'nl2br', 'number_format', 'reduce', 'replace', 'reverse', 'round', 'shuffle', 'slice', 'sort',
        'split', 'striptags', 'title', 'trim', 'upper', 'url_encode',
    ];

    /**
     * @var string[] Twig functions allowed in the template of "Template" profile fields
     * @see \humhub\modules\user\models\fieldtype\Template
     * @since 1.19.1
     */
    public array $profileFieldTemplateAllowedFunctions = ['cycle', 'date', 'max', 'min', 'random', 'range'];

    /**
     * Should the login form be displayed. This can be deactivated, e.g. to display only SSO providers.
     * With the parameter `?showLoginForm=1` the login form can still be displayed as a fallback.
     *
     * @since 1.16
     * @var bool
     */
    public $showLoginForm = true;

    /**
     * Should the registration form be displayed. This can be deactivated, e.g. to display only SSO providers.
     * With the parameter `?showRegistrationForm=1` the registration form can still be displayed as a fallback.
     *
     * @since 1.16
     * @var bool
     */
    public $showRegistrationForm = true;


    /**
     * Allow new user registrations from the following AuthClient IDs even if "User Registration" is deactivated.
     *
     * @since 1.16
     * @var string[]
     */
    public $allowUserRegistrationFromAuthClientIds = [];

    /**
     * @var bool Include captcha in registration form
     * @since 1.17
     */
    public $enableRegistrationFormCaptcha = true;

    /**
     * @inheritdoc
     */
    public function getPermissions($contentContainer = null)
    {
        if ($contentContainer instanceof models\User) {
            $permissions = [
                new permissions\ViewAboutPage(),
            ];

            if (Yii::$app->getModule('friendship')->isFriendshipEnabled()) {
                $permissions[] = new permissions\CanMention();
            }

            return $permissions;
        } elseif ($contentContainer instanceof Space) {
            return [];
        }

        return [
            new permissions\PeopleAccess(),
        ];
    }

    /**
     * @inheritdoc
     */
    public function getName()
    {
        return Yii::t('UserModule.base', 'User');
    }

    /**
     * The `user.card` config of a page with user cards, registered by
     * {@see \humhub\components\EntityCardAssets::register()}: the button classes
     * ({@see self::$cardButtonClasses}), the rendered icons, and which of following and friendship
     * the platform offers.
     *
     * @return array{buttons: array, icons: array, followEnabled: bool, friendshipEnabled: bool}
     * @since 1.20
     */
    public function getCardConfig(): array
    {
        return [
            'buttons' => array_merge(self::DEFAULT_CARD_BUTTON_CLASSES, $this->cardButtonClasses),
            'icons' => [
                'check' => Icon::get('check')->asString(),
                'plus' => Icon::get('plus')->asString(),
                'clock' => Icon::get('clock')->asString(),
                'hourglass' => Icon::get('hourglass')->asString(),
                'times' => Icon::get('x')->asString(),
            ],
            'followEnabled' => !$this->disableFollow,
            'friendshipEnabled' => Yii::$app->getModule('friendship')->isFriendshipEnabled(),
        ];
    }

    /**
     * @inheritdoc
     */
    public function getPasswordStrength()
    {
        if (empty($this->passwordStrength)) {
            $this->passwordStrength = $this->getDefaultPasswordStrength();
        }
        return $this->passwordStrength;
    }

    /**
     * @return array the default rules for password validation
     * @since 1.6.5
     */
    private function getDefaultPasswordStrength()
    {
        return [
            '/^.{5,255}$/' => Yii::t('UserModule.base', 'Password needs to be at least {chars} characters long.', ['chars' => 5]),
        ];
    }

    /**
     * @inheritdoc
     */
    public function isCustomPasswordStrength()
    {
        return $this->getDefaultPasswordStrength() !== $this->getPasswordStrength();
    }

    public function getPasswordHint(): ?string
    {
        if ($this->passwordHint) {
            return Yii::t('UserModule.base', $this->passwordHint);
        }
        // If only one rule, display it as hint
        $passwordStrength = $this->getPasswordStrength();
        if ($passwordStrength && count($passwordStrength) === 1) {
            $firstRule = reset($passwordStrength);
            return $firstRule ?: null;
        }
        return null;
    }

    /**
     * Get default group
     * @return Group
     */
    public function getDefaultGroup()
    {
        return Group::findOne(['is_default_group' => 1, 'is_admin_group' => 0]);
    }

    /**
     * Get default group id
     * @return int|null
     */
    public function getDefaultGroupId()
    {
        $defaultGroup = $this->getDefaultGroup();
        return $defaultGroup ? $defaultGroup->id : null;
    }

    /**
     * Set default group
     * @param int
     */
    public function setDefaultGroup($id)
    {
        $group = Group::findOne(['id' => $id]);
        if ($group && !$group->is_admin_group && !$group->is_default_group) {
            $group->is_default_group = 1;
            $group->save();
        }
    }

    /**
     * Check the blocking users is allowed
     *
     * @return bool
     */
    public function allowBlockUsers(): bool
    {
        return (bool)$this->settings->get('auth.blockUsers', true);
    }

    /**
     * Checks if user can be mentioned
     *
     * @param ContentActiveRecord $object
     * @return bool can like
     */
    public function canMention($object)
    {
        //        $content = $object->content;

        //        if(!isset($content->container)) {
        //            return false;
        //        }

        if ($object->permissionManager->can(CanMention::class)) {
            return true;
        }

        return false;
    }
}
