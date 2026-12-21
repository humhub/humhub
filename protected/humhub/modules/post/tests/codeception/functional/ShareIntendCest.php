<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace post\functional;

use humhub\modules\file\models\File;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use PHPUnit\Framework\Assert;
use post\FunctionalTester;
use yii\helpers\Url;

class ShareIntendCest
{
    public function testShareInMemberSpaceAndOwnProfile(FunctionalTester $I): void
    {
        $I->wantTo('ensure I can share files in a space where I may post and in my profile');

        // User1 is a member of the private Space 5
        $I->amUser1();
        $this->shareFile($I);

        $this->selectTarget($I, Space::findOne(['id' => 5])->guid);
        $I->seeResponseCodeIs(200);
        $I->see('Share in Space 5');

        $this->selectTarget($I, User::findOne(['username' => 'User1'])->guid);
        $I->seeResponseCodeIs(200);
        $I->see('Share in My Profile');
    }

    public function testShareOnlyInAllowedTargets(FunctionalTester $I): void
    {
        $I->wantTo('ensure I cannot share files in a space or profile where I may not post');

        // User2 is not a member of the private Space 5
        $I->amUser2();
        $this->shareFile($I);

        $this->selectTarget($I, Space::findOne(['id' => 5])->guid);
        $I->seeResponseCodeIs(500);
        $I->dontSee('Space 5');

        $this->selectTarget($I, User::findOne(['username' => 'User1'])->guid);
        $I->seeResponseCodeIs(500);
        $I->dontSee('Share in');

        // The rejected target is not kept for the next step
        $I->amOnRoute('/post/share-intend/create');
        $I->seeResponseCodeIs(500);
        $I->dontSee('Share in');
    }

    private function shareFile(FunctionalTester $I): void
    {
        $file = new File(['file_name' => 'test.txt', 'mime_type' => 'text/plain', 'size' => 4]);
        Assert::assertTrue($file->save());

        $I->amOnRoute('/file/share-intend', ['fileList' => [$file->guid]]);
        $I->seeResponseCodeIs(200);
    }

    private function selectTarget(FunctionalTester $I, string $guid): void
    {
        $I->sendAjaxPostRequest(Url::to(['/post/share-intend']), [
            'ShareIntendTargetForm' => ['targetContainerGuid' => $guid],
        ]);
    }
}
