<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2015 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\models;

use humhub\components\access\ControllerAccess;
use humhub\components\ActiveRecord;
use humhub\libs\SafeBaseUrl;
use humhub\modules\space\models\Space;
use humhub\modules\user\components\MaintenanceModeGate;
use humhub\modules\user\Module;
use Yii;
use yii\base\InvalidConfigException;
use yii\db\ActiveQuery;
use yii\validators\UniqueValidator;

/**
 * This is the model class for table "user_invite".
 *
 * @property int $id
 * @property int $user_originator_id
 * @property int $space_invite_id
 * @property string $email
 * @property string $source
 * @property string $token
 * @property string $created_at
 * @property int $created_by
 * @property string $updated_at
 * @property int $updated_by
 * @property string $language
 * @property string $firstname
 * @property string $lastname
 * @property string $captcha
 *
 * @property-read Space $space
 * @property-read User|null $originator
 * @property-read User|null $createdBy
 * @property-read User|null $updatedBy
 */
class Invite extends ActiveRecord
{
    public const SOURCE_SELF = 'self';
    public const SOURCE_INVITE = 'invite';
    public const SOURCE_INVITE_BY_LINK = 'invite_by_link';
    public const SCENARIO_INVITE = 'invite';
    public const SCENARIO_INVITE_BY_LINK_FORM = 'invite_by_link_form';
    public const EMAIL_TOKEN_LENGTH = 12;
    public const LINK_TOKEN_LENGTH = 14; // Should be different that EMAIL_TOKEN_LENGTH

    public $captcha;

    /**
     * @var bool
     */
    public $skipCaptchaValidation = false;

    protected ?array $allowedSources = null;

    /**
     * @inheritdoc
     */
    public static function tableName()
    {
        return 'user_invite';
    }

    /**
     * @inheritdoc
     */
    public function rules()
    {
        $rules = [
            [['user_originator_id', 'space_invite_id'], 'integer'],
            [['token'], 'unique'],
            [['firstname', 'lastname'], 'string', 'max' => 255],
            [['source', 'token'], 'string', 'max' => 254],
            [['email'], 'string', 'max' => 150],
            [['language'], 'string', 'max' => 20],
            [['email'], 'required'],
            [['email'], 'unique', 'except' => self::SCENARIO_INVITE_BY_LINK_FORM],
            [['email'], 'email'],
        ];

        // The console application (e.g. a queue worker) has no captcha component
        if (Yii::$app->has('captcha')) {
            $rules[] = [['captcha'], Yii::$app->captcha->getValidatorClass(), 'on' => [self::SCENARIO_INVITE, self::SCENARIO_INVITE_BY_LINK_FORM]];
        }

        return $rules;
    }

    /**
     * @inheritdoc
     */
    public function scenarios()
    {
        $scenarios = parent::scenarios();
        $scenarios[self::SCENARIO_INVITE] = ['email'];
        $scenarios[self::SCENARIO_INVITE_BY_LINK_FORM] = ['email'];

        if ($this->showCaptureInRegisterForm()) {
            $scenarios[self::SCENARIO_INVITE][] = 'captcha';
            $scenarios[self::SCENARIO_INVITE_BY_LINK_FORM][] = 'captcha';
        }

        return $scenarios;
    }

    /**
     * @inheritdoc
     */
    public function attributeLabels()
    {
        return [
            'email' => Yii::t('UserModule.invite', 'Email'),
            'created_at' => Yii::t('UserModule.base', 'Created at'),
            'source' => Yii::t('UserModule.base', 'Source'),
            'language' => Yii::t('base', 'Language'),
        ];
    }

    /**
     * @inheritdoc
     */
    public function beforeSave($insert)
    {
        if ($insert && $this->token == '') {
            $this->token = static::generateToken(self::EMAIL_TOKEN_LENGTH);
        }

        return parent::beforeSave($insert);
    }

    /**
     * Generates a random token which doesn't end with "-" or "_",
     * because such a trailing character is often cut off when a link is auto-detected in texts.
     *
     * @param int $length
     * @return string
     * @since 1.19.3
     */
    public static function generateToken(int $length): string
    {
        do {
            $token = Yii::$app->security->generateRandomString($length);
        } while (!ctype_alnum(substr($token, -1)));

        return $token;
    }

    public function selfInvite()
    {
        if (MaintenanceModeGate::isActive()) {
            Yii::$app->getView()->warn(ControllerAccess::getMaintenanceModeWarningText());
            return false;
        }

        if (!$this->allowSelfInvite()) {
            return false;
        }

        // Check the captcha first, so the response does not depend on whether the e-mail address is registered
        if ($this->isAttributeActive('captcha') && !$this->validate(['captcha'])) {
            return false;
        }

        // Check the e-mail address before it is used to find a user or an invite and as recipient of an e-mail,
        // without the unique rule, because an existing invite is sent again below
        foreach ($this->getActiveValidators('email') as $validator) {
            if (!$validator instanceof UniqueValidator) {
                $validator->validateAttributes($this, ['email']);
            }
        }
        if ($this->hasErrors('email')) {
            return false;
        }

        $this->source = self::SOURCE_SELF;
        $this->language = Yii::$app->language;

        if ($this->isRegisteredUser()) {
            return $this->sendAlreadyRegisteredUserMail();
        }

        // Keep an existing invite, e.g. to a Space, and only send its registration link again
        $existingInvite = Invite::findOne(['email' => $this->email]);
        if ($existingInvite !== null) {
            return $existingInvite->sendSelfInviteMail();
        }

        $transaction = Yii::$app->db->beginTransaction();

        try {
            // The captcha was already checked above, and a code of the Yii captcha is only valid once
            if ($this->validate(array_diff($this->activeAttributes(), ['captcha'])) && $this->save(false)) {
                if (!$this->sendInviteMail()) {
                    throw new InvalidConfigException('Could not send an email.');
                }
                $transaction->commit();

                return true;
            }

            throw new \RuntimeException();
        } catch (\Throwable $e) {
            $transaction->rollBack();

            if (!$e instanceof \RuntimeException) {
                throw $e;
            }
        }

        return false;
    }

    /**
     * Sends the invite e-mail
     *
     * @return bool
     */
    public function sendInviteMail(): bool
    {
        /** @var Module $module */
        $module = Yii::$app->moduleManager->getModule('user');
        $registrationUrl = SafeBaseUrl::to(['/user/registration', 'token' => $this->token], true);

        $result = false;

        // User requested registration link by its self
        if ($this->source === self::SOURCE_SELF || $this->source === self::SOURCE_INVITE_BY_LINK) {
            $result = $this->sendSelfInviteMail();
        } elseif ($this->source === self::SOURCE_INVITE && $this->space !== null) {
            if ($module->sendInviteMailsInGlobalLanguage) {
                Yii::$app->setLanguage(Yii::$app->settings->get('defaultLanguage'));
            }

            $mail = Yii::$app->mailer->compose([
                'html' => '@humhub/modules/user/views/mails/UserInviteSpace',
                'text' => '@humhub/modules/user/views/mails/plaintext/UserInviteSpace',
            ], [
                'originator' => $this->originator,
                'originatorName' => $this->originator->displayName,
                'space' => $this->space,
                'registrationUrl' => $registrationUrl,
            ]);
            $mail->setTo($this->email);
            $mail->setSubject(Yii::t('UserModule.base', 'You\'ve been invited to join {space} on {appName}', ['space' => $this->space->name, 'appName' => Yii::$app->name]));
            $result = $mail->send();

            // Switch back to users language
            Yii::$app->setLanguage(Yii::$app->user->language);
        } elseif ($this->source === self::SOURCE_INVITE) {

            // Switch to systems default language
            if ($module->sendInviteMailsInGlobalLanguage) {
                Yii::$app->setLanguage(Yii::$app->settings->get('defaultLanguage'));
            }

            $mail = Yii::$app->mailer->compose([
                'html' => '@humhub/modules/user/views/mails/UserInvite',
                'text' => '@humhub/modules/user/views/mails/plaintext/UserInvite',
            ], [
                'originator' => $this->originator,
                'originatorName' => $this->originator->displayName,
                'registrationUrl' => $registrationUrl,
            ]);
            $mail->setTo($this->email);
            $mail->setSubject(Yii::t('UserModule.invite', 'You\'ve been invited to join %appName%', ['%appName%' => Yii::$app->name]));
            $result = $mail->send();

            // Switch back to users language
            Yii::$app->setLanguage(Yii::$app->user->language);
        }

        if ($result) {
            // Refresh the updated_at timestamp
            $this->save();
        }

        return $result;
    }

    /**
     * Sends the registration link to a user who requested it
     */
    private function sendSelfInviteMail(): bool
    {
        $mail = Yii::$app->mailer->compose([
            'html' => '@humhub/modules/user/views/mails/UserInviteSelf',
            'text' => '@humhub/modules/user/views/mails/plaintext/UserInviteSelf',
        ], [
            'registrationUrl' => SafeBaseUrl::to(['/user/registration', 'token' => $this->token], true),
        ]);
        $mail->setTo($this->email);
        $mail->setSubject(Yii::t('UserModule.base', 'Welcome to %appName%', ['%appName%' => Yii::$app->name]));

        return $mail->send();
    }

    /**
     * Check if user already registered with the requested email
     *
     * @return bool
     */
    public function isRegisteredUser(): bool
    {
        return User::find()->where(['email' => $this->email])->exists();
    }


    /**
     * Sends e-mail for user which already is registered with requested email
     *
     * @return bool
     */
    public function sendAlreadyRegisteredUserMail(): bool
    {
        $mail = Yii::$app->mailer->compose([
            'html' => '@humhub/modules/user/views/mails/UserAlreadyRegistered',
            'text' => '@humhub/modules/user/views/mails/plaintext/UserAlreadyRegistered',
        ], [
            'passwordRecoveryUrl' => SafeBaseUrl::to(['/user/password-recovery'], true),
        ]);
        $mail->setTo($this->email);
        $mail->setSubject(Yii::t('UserModule.base', 'Welcome to %appName%', ['%appName%' => Yii::$app->name]));

        return $mail->send();
    }

    /**
     * Return user which triggered this invite
     *
     * @return ActiveQuery
     */
    public function getOriginator()
    {
        return $this->hasOne(User::class, ['id' => 'user_originator_id']);
    }

    /**
     * Return space which is involved in this invite
     *
     * @return ActiveQuery
     */
    public function getSpace()
    {
        return $this->hasOne(Space::class, ['id' => 'space_invite_id']);
    }

    /**
     * Allow users to invite themself.
     *
     * @return bool allow self invite
     * @deprecated since 1.19 — use {@see \humhub\modules\user\controllers\AuthController::isSelfRegistrationEnabled()}
     */
    public function allowSelfInvite()
    {
        return \humhub\modules\user\controllers\AuthController::isSelfRegistrationEnabled();
    }

    /**
     * @return bool
     */
    public function showCaptureInRegisterForm()
    {
        return
            !$this->skipCaptchaValidation
             && (Yii::$app->getModule('user')->enableRegistrationFormCaptcha);
    }

    public function getCreatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'created_by']);
    }

    public function getUpdatedBy()
    {
        return $this->hasOne(User::class, ['id' => 'updated_by']);
    }

    public function getAllowedSources(): array
    {
        if ($this->allowedSources === null) {
            $this->allowedSources = [
                self::SOURCE_INVITE => Yii::t('AdminModule.base', 'Invite by email'),
                self::SOURCE_INVITE_BY_LINK => Yii::t('AdminModule.base', 'Invite by link'),
                self::SOURCE_SELF => Yii::t('AdminModule.base', 'Sign up'),
            ];
        }

        return $this->allowedSources;
    }

    public static function filterSource(): array
    {
        return ['source' => array_keys((new static())->getAllowedSources())];
    }
}
