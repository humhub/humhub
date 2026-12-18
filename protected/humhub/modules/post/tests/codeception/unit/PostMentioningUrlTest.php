<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\post;

use humhub\modules\post\widgets\Form;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class PostMentioningUrlTest extends HumHubDbTestCase
{
    public function testSpaceMemberWhoMayPostGetsTheMembersSearchOfTheSpace()
    {
        $this->becomeUser('User2');

        $url = Form::getSpaceMentioningUrl(Space::findOne(['id' => 1]));

        $this->assertNotNull($url);
        $this->assertStringContainsString('user%2Fmentioning%2Fspace', $url);
        $this->assertStringContainsString('id=1', $url);
    }

    public function testCustomRouteIsKept()
    {
        $this->becomeUser('User2');

        $this->assertStringContainsString('custom%2Fsearch', Form::getSpaceMentioningUrl(Space::findOne(['id' => 1]), '/custom/search'));
    }

    public function testNonMemberGetsTheDefaultSearch()
    {
        // User3 is not a member of Space 3
        $this->becomeUser('User3');

        $this->assertNull(Form::getSpaceMentioningUrl(Space::findOne(['id' => 3])));
    }

    public function testProfileGetsTheDefaultSearch()
    {
        $this->becomeUser('User2');

        $this->assertNull(Form::getSpaceMentioningUrl(User::findOne(['username' => 'User2'])));
        $this->assertNull(Form::getSpaceMentioningUrl(null));
    }
}
