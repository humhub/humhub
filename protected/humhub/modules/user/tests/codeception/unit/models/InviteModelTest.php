<?php

declare(strict_types=1);

namespace tests\codeception\unit\models;

use humhub\modules\space\models\Space;
use humhub\modules\user\models\Invite;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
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
}
