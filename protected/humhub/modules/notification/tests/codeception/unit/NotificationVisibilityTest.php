<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\notification\tests\codeception\unit;

use humhub\modules\content\models\Content;
use humhub\modules\content\notifications\ContentCreated;
use humhub\modules\notification\models\Notification;
use humhub\modules\post\models\Post;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class NotificationVisibilityTest extends HumHubDbTestCase
{
    public function testSourceIsNotViewableAfterRemovalFromPrivateSpace()
    {
        $this->becomeUser('Admin');

        $space = Space::findOne(['id' => 5]);
        $recipient = User::findOne(['id' => 2]);

        $post = new Post(['message' => 'MyPrivateContent']);
        $post->content->setContainer($space);
        $post->content->visibility = Content::VISIBILITY_PRIVATE;
        $this->assertTrue($post->save());

        $notification = ContentCreated::instance()->from(User::findOne(['id' => 1]))->about($post);
        $this->assertTrue($notification->saveRecord($recipient));
        $recordId = $notification->record->id;

        $this->assertTrue(Notification::findOne(['id' => $recordId])->getBaseModel()->isSourceViewableBy($recipient));

        $space->removeMember($recipient->id);

        $record = Notification::findOne(['id' => $recordId]);
        $this->assertNotNull($record);
        $this->assertFalse($record->getBaseModel()->isSourceViewableBy($recipient));

        $space->addMember($recipient->id);

        $this->assertTrue(Notification::findOne(['id' => $recordId])->getBaseModel()->isSourceViewableBy($recipient));
    }
}
