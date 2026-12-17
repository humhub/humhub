<?php

declare(strict_types=1);

namespace tests\codeception\unit;

use humhub\helpers\Html;
use humhub\modules\admin\models\forms\ApproveUserForm;
use humhub\modules\admin\models\forms\AuthenticationSettingsForm;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\web\NotFoundHttpException;

class ApproveUserFormTest extends HumHubDbTestCase
{
    /**
     * @var User
     */
    public $unapprovedUser;

    public function _before(): void
    {
        Yii::$app->getModule('user')->settings->set('auth.needApproval', 1);
        $this->unapprovedUser = User::findOne(['id' => 6]);
    }

    public function testDefaultSendMessage(): void
    {
        $this->becomeUser('Admin');
        $form = new ApproveUserForm($this->unapprovedUser->id);
        $form->setSendMessageDefaults();
        $this->assertEquals("Hello UnApproved User,\n\nYour account creation is under review.\nCould you tell us the motivation behind your registration?\n\n"
            . "Kind Regards\nAdmin Tester\n\n", $form->message);

        $settings = new AuthenticationSettingsForm();
        $this->assertEquals(ApproveUserForm::getDefaultSendMessageMailContent(), $settings->registrationSendMessageMailContent);
    }

    public function testSendMessageIsSentInUserLanguage(): void
    {
        $testLanguage = 'de';
        $currentLanguage = Yii::$app->language;
        Yii::$app->setLanguage($testLanguage);
        $admin = User::findOne(['username' => 'Admin']);
        $emailMessage = ApproveUserForm::getDefaultSendMessageMailContent($this->unapprovedUser->displayName, $admin->displayName);
        Yii::$app->setLanguage($currentLanguage);

        $this->becomeUser('Admin');

        $this->unapprovedUser->setAttribute('language', $testLanguage);

        $form = new ApproveUserForm($this->unapprovedUser->id);
        $form->user->setAttribute('language', $testLanguage);
        $form->setSendMessageDefaults();
        $this->assertEquals($emailMessage, $form->message);
    }

    public function testOverwrittenSendMessage(): void
    {
        $this->becomeUser('Admin');

        $this->setSendMessage('Hey {displayName}, {AdminName} has a question about your account creation.');

        $form = new ApproveUserForm($this->unapprovedUser->id);
        $form->setSendMessageDefaults();
        $this->assertEquals("Hey UnApproved User, Admin Tester has a question about your account creation.", $form->message);
    }

    public function testDefaultApproveMessage(): void
    {
        $this->becomeUser('Admin');
        $form = new ApproveUserForm($this->unapprovedUser->id);
        $form->setApprovalDefaults();
        $this->assertEquals("Hello UnApproved User,\n\nYour account has been activated.\n\n"
            . "Click here to login:\nhttp://localhost/index-test.php?r=user%2Fauth%2Flogin\n\n"
            . "Kind Regards\nAdmin Tester\n\n", $form->message);

        $settings = new AuthenticationSettingsForm();
        $this->assertEquals(ApproveUserForm::getDefaultApprovalMessage(), $settings->registrationApprovalMailContent);
    }

    public function testSaveDefaultInUserLanguageDoesNotOverwrite(): void
    {
        $this->becomeUser('Admin');
        Yii::$app->user->getIdentity()->setAttribute('language', 'de');
        Yii::$app->i18n->setUserLocale(Yii::$app->user->getIdentity());

        $this->assertEquals(
            'Hallo {displayName},

Dein Konto wurde aktiviert.

Klicke hier um dich einzuloggen:
{loginUrl}

Mit freundlichen Grüßen
{AdminName}',
            ApproveUserForm::getDefaultApprovalMessage(),
        );

        $this->setApprovalMessage(ApproveUserForm::getDefaultApprovalMessage());

        Yii::$app->user->getIdentity()->setAttribute('language', 'en-US');
        Yii::$app->i18n->setUserLocale(Yii::$app->user->getIdentity());

        $this->testDefaultApproveMessage();
    }

    public function testOverwrittenApproveMessage(): void
    {
        $this->becomeUser('Admin');

        $this->setApprovalMessage('Hey {displayName} your account was approved by {AdminName}, please click {loginLink}');

        $form = new ApproveUserForm($this->unapprovedUser->id);
        $form->setApprovalDefaults();
        $this->assertEquals("Hey UnApproved User your account was approved by Admin Tester, please click <a href=\"http://localhost/index-test.php?r=user%2Fauth%2Flogin\">http://localhost/index-test.php?r=user/auth/login</a>", $form->message);
    }

    public function testApprovedMessageIsSentInUserLanguage(): void
    {
        $this->becomeUser('Admin');

        $this->unapprovedUser->setAttribute('language', 'de');

        $form = new ApproveUserForm($this->unapprovedUser->id);
        $form->user->setAttribute('language', 'de');
        $form->setApprovalDefaults();
        $this->assertEquals("Hallo UnApproved User,

Dein Konto wurde aktiviert.

Klicke hier um dich einzuloggen:
http://localhost/index-test.php?r=user%2Fauth%2Flogin

Mit freundlichen Grüßen
Admin Tester", $form->message);
    }

    public function testDeclineMessageIsSentInUserLanguage(): void
    {
        $this->becomeUser('Admin');

        $this->unapprovedUser->setAttribute('language', 'de');

        $form = new ApproveUserForm($this->unapprovedUser->id);
        $form->user->setAttribute('language', 'de');
        $form->setDeclineDefaults();
        $this->assertEquals("Hallo UnApproved User,

Deine Registrierungsanfrage wurde abgelehnt.

Mit freundlichen Grüßen
Admin Tester", $form->message);
    }

    public function testDefaultDeclineMessage(): void
    {
        $this->becomeUser('Admin');
        $form = new ApproveUserForm($this->unapprovedUser->id);
        $form->setDeclineDefaults();
        $this->assertEquals("Hello UnApproved User,\n\n"
            . "Your account request has been declined.\n\n"
            . "Kind Regards\n"
            . "Admin Tester\n\n", $form->message);

        $settings = new AuthenticationSettingsForm();
        $this->assertEquals(ApproveUserForm::getDefaultDeclineMessage(), $settings->registrationDenialMailContent);
    }

    public function testOverwrittenDeclineMessage(): void
    {
        $this->becomeUser('Admin');

        $this->setDenialMessage('Hey {displayName} your account was declined by {AdminName}.');

        $form = new ApproveUserForm($this->unapprovedUser->id);
        $form->setDeclineDefaults();
        $this->assertEquals("Hey UnApproved User your account was declined by Admin Tester.", $form->message);
    }

    public function testAdminCanSendMessageToUnapprovedUser(): void
    {
        $this->becomeUser('Admin');
        $form = new ApproveUserForm($this->unapprovedUser->id);
        $this->assertTrue($form->sendMessage());
        $this->assertSendMessage();
    }

    public function testAdminCanApproveUnapprovedUser(): void
    {
        $this->becomeUser('Admin');
        $form = new ApproveUserForm($this->unapprovedUser->id);
        $this->assertTrue($form->approve());
        $this->assertApproved();
    }

    public function testApprovalMailLinksToTheBaseUrl(): void
    {
        $this->becomeUser('Admin');
        // the admin approves on another host the installation answers to
        Yii::$app->urlManager->setHostInfo('http://other-host.example');

        $form = new ApproveUserForm($this->unapprovedUser->id);
        $form->setApprovalDefaults();
        // a mention, which the mail links to the profile
        $form->message .= '[Admin](mention:01e50e0d-82cd-41fc-8b0c-552392f5839c "Admin")';
        $this->assertTrue($form->approve());

        $mail = $this->getYiiModule()->grabLastSentEmail();
        $html = $mail->getSymfonyEmail()->getHtmlBody();
        $text = (string)$mail->getSymfonyEmail()->getTextBody();
        $this->assertStringNotContainsString('other-host.example', $form->message);
        $this->assertStringNotContainsString('other-host.example', $html);
        $this->assertStringNotContainsString('other-host.example', $text);
        $this->assertSame('http://other-host.example', Yii::$app->urlManager->getHostInfo());

        // the links of the Base URL "http://localhost" of the test configuration
        Yii::$app->urlManager->setHostInfo('http://localhost');
        $this->assertStringContainsString('http://localhost/index-test.php?r=user%2Fauth%2Flogin', $html);
        $this->assertStringContainsString(Html::encode(User::findOne(['username' => 'Admin'])->createUrl(null, [], true)), $html);
    }

    public function testAdminCanDeclineUnapprovedUser(): void
    {
        $this->becomeUser('Admin');
        $form = new ApproveUserForm($this->unapprovedUser->id);
        $this->assertTrue($form->decline());
        $this->assertDeclined();
    }

    public function testApprovedUserCanNotBeApproved(): void
    {
        $this->becomeUser('Admin');
        try {
            $form = new ApproveUserForm(2);
            $form->approve();
            $this->assertFalse(true);
        } catch (NotFoundHttpException) {
            $this->assertTrue(true);
        }
    }

    public function testApprovedUserCanNotBeDeclined(): void
    {
        $this->becomeUser('Admin');
        try {
            $form = new ApproveUserForm(2);
            $form->decline();
            $this->assertFalse(true);
        } catch (NotFoundHttpException) {
            $this->assertTrue(true);
        }
    }

    public function testGroupManagerCanSendMessageUnapprovedUser(): void
    {
        // User2 is group_manager of group 3, UnApproved User is member of group 3
        $this->becomeUser('User2');
        $form = new ApproveUserForm($this->unapprovedUser->id);
        $this->assertTrue($form->sendMessage());
        $this->assertSendMessage();
    }

    public function testGroupManagerCanApproveUnapprovedUser(): void
    {
        // User2 is group_manager of group 3, UnApproved User is member of group 3
        $this->becomeUser('User2');
        $form = new ApproveUserForm($this->unapprovedUser->id);
        $this->assertTrue($form->approve());
        $this->assertApproved();
    }

    public function testNonGroupManagerCannotApproveUnapprovedUser(): void
    {
        // User2 is group_manager of group 3, UnApproved User is member of group 3
        $this->becomeUser('User1');

        try {
            $form = new ApproveUserForm($this->unapprovedUser->id);
            $form->approve();
            $this->assertFalse(true);
        } catch (NotFoundHttpException) {
            $this->assertTrue(true);
        }

        $this->assertUnapproved();
    }

    public function testNonGroupManagerCannotSendMessageUnapprovedUser(): void
    {
        // User2 is group_manager of group 3, UnApproved User is member of group 3
        $this->becomeUser('User1');

        try {
            $form = new ApproveUserForm($this->unapprovedUser->id);
            $form->sendMessage();
            $this->assertFalse(true);
        } catch (NotFoundHttpException) {
            $this->assertTrue(true);
        }
    }

    public function testNonGroupManagerCannotDeclineUnapprovedUser(): void
    {
        // User2 is group_manager of group 3, UnApproved User is member of group 3
        $this->becomeUser('User1');

        try {
            $form = new ApproveUserForm($this->unapprovedUser->id);
            $form->decline();
            $this->assertFalse(true);
        } catch (NotFoundHttpException) {
            $this->assertTrue(true);
        }

        $this->assertUnapproved();
    }

    private function assertSendMessage(?User $user = null): void
    {
        if (!$user instanceof User) {
            $user = $this->unapprovedUser;
        }

        $this->assertMailSent(1);
        $this->assertEqualsLastEmailSubject('About the account request for \'UnApproved User\'.');
        $this->assertEqualsLastEmailTo($user->email);
    }

    private function assertDeclined(?User $user = null): void
    {
        if (!$user instanceof User) {
            $user = $this->unapprovedUser;
        }

        $this->assertMailSent(1);
        $this->assertEqualsLastEmailSubject('Account Request for \'UnApproved User\' has been declined.');
        $this->assertEqualsLastEmailTo($user->email);
        $this->assertNull(User::findOne(['id' => $this->unapprovedUser->id]));
    }

    private function assertUnapproved(?User $user = null): void
    {
        if (!$user instanceof User) {
            $user = $this->unapprovedUser;
        }

        $user = User::findOne(['id' => $user->id]);
        $this->assertEquals(User::STATUS_NEED_APPROVAL, $user->status);
    }

    private function assertApproved(?User $user = null): void
    {
        if (!$user instanceof User) {
            $user = $this->unapprovedUser;
        }

        $this->assertMailSent(1);
        $this->assertEqualsLastEmailSubject('Account Request for \'UnApproved User\' has been approved.');
        $this->assertEqualsLastEmailTo($user->email);
        $user = User::findOne(['id' => $user->id]);
        $this->assertEquals(User::STATUS_ENABLED, $user->status);
    }

    private function setSendMessage(string $message): void
    {
        $authSettings = new AuthenticationSettingsForm();
        $authSettings->registrationSendMessageMailContent = $message;
        $this->assertTrue($authSettings->save());
    }

    private function setApprovalMessage($message): void
    {
        $authSettings = new AuthenticationSettingsForm();
        $authSettings->registrationApprovalMailContent = $message;
        $this->assertTrue($authSettings->save());
    }

    private function setDenialMessage(string $message): void
    {
        $authSettings = new AuthenticationSettingsForm();
        $authSettings->registrationDenialMailContent = $message;
        $this->assertTrue($authSettings->save());
    }

}
