<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace file\functional;

use file\FunctionalTester;
use humhub\modules\post\models\Post;
use PHPUnit\Framework\Assert;
use yii\helpers\Url;

/**
 * The legacy upload action (`/file/file/upload`) resolves the record of `objectModel`/`objectId` only for a request
 * that passed the access rules of its controller and is a POST.
 */
class UploadActionCest
{
    /**
     * A class name no file declares: whether the action asks the autoloader for it
     */
    private const PROBE_CLASS = 'humhub\modules\file\tests\NoSuchUploadRecord';

    /**
     * @var string[] the class names the autoloader was asked for during the request
     */
    private array $requested = [];

    private ?\Closure $probe = null;

    public function _before(): void
    {
        $this->requested = [];
        $this->probe = function (string $class): void {
            $this->requested[] = $class;
        };
        spl_autoload_register($this->probe, true, true);
    }

    public function _after(): void
    {
        spl_autoload_unregister($this->probe);
    }

    public function testGuestRequestDoesNotResolveTheRecord(FunctionalTester $I): void
    {
        $I->wantTo('ensure a guest request does not resolve the record class');

        $I->amOnPage(Url::to(['/file/file/upload', 'objectModel' => self::PROBE_CLASS, 'objectId' => 1]));

        Assert::assertNotContains(self::PROBE_CLASS, $this->requested);
        $I->seeCurrentUrlMatches('~user(/|%2F)auth(/|%2F)login~');
    }

    public function testGetRequestDoesNotResolveTheRecord(FunctionalTester $I): void
    {
        $I->wantTo('ensure a GET request of a user does not resolve the record class');

        $I->amUser1();
        $I->sendAjaxGetRequest(Url::to(['/file/file/upload', 'objectModel' => self::PROBE_CLASS, 'objectId' => 1]));

        Assert::assertNotContains(self::PROBE_CLASS, $this->requested);
        $I->seeResponseCodeIs(405);
    }

    public function testPostRequestDoesNotLoadTheRequestedClass(FunctionalTester $I): void
    {
        $I->wantTo('ensure a POST request of a user does not hand the class name to the autoloader');

        $I->amUser1();
        $I->sendAjaxPostRequest(Url::to(['/file/file/upload', 'objectModel' => self::PROBE_CLASS, 'objectId' => 1]));

        Assert::assertNotContains(self::PROBE_CLASS, $this->requested);
        $I->seeResponseCodeIs(200);
        Assert::assertSame(['files' => []], json_decode($I->grabPageSource(), true));
    }

    public function testPostRequestWithARecord(FunctionalTester $I): void
    {
        $I->wantTo('upload to a record of mine with a POST request');

        $I->amAdmin();
        $post = Post::findOne(['created_by' => 1]);
        $I->sendAjaxPostRequest(Url::to(['/file/file/upload', 'objectModel' => Post::class, 'objectId' => $post->id]));

        $I->seeResponseCodeIs(200);
        Assert::assertSame(['files' => []], json_decode($I->grabPageSource(), true));
    }
}
