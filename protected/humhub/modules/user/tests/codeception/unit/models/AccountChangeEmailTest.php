<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\unit\models;

use humhub\modules\user\models\forms\AccountChangeEmail;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class AccountChangeEmailTest extends HumHubDbTestCase
{
    public function testConfirmationLinkUsesBaseUrl()
    {
        // e.g. a forged Host header of the request
        Yii::$app->urlManager->setHostInfo('http://forged-host.example');
        static::becomeUser('User1');

        $model = new AccountChangeEmail(['newEmail' => 'new-user1@example.com']);
        $this->assertTrue($model->sendChangeEmail());

        $this->assertSentEmail(1);
        $text = $this->getYiiModule()->grabLastSentEmail()->getTextBody();
        $this->assertStringContainsString('http://localhost/', $text);
        $this->assertStringNotContainsString('forged-host.example', $text);
    }

    public function testConfirmationLinkKeepsSpecialCharactersOfTheEmail()
    {
        static::becomeUser('User1');

        $model = new AccountChangeEmail(['newEmail' => 'user1+new&test@example.com']);
        $this->assertTrue($model->validate(['newEmail']));
        $this->assertTrue($model->sendChangeEmail());

        $text = $this->getYiiModule()->grabLastSentEmail()->getTextBody();
        $this->assertSame(1, preg_match('/https?:\/\/\S+/', (string) $text, $matches));
        parse_str((string) parse_url($matches[0], PHP_URL_QUERY), $params);
        $this->assertSame('user1+new&test@example.com', $params['email'] ?? null);
    }
}
