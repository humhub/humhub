<?php

declare(strict_types=1);

namespace tests\codeception\unit\models;

use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\ChallengeOptions;
use AltchaOrg\Altcha\Hasher\Algorithm;
use DateInterval;
use DateTimeImmutable;
use humhub\components\captcha\AltchaCaptcha;
use humhub\components\captcha\AltchaCaptchaValidator;
use humhub\controllers\CaptchaController;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Invite;
use humhub\modules\user\models\User;
use humhub\modules\user\services\InviteRegistrationService;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\captcha\CaptchaAction;
use yii\db\ActiveQuery;

class InviteModelTest extends HumHubDbTestCase
{
    public function testReturnTableName(): void
    {
        $this->assertEquals('user_invite', Invite::tableName());
    }

    public function testReturnArrayOfRules(): void
    {
        $model = new Invite();
        $this->assertIsArray($model->rules());
    }

    public function testValidatesWithoutCaptchaComponent(): void
    {
        Yii::$app->getModule('user')->enableRegistrationFormCaptcha = true;
        $this->assertNotEmpty((new Invite(['scenario' => Invite::SCENARIO_INVITE]))->getActiveValidators('captcha'));

        // Like the console application of a queue worker, which has no captcha component
        Yii::$app->set('captcha', null);

        $model = new Invite(['scenario' => Invite::SCENARIO_INVITE, 'email' => 'invite-without-captcha@example.com']);
        $this->assertEmpty($model->getActiveValidators('captcha'));
        $this->assertTrue($model->validate());
    }

    public function testReturnScenarios(): void
    {
        $model = new Invite();
        $scenarios = $model->scenarios();
        $this->assertIsArray($scenarios);
        $this->assertArrayHasKey('invite', $scenarios);
        $this->assertEquals(['email'], $scenarios['invite']);
    }

    public function testReturnArrayOfAttributeLabels(): void
    {
        $model = new Invite();
        $this->assertIsArray($model->attributeLabels());
    }

    public function testSelfInvite(): void
    {
        $model = new Invite();
        $uniqueEmail = Yii::$app->security->generateRandomString(5) . '@email.com';
        $model->load(['email' => $uniqueEmail], '');
        $this->assertTrue($model->save());

        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', false);
        $this->assertFalse($model->selfInvite());

        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', true);
        $this->assertTrue($model->selfInvite());

        $this->assertSentEmail(1);

        $this->assertEqualsLastEmailSubject(sprintf('Welcome to %s', Yii::$app->name));
    }

    public function testInviteToSpace(): void
    {
        $model = new Invite();
        $uniqueEmail = Yii::$app->security->generateRandomString(5) . '@email.com';
        $user = User::findOne(['username' => 'Admin']);
        $model->load([
            'email' => $uniqueEmail,
            'source' => Invite::SOURCE_INVITE,
            'space_invite_id' => Space::findOne(['name' => 'Space 1'])->id,
            'user_originator_id' => $user->id,
        ], '');
        $this->assertTrue($model->save());

        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', true);
        Yii::$app->user->setIdentity($user);

        $model->sendInviteMail();
        $model->delete();
        $this->assertSentEmail(1);
        $this->assertEqualsLastEmailSubject(sprintf("You've been invited to join %s on %s", $model->space->name, Yii::$app->name));
    }

    public function testInviteOtherUser(): void
    {
        $model = new Invite();
        $uniqueEmail = Yii::$app->security->generateRandomString(5) . '@email.com';
        $user = User::findOne(['username' => 'Admin']);
        $model->load([
            'email' => $uniqueEmail,
            'source' => Invite::SOURCE_INVITE,
            'user_originator_id' => $user->id,
        ], '');
        $this->assertTrue($model->save());

        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', true);
        Yii::$app->user->setIdentity($user);
        $model->sendInviteMail();
        $model->delete();

        $this->assertSentEmail(1);

        $this->assertEqualsLastEmailSubject(sprintf("You've been invited to join %s", Yii::$app->name));
    }

    /**
     * Mailed links must use the configured Base URL, never the host of the current request
     * (a forged Host header)
     */
    public function testMailLinksUseBaseUrl(): void
    {
        Yii::$app->urlManager->setHostInfo('http://forged-host.example');
        $user = User::findOne(['username' => 'Admin']);
        Yii::$app->user->setIdentity($user);

        $sources = [
            [Invite::SOURCE_SELF, null],
            [Invite::SOURCE_INVITE, Space::findOne(['name' => 'Space 1'])->id],
            [Invite::SOURCE_INVITE, null],
        ];
        foreach ($sources as [$source, $spaceId]) {
            $model = new Invite();
            $model->load([
                'email' => Yii::$app->security->generateRandomString(5) . '@email.com',
                'source' => $source,
                'space_invite_id' => $spaceId,
                'user_originator_id' => $user->id,
            ], '');
            $this->assertTrue($model->save());
            $this->assertTrue($model->sendInviteMail());

            $text = $this->getYiiModule()->grabLastSentEmail()->getTextBody();
            $this->assertStringContainsString('http://localhost/', $text);
            $this->assertStringContainsString($model->token, $text);
            $this->assertStringNotContainsString('forged-host.example', $text);
        }

        $model = new Invite(['email' => 'user1@example.com']);
        $this->assertTrue($model->sendAlreadyRegisteredUserMail());

        $text = $this->getYiiModule()->grabLastSentEmail()->getTextBody();
        $this->assertStringContainsString('http://localhost/', $text);
        $this->assertStringNotContainsString('forged-host.example', $text);
    }

    public function testRegistrationByEmailFindsInviteOfTheSameEmailOnly(): void
    {
        $model = new Invite();
        $model->load(['email' => 'ivan@partner.example'], '');
        $this->assertTrue($model->save());

        $this->assertTrue(InviteRegistrationService::createFromRequestOrEmail('ivan@partner.example')->isValid());
        $this->assertTrue(InviteRegistrationService::createFromRequestOrEmail('Ivan@Partner.example')->isValid());

        // The collation utf8mb4_unicode_ci treats them as equal to ivan@partner.example
        foreach (['ivan@pärtner.example', 'ｉvan@partner.example', 'ivan@partner.example '] as $email) {
            $this->assertInstanceOf(\humhub\modules\user\models\Invite::class, Invite::findOne(['email' => $email]), $email);
            $this->assertFalse(InviteRegistrationService::createFromRequestOrEmail($email)->isValid(), $email);
        }

        $this->assertFalse(InviteRegistrationService::createFromRequestOrEmail(null)->isValid());
    }

    public function testReturnOriginatorRelationship(): void
    {
        $model = new Invite();
        $this->assertInstanceOf(ActiveQuery::class, $model->getOriginator());
    }

    public function testReturnSpaceRelationship(): void
    {
        $model = new Invite();
        $this->assertInstanceOf(ActiveQuery::class, $model->getSpace());
    }

    public function testCheckIfSelfInviteAllowed(): void
    {
        $model = new Invite();
        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', false);
        $this->assertFalse((bool)$model->allowSelfInvite());

        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', true);
        $this->assertTrue((bool)$model->allowSelfInvite());
    }

    public function testSelfInviteWithoutCaptcha(): void
    {
        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', true);
        $email = Yii::$app->security->generateRandomString(5) . '@email.com';

        $this->assertTrue($this->createSelfInvite($email)->selfInvite());
        $token = Invite::findOne(['email' => $email])->token;

        // Requesting the registration e-mail again keeps the invite and its token
        $this->assertTrue($this->createSelfInvite($email)->selfInvite());
        $this->assertEquals($token, Invite::findOne(['email' => $email])->token);

        $this->assertTrue($this->createSelfInvite('user1@example.com')->selfInvite());

        $this->assertSentEmail(3);
    }

    public function testSelfInviteKeepsPendingInvite(): void
    {
        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', true);

        $space = Space::findOne(['name' => 'Space 1']);
        $invite = new Invite([
            'email' => Yii::$app->security->generateRandomString(5) . '@email.com',
            'source' => Invite::SOURCE_INVITE,
            'space_invite_id' => $space->id,
            'user_originator_id' => 1,
            'language' => 'de',
        ]);
        $this->assertTrue($invite->save());

        $this->assertTrue($this->createSelfInvite($invite->email)->selfInvite());

        // The invite to the Space is kept, only its registration link is sent again
        $pendingInvite = Invite::findOne(['email' => $invite->email]);
        $this->assertEquals($invite->id, $pendingInvite->id);
        $this->assertEquals($invite->token, $pendingInvite->token);
        $this->assertEquals(Invite::SOURCE_INVITE, $pendingInvite->source);
        $this->assertEquals($space->id, $pendingInvite->space_invite_id);
        $this->assertEquals(1, $pendingInvite->user_originator_id);
        $this->assertEquals('de', $pendingInvite->language);

        $this->assertSentEmail(1);
        $this->assertEqualsLastEmailTo($invite->email);
        $this->assertEqualsLastEmailSubject(sprintf('Welcome to %s', Yii::$app->name));
        $this->assertStringContainsString('token=' . $invite->token, quoted_printable_decode($this->getYiiModule()->grabLastSentEmail()->toString()));
    }

    public function testSelfInviteWithValidCaptcha(): void
    {
        $this->enableAltchaCaptcha();
        $email = Yii::$app->security->generateRandomString(5) . '@email.com';

        $payload = $this->createCaptchaPayload();
        $this->assertTrue($this->createSelfInvite($email, $payload)->selfInvite());
        $this->assertInstanceOf(\humhub\modules\user\models\Invite::class, Invite::findOne(['email' => $email]));

        $this->assertTrue($this->createSelfInvite('user1@example.com', $this->createCaptchaPayload())->selfInvite());

        $this->assertSentEmail(2);

        // A captcha solution can only be used once
        $model = $this->createSelfInvite('user2@example.com', $payload);
        $this->assertFalse($model->selfInvite());
        $this->assertTrue($model->hasErrors('captcha'));
        $this->assertSentEmail(2);
    }

    public function testSelfInviteWithValidYiiCaptcha(): void
    {
        Yii::$app->getModule('user')->enableRegistrationFormCaptcha = true;
        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', true);
        // Without the fixed verify code of the test environment, a code is only valid once
        Yii::$app->controllerMap['captcha'] = InviteModelTestCaptchaController::class;
        $email = Yii::$app->security->generateRandomString(5) . '@email.com';

        $model = $this->createSelfInvite($email);
        $model->captcha = $model->getActiveValidators('captcha')[0]->createCaptchaAction()->getVerifyCode();
        $this->assertTrue($model->selfInvite());
        $this->assertInstanceOf(\humhub\modules\user\models\Invite::class, Invite::findOne(['email' => $email]));
        $this->assertSentEmail(1);
    }

    public function testSelfInviteValidatesCaptchaForRegisteredUser(): void
    {
        $this->enableAltchaCaptcha();

        foreach (['', 'garbage'] as $captcha) {
            $model = $this->createSelfInvite('user1@example.com', $captcha);
            $this->assertFalse($model->selfInvite());
            $this->assertTrue($model->hasErrors('captcha'));
        }

        $this->assertSentEmail(0);
    }

    public function testSelfInviteKeepsPendingInviteOnInvalidCaptcha(): void
    {
        $this->enableAltchaCaptcha();

        $space = Space::findOne(['name' => 'Space 1']);
        $invite = new Invite([
            'email' => Yii::$app->security->generateRandomString(5) . '@email.com',
            'source' => Invite::SOURCE_INVITE,
            'space_invite_id' => $space->id,
            'user_originator_id' => 1,
        ]);
        $this->assertTrue($invite->save());

        $this->assertFalse($this->createSelfInvite($invite->email, 'garbage')->selfInvite());

        $pendingInvite = Invite::findOne(['id' => $invite->id]);
        $this->assertInstanceOf(\humhub\modules\user\models\Invite::class, $pendingInvite);
        $this->assertEquals(Invite::SOURCE_INVITE, $pendingInvite->source);
        $this->assertEquals($space->id, $pendingInvite->space_invite_id);
        $this->assertSentEmail(0);
    }

    public function testSelfInviteRejectsEmailArray(): void
    {
        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', true);

        // Matches the registered user1, and the keys would become the recipients of the "already registered" e-mail
        $email = ['stranger@outside.test' => 'user1@example.com', 'other@outside.test' => 'user1@example.com'];

        $model = $this->createSelfInvite($email);
        $this->assertFalse($model->selfInvite());
        $this->assertTrue($model->hasErrors('email'));

        // Also with a solved captcha
        $this->enableAltchaCaptcha();
        $model = $this->createSelfInvite($email, $this->createCaptchaPayload());
        $this->assertFalse($model->selfInvite());
        $this->assertTrue($model->hasErrors('email'));

        $this->assertSentEmail(0);
    }

    private function createSelfInvite(string|array $email, ?string $captcha = null): Invite
    {
        $model = new Invite();
        $model->scenario = Invite::SCENARIO_INVITE;
        $model->load(['email' => $email, 'captcha' => $captcha], '');

        return $model;
    }

    private function enableAltchaCaptcha(): void
    {
        Yii::$app->set('captcha', ['class' => AltchaCaptcha::class]);
        Yii::$app->getModule('user')->enableRegistrationFormCaptcha = true;
        Yii::$app->getModule('user')->settings->set('auth.anonymousRegistration', true);
    }

    private function createCaptchaPayload(): string
    {
        $altcha = new Altcha(AltchaCaptchaValidator::getHmacKey());
        $challenge = $altcha->createChallenge(new ChallengeOptions(
            algorithm: Algorithm::SHA256,
            maxNumber: 1000,
            expires: (new DateTimeImmutable())->add(new DateInterval('PT5M')),
        ));
        $solution = $altcha->solveChallenge($challenge->challenge, $challenge->salt, Algorithm::SHA256, $challenge->maxNumber);

        return base64_encode(json_encode([
            'algorithm' => $challenge->algorithm,
            'challenge' => $challenge->challenge,
            'number' => $solution->number,
            'salt' => $challenge->salt,
            'signature' => $challenge->signature,
        ]));
    }
}

class InviteModelTestCaptchaController extends CaptchaController
{
    public function actions()
    {
        return ['yii' => ['class' => CaptchaAction::class]];
    }
}
