<?php
/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace humhub\modules\user\tests\codeception\unit;

use humhub\modules\user\models\forms\AccountChangeUsername;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\ModelEvent;

class AccountChangeUsernameTest extends HumHubDbTestCase
{
    /**
     * @dataProvider saveRejections
     */
    public function testRejectedUsernameChange(?string $usernameError): void
    {
        $user = $this->becomeUser('User1');
        $user->on(User::EVENT_BEFORE_UPDATE, static function (ModelEvent $event) use ($user, $usernameError): void {
            if ($usernameError !== null) {
                $user->addError('username', $usernameError);
            }
            $event->isValid = false;
        });

        $form = new AccountChangeUsername(['newUsername' => 'RenamedUser']);

        $this->assertFalse($form->sendChangeUsername());
        $this->assertSame(
            [$usernameError ?? Yii::t('base', 'An unexpected error occurred. If this keeps happening, please contact a site administrator.')],
            $form->getErrors('newUsername'),
        );
        $this->assertSame('User1', $user->username);
        $this->assertSame('User1', User::findOne($user->id)->username);
        $this->assertMailSent(0);
    }

    public static function saveRejections(): array
    {
        return [
            'with a username error' => ['This username was rejected.'],
            'without an error' => [null],
        ];
    }
}
