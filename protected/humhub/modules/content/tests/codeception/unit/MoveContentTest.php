<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

namespace humhub\modules\content\tests\codeception\unit;

use humhub\libs\BasePermission;
use humhub\modules\admin\permissions\ManageAllContent;
use humhub\modules\content\models\Content;
use humhub\modules\content\permissions\CreatePublicContent;
use humhub\modules\post\models\Post;
use humhub\modules\post\permissions\CreatePost;
use humhub\modules\space\models\Space;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;

class MoveContentTest extends HumHubDbTestCase
{
    public function testCanMoveOwnProfileContent(): void
    {
        $space1 = Space::findOne(1);
        $space2 = Space::findOne(2);
        $space3 = Space::findOne(3);

        $this->becomeUser('User1');

        $profilePost = Content::findOne(['id' => 3]);
        $this->assertEquals(2, $profilePost->created_by);

        // User is allowed to move this content
        $this->assertTrue($profilePost->canMove());

        // User is allowed to move this content to space2 as space admin
        $this->assertTrue($profilePost->canMove($space2));

        // User is not allowed to move this content to space1
        $this->assertNotTrue($profilePost->canMove($space1));

        // User is allowed to move this content to space3 as member
        $this->assertTrue($profilePost->canMove($space3));
    }

    public function testCanMoveOtherProfileContentAsAdmin(): void
    {
        Yii::$app->getModule('admin')->enableManageAllContentPermission = true;

        $space1 = Space::findOne(1);
        $space2 = Space::findOne(2);
        $space3 = Space::findOne(3);

        $this->becomeUser('Admin');

        $profilePost = Content::findOne(['id' => 3]);
        $this->assertEquals(2, $profilePost->created_by);

        // Admin is allowed to move this content
        $this->assertTrue($profilePost->canMove());

        // Admin is allowed to move this content to space2 as space admin
        $this->assertTrue($profilePost->canMove($space2));

        // Admin is not allowed to move this content to space1 since author can't create private content
        $this->assertNotTrue($profilePost->canMove($space1));

        // Admin is allowed to move this content to space3 as member
        $this->assertTrue($profilePost->canMove($space3));
    }

    public function testCanMoveOtherProfileContentAsNonAdmin(): void
    {
        Yii::$app->getModule('admin')->enableManageAllContentPermission = true;

        $space1 = Space::findOne(1);
        $space2 = Space::findOne(2);
        $space3 = Space::findOne(3);

        $this->becomeUser('User3');

        $profilePost = Content::findOne(['id' => 3]);
        $this->assertEquals(2, $profilePost->created_by);

        // Admin is allowed to move this content
        $this->assertNotTrue($profilePost->canMove());

        // Admin is allowed to move this content to space2 as space admin
        $this->assertNotTrue($profilePost->canMove($space2));

        // Admin is not allowed to move this content to space1 since author can't create private content
        $this->assertNotTrue($profilePost->canMove($space1));

        // Admin is allowed to move this content to space3 as member
        $this->assertNotTrue($profilePost->canMove($space3));
    }

    public function testCanMoveSpaceContentAsSpaceAdmin(): void
    {
        $space1 = Space::findOne(1);
        $space2 = Space::findOne(2);
        $space3 = Space::findOne(3);
        $space4 = Space::findOne(4);

        $this->becomeUser('User1');

        $post = Content::findOne(['id' => 12]);

        // Space Admin is allowed to move this content
        $this->assertTrue($post->canMove());

        // Can not be moved to current space
        $this->assertNotTrue($post->canMove($space2));

        // Space Admin is not allowed to move this content to space1 since User1 is not member os space1
        $this->assertNotTrue($post->canMove($space1));

        // Space Admin is not allowed to move this content to space3 since User1 is only member os space3
        $this->assertNotTrue($post->canMove($space3));

        // Space Admin is allowed to move this content to space3 since User1 admin on space4
        $this->assertTrue($post->canMove($space4));
    }

    public function testCanMoveSpacePostAsManageAllContentAllowedUser(): void
    {
        Yii::$app->getModule('admin')->enableManageAllContentPermission = true;

        $space1 = Space::findOne(1);
        $space2 = Space::findOne(2);
        $space3 = Space::findOne(3);
        $space4 = Space::findOne(4);

        $this->setGroupPermission(3, ManageAllContent::class);

        $this->becomeUser('User2');

        $post = Content::findOne(['id' => 12]);

        // User Manager is allowed to move this content
        $this->assertTrue($post->canMove());

        // Can not be moved to current space
        $this->assertNotTrue($post->canMove($space2));

        // User Manager is not allowed to move this content to space1 since User1 is not member os space1
        $this->assertTrue($post->canMove($space1));

        // User Manager is allowed to move this content to space3 since
        $this->assertTrue($post->canMove($space3));

        // Space Admin is allowed to move this content to space3  Space Admin User1 admin on space4
        $this->assertTrue($post->canMove($space4));
    }

    public function testCanMoveProfileContentAsManageAllContentAllowedUser(): void
    {
        Yii::$app->getModule('admin')->enableManageAllContentPermission = true;

        $space1 = Space::findOne(1);
        $space2 = Space::findOne(2);
        $space3 = Space::findOne(3);

        $this->setGroupPermission(3, ManageAllContent::class);

        // Login as non author with manage user permission
        $this->becomeUser('User2');

        $profilePost = Content::findOne(['id' => 3]);
        $this->assertEquals(2, $profilePost->created_by);

        // User is allowed to move this content
        $this->assertTrue($profilePost->canMove());

        // User is allowed to move this content to space2 as space admin
        $this->assertTrue($profilePost->canMove($space2));

        // User is not allowed to move this content to space1
        $this->assertNotTrue($profilePost->canMove($space1));

        // User is allowed to move this content to space3 as member
        $this->assertTrue($profilePost->canMove($space3));
    }

    public function testMoveProfileContent(): void
    {
        Yii::$app->getModule('admin')->enableManageAllContentPermission = true;

        $space2 = Space::findOne(2);

        $this->setGroupPermission(3, ManageAllContent::class);

        $profilePost = Content::findOne(['id' => 3]);

        // Login as non author with manage user permission
        $this->becomeUser('User2');

        // User2 is usermanager and has permission to move content
        $this->assertTrue($profilePost->move($space2));

        $spaceContent = Content::findOne(['id' => 3]);
        $this->assertInstanceOf(Space::class, $spaceContent->container);
        $this->assertEquals($spaceContent->container->id, $space2->id);
    }

    public function testMoveSpaceContent(): void
    {
        Yii::$app->getModule('admin')->enableManageAllContentPermission = true;

        $space3 = Space::findOne(3);

        $this->setGroupPermission(3, ManageAllContent::class);

        $post = Content::findOne(['id' => 11]);

        // Login as non author with manage user permission
        $this->becomeUser('User2');

        // User2 is usermanager and has permission to move content
        $this->assertEquals(true, $post->move($space3));

        $spaceContent = Content::findOne(['id' => 11]);
        $this->assertInstanceOf(Space::class, $spaceContent->container);
        $this->assertEquals($spaceContent->container->id, $space3->id);
    }

    public function testForceMoveContent(): void
    {
        $space3 = Space::findOne(3);

        $post = Content::findOne(['id' => 11]);

        // Login as non author with manage user permission
        $this->becomeUser('User1');

        // User2 is usermanager and has permission to move content
        $this->assertEquals(true, $post->move($space3, true));

        $spaceContent = Content::findOne(['id' => 11]);
        $this->assertInstanceOf(Space::class, $spaceContent->container);
        $this->assertEquals($spaceContent->container->id, $space3->id);
    }

    public function testCanMovePublicContentDeny(): void
    {
        $this->becomeUser('User1');

        // Disable public content creation on space3
        $space3 = Space::findOne(3);
        $space3->permissionManager->setGroupState(Space::USERGROUP_MEMBER, CreatePublicContent::class, BasePermission::STATE_DENY);

        // Create public post on space4
        $space4 = Space::findOne(4);
        $post = new Post($space4, Content::VISIBILITY_PUBLIC, ['message' => 'Test']);
        $this->assertTrue($post->save());

        $this->assertNotTrue($post->move($space3));
    }

    public function testCanMovePublicContentAllow(): void
    {
        $this->becomeUser('User1');

        // Disable public content creation on space3
        $space3 = Space::findOne(3);
        $space3->permissionManager->setGroupState(Space::USERGROUP_MEMBER, CreatePublicContent::class, BasePermission::STATE_ALLOW);

        // Create public post on space4
        $space4 = Space::findOne(4);
        $post = new Post($space4, Content::VISIBILITY_PUBLIC, ['message' => 'Test']);
        $this->assertTrue($post->save());

        $this->assertTrue($post->move($space3));
    }

    public function testCanMoveContentPostPermissionAllow(): void
    {
        $this->becomeUser('User1');

        // Disable public content creation on space3
        $space3 = Space::findOne(3);
        $space3->permissionManager->setGroupState(Space::USERGROUP_MEMBER, CreatePost::class, BasePermission::STATE_ALLOW);

        // Create public post on space4
        $space4 = Space::findOne(4);
        $post = new Post($space4, Content::VISIBILITY_PRIVATE, ['message' => 'Test']);
        $this->assertTrue($post->save());

        $this->assertTrue($post->move($space3));
    }

    public function testCanMoveContentPostPermissionDeny(): void
    {
        $this->becomeUser('User1');

        // Disable public content creation on space3
        $space3 = Space::findOne(3);
        $space3->permissionManager->setGroupState(Space::USERGROUP_MEMBER, CreatePost::class, BasePermission::STATE_DENY);

        // Create public post on space4
        $space4 = Space::findOne(4);
        $post = new Post($space4, Content::VISIBILITY_PRIVATE, ['message' => 'Test']);
        $this->assertTrue($post->save());

        $this->assertNotTrue($post->move($space3));
    }
}
