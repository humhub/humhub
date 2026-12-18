<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace tests\codeception\unit\modules\space;

use humhub\modules\post\permissions\CreatePost;
use humhub\modules\space\helpers\CreateContentPermissionHelper;
use humhub\modules\space\models\Membership;
use humhub\modules\space\models\Space;
use tests\codeception\_support\HumHubDbTestCase;

class CreateContentPermissionHelperTest extends HumHubDbTestCase
{
    public function testFindSpacesRequiresActiveMembership(): void
    {
        $user = $this->becomeUser('User2');
        $invited = Membership::findOne(['space_id' => 1, 'user_id' => $user->id]);
        $applicant = Membership::findOne(['space_id' => 3, 'user_id' => $user->id]);
        $member = Membership::findOne(['space_id' => 4, 'user_id' => $user->id]);

        $invited->updateAttributes(['status' => Membership::STATUS_INVITED]);
        $applicant->updateAttributes([
            'status' => Membership::STATUS_APPLICANT,
            'group_id' => Space::USERGROUP_MEMBER,
        ]);

        $spaces = CreateContentPermissionHelper::findSpaces(CreatePost::class);

        $this->assertSame([$member->space->guid], array_column($spaces, 'guid'));
    }
}
