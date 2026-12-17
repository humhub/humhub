<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\user\tests\codeception\unit;

use humhub\helpers\Html;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Invite;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\helpers\Url;

/**
 * An invite mail links to the "Base URL" (`http://localhost` in the test configuration), not to the host of the
 * request that sends it.
 */
class InviteMailLinksTest extends HumHubDbTestCase
{
    private const OTHER_HOST = 'http://other-host.example';

    public function testInviteMailLinksToTheBaseUrl(): void
    {
        $this->assertInviteMailLinksToTheBaseUrl(null);
    }

    public function testSpaceInviteMailLinksToTheBaseUrl(): void
    {
        $this->assertInviteMailLinksToTheBaseUrl(Space::findOne(['name' => 'Space 1']));
    }

    private function assertInviteMailLinksToTheBaseUrl(?Space $space): void
    {
        $originator = User::findOne(['username' => 'Admin']);
        $this->becomeUser('Admin');
        $profileUrl = $originator->createUrl('/user/profile', [], true);
        $imageUrl = $originator->image->getUrl(null, true);
        $homeUrl = Url::to(['/'], true);

        $invite = new Invite([
            'email' => 'invited@example.com',
            'source' => Invite::SOURCE_INVITE,
            'space_invite_id' => $space?->id,
            'user_originator_id' => $originator->id,
        ]);
        $this->assertTrue($invite->save());

        // the user invites on another host the installation answers to
        Yii::$app->urlManager->setHostInfo(self::OTHER_HOST);
        $this->assertTrue($invite->sendInviteMail());

        $mail = $this->getYiiModule()->grabLastSentEmail();
        $html = $mail->getSymfonyEmail()->getHtmlBody();
        $text = (string)$mail->getSymfonyEmail()->getTextBody();
        $this->assertStringContainsString('href="' . $homeUrl . '"', $html);
        $this->assertStringContainsString('href="' . $profileUrl . '"', $html);
        $this->assertStringContainsString('src="' . $imageUrl . '"', $html);
        $this->assertSame(self::OTHER_HOST, Yii::$app->urlManager->getHostInfo());

        // The registration link is built by the invite before the mail is rendered
        $registrationUrl = Url::to(['/user/registration', 'token' => $invite->token], true);
        foreach ([$html, $text] as $body) {
            $body = str_replace([$registrationUrl, Html::encode($registrationUrl)], '', $body);
            $this->assertStringNotContainsString('other-host.example', $body);
        }
    }
}
