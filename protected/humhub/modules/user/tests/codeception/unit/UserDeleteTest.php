<?php

declare(strict_types=1);

namespace tests\codeception\unit;

use humhub\modules\admin\models\forms\UserDeleteForm;
use humhub\modules\content\models\Content;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class UserDeleteTest extends HumHubDbTestCase
{
    public function testUserSoftDelete(): void
    {
        $this->becomeUser('Admin');

        $user = User::findOne(['id' => 2]);

        $space = Space::findOne(['id' => 2]);
        $this->assertTrue($space->isSpaceOwner(2));

        $post = Post::findOne(['id' => 10]);
        $this->assertTrue($post->isOwner($user));

        $form = new UserDeleteForm(['user' => $user, 'deleteContributions' => false, 'deleteSpaces' => false]);
        $spaces = $form->getOwningSpaces();
        $this->assertCount(1, $spaces);
        $this->assertEquals(2, $spaces[0]->id);

        $this->assertInstanceOf(User::class, User::findOne(['id' => 2]));

        $this->assertTrue($form->performDelete());

        // check if admin has become owner of this space
        $space = Space::findOne(['id' => 2]);
        $this->assertTrue($space->isSpaceOwner(1));

        // make sure the content has not been deleted
        $this->assertInstanceOf(Post::class, Post::findOne(['id' => 10]));
        $this->assertInstanceOf(Content::class, Content::findOne(['id' => 10]));

        // make sure profile content has been deleted
        $this->assertNull(Post::findOne(['id' => 3]));
        $this->assertNull(Post::findOne(['id' => 4]));
        $this->assertNull(Content::findOne(['id' => 3]));
        $this->assertNull(Content::findOne(['id' => 4]));
    }

    public function testUserSoftDeleteWhenDeletedUsernameIsTaken(): void
    {
        // Another account was registered with the name the deletion gives to the user
        User::findOne(['id' => 3])->updateAttributes(['username' => 'Deleted-2']);

        $this->assertTrue(User::findOne(['id' => 2])->softDelete());

        $user = User::findOne(['id' => 2]);
        $this->assertEquals(User::STATUS_SOFT_DELETED, $user->status);
        $this->assertNull($user->email);
        $this->assertStringStartsWith('deleted-2-', $user->username);
        $this->assertEquals('Deleted-2', User::findOne(['id' => 3])->username);

        $this->assertTrue(User::findOne(['id' => 4])->softDelete());
        $this->assertEquals('deleted-4', User::findOne(['id' => 4])->username);
    }

    public function testUserDeleteWithContributions(): void
    {
        $this->becomeUser('Admin');

        $user = User::findOne(['id' => 2]);

        $form = new UserDeleteForm(['user' => $user, 'deleteContributions' => true, 'deleteSpaces' => false]);

        $this->assertTrue($form->performDelete());

        $this->assertNull(User::findOne(['id' => 2]));

        // check if admin has become owner of this space
        $space = Space::findOne(['id' => 2]);
        $this->assertTrue($space->isSpaceOwner(1));

        // make sure space content has been deleted
        $this->assertNull(Post::findOne(['id' => 10]));
        $this->assertNull(Content::findOne(['id' => 10]));

        // make sure profile content has been deleted
        $this->assertNull(Post::findOne(['id' => 3]));
        $this->assertNull(Post::findOne(['id' => 4]));
        $this->assertNull(Content::findOne(['id' => 3]));
        $this->assertNull(Content::findOne(['id' => 4]));
    }

    public function testUserFullDelete(): void
    {
        $this->becomeUser('Admin');

        $user = User::findOne(['id' => 2]);

        $form = new UserDeleteForm(['user' => $user, 'deleteContributions' => true, 'deleteSpaces' => true]);

        $this->assertTrue($form->performDelete());

        $this->assertNull(User::findOne(['id' => 2]));

        // make sure the owning space has been deleted
        $this->assertNull(Space::findOne(['id' => 2]));

        // make sure space content has been deleted
        $this->assertNull(Post::findOne(['id' => 10]));
        $this->assertNull(Content::findOne(['id' => 10]));

        // make sure profile content has been deleted
        $this->assertNull(Post::findOne(['id' => 3]));
        $this->assertNull(Post::findOne(['id' => 4]));
        $this->assertNull(Content::findOne(['id' => 3]));
        $this->assertNull(Content::findOne(['id' => 4]));
    }
}
