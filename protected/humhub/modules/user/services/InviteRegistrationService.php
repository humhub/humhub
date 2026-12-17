<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2023 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\services;

use humhub\modules\user\helpers\AuthHelper;
use humhub\modules\user\models\forms\Registration;
use humhub\modules\user\models\Invite;
use Yii;

/**
 * InviteRegistrationService is responsible for registrations (Global or by Space) using a mail invite.
 *
 * @since 1.15
 */
final readonly class InviteRegistrationService
{
    public function __construct(private ?string $token)
    {
    }

    public static function createFromRequestOrEmail(?string $email): InviteRegistrationService
    {
        $token = (string)Yii::$app->request->get('token');

        if (!$token) {
            $invite = Invite::findOne(['email' => $email]);
            // The database collation also finds the invite of an address that only looks alike
            $token = $invite !== null && AuthHelper::isSameIdentifier($invite->email, $email) ? $invite->token : null;
        }

        return new InviteRegistrationService($token);
    }

    public function isValid(): bool
    {
        return ($this->getInvite() instanceof Invite);
    }

    private function getInvite(): ?Invite
    {
        return Invite::findOne(['token' => $this->token]);
    }

    public function populateRegistration(Registration $registration): void
    {
        $invite = $this->getInvite();
        if ($invite instanceof Invite) {
            if (Yii::$app->request->post('ChooseLanguage') === null) {
                Yii::$app->setLanguage($invite->language);
            }
            $registration->getUser()->email = $invite->email;
        }
    }

}
