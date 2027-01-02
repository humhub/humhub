<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2023 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

/**
 * @noinspection PhpIllegalPsrClassPathInspection
 */

declare(strict_types=1);

namespace tests\codeception\_support;

use Codeception\Configuration;
use Codeception\Test\Unit;
use humhub\components\db\AfterCommit;
use humhub\libs\BasePermission;
use humhub\modules\activity\tests\codeception\fixtures\ActivityFixture;
use humhub\modules\content\components\ContentContainerPermissionManager;
use humhub\modules\content\tests\codeception\fixtures\ContentContainerFixture;
use humhub\modules\content\tests\codeception\fixtures\ContentFixture;
use humhub\modules\file\tests\codeception\fixtures\FileFixture;
use humhub\modules\file\tests\codeception\fixtures\FileHistoryFixture;
use humhub\modules\friendship\models\Friendship;
use humhub\modules\friendship\tests\codeception\fixtures\FriendshipFixture;
use humhub\modules\live\tests\codeception\fixtures\LiveFixture;
use humhub\modules\notification\tests\codeception\fixtures\NotificationFixture;
use humhub\modules\space\tests\codeception\fixtures\SpaceFixture;
use humhub\modules\space\tests\codeception\fixtures\SpaceMembershipFixture;
use humhub\modules\user\components\PermissionManager;
use humhub\modules\user\models\Group;
use humhub\modules\user\models\User;
use humhub\modules\user\tests\codeception\fixtures\GroupPermissionFixture;
use humhub\modules\user\tests\codeception\fixtures\UserFullFixture;
use humhub\services\DocumentRootService;
use humhub\tests\codeception\fixtures\SettingFixture;
use humhub\tests\codeception\fixtures\UrlOembedFixture;
use TypeError;
use Yii;
use yii\base\InvalidConfigException;

/**
 * @SuppressWarnings(PHPMD)
 */
class HumHubDbTestCase extends Unit
{
    use HumHubHelperTrait;

    /**
     * Activities and notifications are grouped within fixed 15-minute buckets of `created_at`
     * ({@see \humhub\modules\notification\components\Grouping}), so a test inserting its records
     * across a bucket boundary finds them split in two. Until the tests can freeze the clock
     * (humhub-internal#1386), the last seconds of a bucket are waited out before each test.
     */
    private const GROUPING_BUCKET_SECONDS = 900;
    private const GROUPING_BUCKET_MARGIN_SECONDS = 10;

    protected $fixtureConfig;

    public $appConfig = '@tests/codeception/config/unit.php';

    public $time;

    public array $firedEvents = [];

    protected function setUp(): void
    {
        self::waitOutGroupingBucketBoundary();

        if (\Yii::$app !== null) {
            \Yii::$app->db->trigger('afterOpen');
            // With `transaction: true` the Yii2 module wraps the test into a transaction it never
            // commits, so work deferred until the commit has to run at once.
            AfterCommit::$immediate = (bool)Yii::$app->db->getTransaction()?->getIsActive();
        }

        if (Yii::$app === null) {
            $c = new \ReflectionClass($this);
            $m = $c->getMethod($this->name());
            $doc = $m->getDocComment();
            if (preg_match('#@skip(.*?)\r?\n#s', $doc, $annotations)) {
                $this->markTestSkipped('Test was skipped due to @skip annotation: ' . (trim($annotations[1]) ?: '[No reason indicated!]'));
            }
            return;
        }

        $rootPath = realpath(dirname(__DIR__, 2) . '/../../..');
        Yii::setAlias('@root', $rootPath);
        Yii::setAlias('@webroot', $rootPath . DIRECTORY_SEPARATOR . DocumentRootService::PUBLIC_DIR);
        static::initModules(__METHOD__);
        static::reloadSettings(__METHOD__);
        static::flushCache(__METHOD__);
        static::deleteMails(__METHOD__);

        Yii::$app->installationState->setInstalled();

        parent::setUp();
    }

    protected function tearDown(): void
    {
        static::logReset();
        AfterCommit::$immediate = false;

        parent::tearDown();
    }

    /**
     * Enables exactly the modules listed under `modules` in the suite's tests/config/test.php
     * and disables every other non-core module.
     *
     * @see SuiteModules
     */
    protected static function initModules(?string $caller = null)
    {
        SuiteModules::apply($caller ?? __METHOD__);
    }

    private static function waitOutGroupingBucketBoundary(): void
    {
        $secondsLeft = self::GROUPING_BUCKET_SECONDS - time() % self::GROUPING_BUCKET_SECONDS;
        if ($secondsLeft <= self::GROUPING_BUCKET_MARGIN_SECONDS) {
            codecept_debug(sprintf('[%s] Waiting %d s for the next grouping bucket', __METHOD__, $secondsLeft));
            sleep($secondsLeft);
        }
    }

    /* @codingStandardsIgnoreLine PSR2.Methods.MethodDeclaration.Underscore */
    public function _fixtures(): array
    {
        $cfg = Configuration::config();

        if (!$this->fixtureConfig && isset($cfg['fixtures'])) {
            $this->fixtureConfig = $cfg['fixtures'];
        }

        $result = [];

        if (!empty($this->fixtureConfig)) {
            foreach ($this->fixtureConfig as $fixtureTable => $fixtureClass) {
                if ($fixtureClass === 'default') {
                    $result = array_merge($result, static::getDefaultFixtures());
                } else {
                    $result[$fixtureTable] = ['class' => $fixtureClass];
                }
            }
        }

        return $result;
    }

    protected static function getDefaultFixtures(): array
    {
        return [
            'user' => ['class' => UserFullFixture::class],
            'url_oembed' => ['class' => UrlOembedFixture::class],
            'group_permission' => ['class' => GroupPermissionFixture::class],
            'contentcontainer' => ['class' => ContentContainerFixture::class],
            'settings' => ['class' => SettingFixture::class],
            'space' => ['class' => SpaceFixture::class],
            'space_membership' => ['class' => SpaceMembershipFixture::class],
            'content' => ['class' => ContentFixture::class],
            'notification' => ['class' => NotificationFixture::class],
            'file' => ['class' => FileFixture::class],
            'file_history' => ['class' => FileHistoryFixture::class],
            'activity' => ['class' => ActivityFixture::class],
            'friendship' => ['class' => FriendshipFixture::class],
            'live' => [ 'class' => LiveFixture::class],
        ];
    }

    public static function allowGuestAccess(bool $allow = true): void
    {
        Yii::$app
            ->getModule('user')
            ->settings
            ->set('auth.allowGuestAccess', (int)$allow);
    }

    public static function setProfileField($field, $value, $user): void
    {
        if (is_int($user)) {
            $user = User::findOne($user);
        } elseif (is_string($user)) {
            $user = User::findOne(['username' => $user]);
        } elseif (!$user) {
            $user = Yii::$app->user->identity;
        }

        $user->profile->setAttributes([$field => $value]);
        $user->profile->save();
    }

    public static function becomeFriendWith($username): void
    {
        $user = User::findOne(['username' => $username]);
        Friendship::add($user, Yii::$app->user->identity);
        Friendship::add(Yii::$app->user->identity, $user);
    }

    public static function follow($username): void
    {
        User::findOne(['username' => $username])->follow();
    }

    public static function enableFriendships($enable = true): void
    {
        Yii::$app->getModule('friendship')->settings->set('enable', $enable);
    }

    public static function setGroupPermission($groupId, $permission, $state = BasePermission::STATE_ALLOW): void
    {
        $permissionManger = new PermissionManager();
        $permissionManger->setGroupState($groupId, $permission, $state);
        Yii::$app->user->permissionManager->clear();
    }

    public static function setContentContainerPermission(
        $contentContainer,
        $groupId,
        $permission,
        $state = BasePermission::STATE_ALLOW,
    ): void {
        $permissionManger = new ContentContainerPermissionManager(['contentContainer' => $contentContainer]);
        $permissionManger->setGroupState($groupId, $permission, $state);
        $contentContainer->permissionManager->clear();
    }

    public static function becomeUser($userName): ?User
    {
        $user = User::findOne(['username' => $userName]);
        Yii::$app->user->switchIdentity($user);
        return $user;
    }

    public static function logout(): void
    {
        Yii::$app->user->logout();
    }

    /**
     * @throws InvalidConfigException
     */
    public static function addUserToGroup(string $userName, int $groupId): bool
    {
        $group = Group::findOne($groupId);
        if ($group === null) {
            return false;
        }
        return $group->addUser(User::findOne(['username' => $userName]));
    }

    public function expectExceptionTypeError(string $calledClass, string $method, int $argumentNumber, string $argumentName, string $expectedType, string $givenTye, string $exceptionClass = TypeError::class): void
    {
        $this->expectException($exceptionClass);

        $calledClass = str_replace('\\', '\\\\', $calledClass);
        $argumentName = ltrim($argumentName, '$');

        $this->expectExceptionMessageRegExp(
            sprintf(
                // Php < 8 uses: "Argument n passed to class::method() ..."
                // PHP > 7 uses: "class::method(): Argument #n ($argument) ..."
                '@^((Argument %d passed to )?%s::%s\\(\\)(?(2)|: Argument #%d \\(\\$%s\\))) must be of( the)? type %s, %s given, called in /.*@',
                $argumentNumber,
                $calledClass,
                $method,
                $argumentNumber,
                $argumentName,
                $expectedType,
                $givenTye,
            ),
        );
    }
}
