<?php

namespace humhub\modules\admin\models\forms;

use humhub\components\mail\Mailer;
use humhub\helpers\Html;
use humhub\libs\SafeBaseUrl;
use humhub\modules\content\widgets\richtext\converter\RichTextToEmailHtmlConverter;
use humhub\modules\content\widgets\richtext\extensions\file\FileExtension;
use humhub\modules\file\models\File;
use humhub\modules\user\models\User;
use humhub\modules\user\Module;
use Throwable;
use Yii;
use yii\base\InvalidConfigException;
use yii\base\Model;
use yii\db\StaleObjectException;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;

/**
 * @package humhub.forms
 * @since 0.5
 */
class ApproveUserForm extends Model
{
    /**
     * @var User
     */
    public $user;

    /**
     * @var User
     */
    public $users;

    /**
     * @var User
     */
    public $admin;

    /**
     * @var string
     */
    public $subject;

    /**
     * @var string
     */
    public $message;

    /**
     * Is a bulk action on multiple users
     * @var bool
     */
    protected $_isBulkAction = false;

    public const USER_SETTINGS_NB_MSG_SENT = 'approvalNbMessageSent';

    /**
     * @inerhitdoc
     * @param int|string|array $usersId
     * @throws Throwable
     * @throws InvalidConfigException
     */
    public function __construct($usersId)
    {
        $this->admin = Yii::$app->user->getIdentity();

        if (is_array($usersId)) {
            $this->_isBulkAction = true;
        }

        if ($this->_isBulkAction) {
            $this->users = $this->getUsers($usersId);
        } else {
            $users = $this->getUsers([(int)$usersId]);
            $this->user = reset($users);
        }

        parent::__construct([]);
    }

    /**
     * @inerhitdoc
     * @throws InvalidConfigException
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function init(): void
    {
        parent::init();

        if (!$this->_isBulkAction) {
            if (!($this->user instanceof User)) {
                throw new NotFoundHttpException(Yii::t('AdminModule.base', 'User not found!'));
            }

            if ($this->user->status !== User::STATUS_NEED_APPROVAL) {
                throw new NotFoundHttpException(Yii::t('AdminModule.base', 'Invalid user state: {state}', ['state' => $this->user->status]));
            }
        }

        if (!($this->admin instanceof User)) {
            throw new ForbiddenHttpException();
        }

        if (!$this->admin->canManageUsers()) {
            throw new ForbiddenHttpException();
        }
    }

    /**
     * @param array $ids
     * @return array|User|User[]|null
     * @throws Throwable
     * @throws InvalidConfigException
     */
    private function getUsers($ids)
    {
        return User::find()
            ->andWhere(['user.id' => $ids, 'user.status' => User::STATUS_NEED_APPROVAL])
            ->administrableBy($this->admin)->all();
    }

    /**
     * Declares the validation rules.
     * The rules state that username and password are required,
     * and password needs to be authenticated.
     */
    public function rules()
    {
        if ($this->_isBulkAction) {
            return [];
        }

        return [
            [['subject', 'message'], 'required'],
        ];
    }

    /**
     * @inheritDoc
     */
    public function attributeLabels()
    {
        return [
            'subject' => Yii::t('AdminModule.user', 'Subject'),
            'message' => Yii::t('AdminModule.user', 'Message'),
        ];
    }

    /**
     * @inheritdoc
     */
    public function load($data, $formName = null)
    {
        $message = $this->message;

        if (!parent::load($data, $formName)) {
            return false;
        }

        // Files of the mail templates are already published on saving the settings,
        // so only a message edited before sending may contain new files
        if ($this->message !== $message) {
            static::publishMessageFiles($this->message);
        }

        return true;
    }

    /**
     * Sends a message to the user requesting an account
     */
    public function sendMessage(): bool
    {
        if (!$this->message) {
            $this->setSendMessageDefaults();
        }

        if ($this->send()) {
            Yii::$app->settings->user($this->user)->set(
                self::USER_SETTINGS_NB_MSG_SENT,
                static::getNumberMessageSent($this->user->id) + 1,
            );
            return true;
        }

        return false;
    }

    /**
     * Approves user by sending approval mail and updating user status and running initial approval logic.
     */
    public function approve(): bool
    {
        if (!$this->message) {
            $this->setApprovalDefaults();
        }

        if (!$this->validate()) {
            return false;
        }

        $this->user->status = User::STATUS_ENABLED;
        $this->user->setScenario(User::SCENARIO_APPROVE);

        if ($this->user->save() && $this->send()) {
            Yii::$app->settings->user($this->user)->delete(self::USER_SETTINGS_NB_MSG_SENT);
            return true;
        }

        return false;
    }

    /**
     * Declines user by sending denial mail and deleting the user.
     * @throws Throwable
     * @throws StaleObjectException
     */
    public function decline(): bool
    {
        if (!$this->message) {
            $this->setDeclineDefaults();
        }

        if ($this->validate() && $this->send() && $this->user->delete()) {
            Yii::$app->settings->user($this->user)->delete(self::USER_SETTINGS_NB_MSG_SENT);
            return true;
        }

        return false;
    }

    /**
     * @return bool
     */
    public function bulkSendMessage()
    {
        if (!$this->validate()) {
            return false;
        }

        foreach ($this->users as $user) {
            $this->user = $user;
            $this->setSendMessageDefaults();
            $this->sendMessage();
        }

        return true;
    }

    /**
     * @return bool
     */
    public function bulkApprove()
    {
        if (!$this->validate()) {
            return false;
        }

        foreach ($this->users as $user) {
            $this->user = $user;
            $this->setApprovalDefaults();
            $this->approve();
        }

        return true;
    }

    /**
     * @return bool
     */
    public function bulkDecline()
    {
        if (!$this->validate()) {
            return false;
        }

        foreach ($this->users as $user) {
            $this->user = $user;
            $this->setDeclineDefaults();
            $this->decline();
        }

        return true;
    }

    public function send(): bool
    {
        $mail = Yii::$app->mailer->compose(['html' => '@humhub/views/mail/TextOnly'], [
            // The links of the text (e.g. mentions) go to the Base URL, as in the mail views
            'message' => Mailer::runWithBaseUrl(fn() => RichTextToEmailHtmlConverter::process($this->message)),
        ]);
        $mail->setTo($this->user->email);
        $mail->setSubject($this->subject);
        return $mail->send();
    }

    /**
     * Makes images embedded into a message (e.g. pasted into the editor) viewable from email clients.
     *
     * Such uploads are not attached to any record, so only their creator may view them and the daily
     * cron deletes them. A download token doesn't help either: the recipient may be not approved yet
     * or even deleted on decline. So the files of the current user are marked as public and standalone.
     *
     * @param string|null $message rich text
     * @since 1.18.7
     */
    public static function publishMessageFiles(?string $message): void
    {
        if (empty($message) || Yii::$app->user->isGuest) {
            return;
        }

        $guids = [];
        foreach (FileExtension::scanLinkExtension($message, 'file-guid') as $match) {
            if ($match->getExtensionId()) {
                $guids[] = $match->getExtensionId();
            }
        }

        if ($guids === []) {
            return;
        }

        $files = File::find()
            ->where(['guid' => array_unique($guids), 'created_by' => Yii::$app->user->id])
            ->andWhere(['OR', ['object_model' => null], ['object_model' => '']])
            ->andWhere(['OR', ['public' => 0], ['standalone' => 0]]);

        foreach ($files->all() as $file) {
            /** @var File $file */
            $file->updateAttributes(['public' => 1, 'standalone' => 1]);
        }
    }

    /**
     * Sets the subject and message attribute texts for user decline
     * @return void
     */
    public function setSendMessageDefaults(): void
    {
        Yii::$app->i18n->setUserLocale($this->user);

        /** @var Module $module */
        $module = Yii::$app->getModule('user');

        $this->subject = Yii::t(
            'AdminModule.user',
            'About the account request for \'{displayName}\'.',
            ['{displayName}' => Html::encode($this->user->displayName)],
        );

        if (!empty($module->settings->get('auth.registrationSendMessageMailContent'))) {
            $this->message = Yii::t('AdminModule.user', $module->settings->get('auth.registrationSendMessageMailContent'), [
                '{displayName}' => Html::encode($this->user->displayName),
                '{AdminName}' => Html::encode($this->admin->displayName),
            ]);
        } else {
            $this->message = static::getDefaultSendMessageMailContent(
                Html::encode($this->user->displayName),
                Html::encode($this->admin->displayName),
            );
        }

        Yii::$app->i18n->autosetLocale();
    }

    /**
     * Sets the subject and message attribute texts for user approval
     * @return void
     */
    public function setApprovalDefaults(): void
    {
        Yii::$app->i18n->setUserLocale($this->user);

        /** @var Module $module */
        $module = Yii::$app->getModule('user');

        $this->subject = Yii::t(
            'AdminModule.user',
            "Account Request for '{displayName}' has been approved.",
            ['{displayName}' => Html::encode($this->user->displayName)],
        );

        $loginURL = SafeBaseUrl::to(['/user/auth/login'], true);
        $loginLink = Html::a(urldecode($loginURL), $loginURL);
        $userName = Html::encode($this->user->displayName);
        $adminName = Html::encode($this->admin->displayName);

        if (!empty($module->settings->get('auth.registrationApprovalMailContent'))) {
            $this->message = Yii::t('AdminModule.user', $module->settings->get('auth.registrationApprovalMailContent'), [
                '{displayName}' => $userName,
                '{AdminName}' => $adminName,
                '{loginLink}' => $loginLink,
                '{loginURL}' => urldecode($loginURL),
                '{loginUrl}' => urldecode($loginURL),
            ]);
        } else {
            $this->message = static::getDefaultApprovalMessage($userName, $adminName, $loginURL);
        }

        Yii::$app->i18n->autosetLocale();
    }

    /**
     * Sets the subject and message attribute texts for user decline
     * @return void
     */
    public function setDeclineDefaults(): void
    {
        Yii::$app->i18n->setUserLocale($this->user);

        /** @var Module $module */
        $module = Yii::$app->getModule('user');

        $this->subject = Yii::t(
            'AdminModule.user',
            'Account Request for \'{displayName}\' has been declined.',
            ['{displayName}' => Html::encode($this->user->displayName)],
        );

        if (!empty($module->settings->get('auth.registrationDenialMailContent'))) {
            $this->message = Yii::t('AdminModule.user', $module->settings->get('auth.registrationDenialMailContent'), [
                '{displayName}' => Html::encode($this->user->displayName),
                '{AdminName}' => Html::encode($this->admin->displayName),
            ]);
        } else {
            $this->message = static::getDefaultDeclineMessage(
                Html::encode($this->user->displayName),
                Html::encode($this->admin->displayName),
            );
        }

        Yii::$app->i18n->autosetLocale();
    }

    /**
     * Returns the default send message. If not parameters set, the placeholder names are returned.
     *
     * @param string $userDisplayName
     * @param string $adminDisplayName
     * @return string
     */
    public static function getDefaultSendMessageMailContent($userDisplayName = '{displayName}', $adminDisplayName = '{AdminName}')
    {
        return Yii::t(
            'AdminModule.user',
            "Hello {displayName},\n\n"
            . "Your account creation is under review.\n"
            . "Could you tell us the motivation behind your registration?\n\n"
            . "Kind Regards\n"
            . "{AdminName}\n\n",
            [
                '{displayName}' => $userDisplayName,
                '{AdminName}' => $adminDisplayName,
            ],
        );
    }

    /**
     * Returns the default approval message. If not parameters set, the placeholder names are returned.
     *
     * @param string $userDisplayName
     * @param string $adminDisplayName
     * @param string $loginUrl
     * @return string
     */
    public static function getDefaultApprovalMessage($userDisplayName = '{displayName}', $adminDisplayName = '{AdminName}', $loginUrl = '{loginUrl}')
    {
        return Yii::t(
            'AdminModule.user',
            "Hello {displayName},\n\n"
            . "Your account has been activated.\n\n"
            . "Click here to login:\n{loginUrl}\n\n"
            . "Kind Regards\n"
            . "{AdminName}\n\n",
            [
                '{displayName}' => $userDisplayName,
                '{AdminName}' => $adminDisplayName,
                '{loginUrl}' => $loginUrl,
            ],
        );
    }

    /**
     * Returns the default decline message. If not parameters set, the placeholder names are returned.
     *
     * @param string $userDisplayName
     * @param string $adminDisplayName
     * @return string
     */
    public static function getDefaultDeclineMessage($userDisplayName = '{displayName}', $adminDisplayName = '{AdminName}')
    {
        return Yii::t(
            'AdminModule.user',
            "Hello {displayName},\n\n"
            . "Your account request has been declined.\n\n"
            . "Kind Regards\n"
            . "{AdminName}\n\n",
            [
                '{displayName}' => $userDisplayName,
                '{AdminName}' => $adminDisplayName,
            ],
        );
    }

    /**
     * @throws \Throwable
     */
    public static function getNumberMessageSent(int $userId): int
    {
        $user = User::findOne($userId);
        return $user !== null
            ? (int)Yii::$app->settings->user($user)->get(self::USER_SETTINGS_NB_MSG_SENT, 0)
            : 0;
    }

}
