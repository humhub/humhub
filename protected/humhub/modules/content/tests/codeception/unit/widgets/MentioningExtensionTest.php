<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\content\widgets;

use humhub\modules\content\widgets\richtext\extensions\mentioning\MentioningExtension;
use humhub\modules\content\widgets\richtext\ProsemirrorRichText;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class MentioningExtensionTest extends HumHubDbTestCase
{
    private const UNKNOWN_MENTION = '[Deleted User](mention:a0b1c2d3-0000-4000-8000-000000000000 "https://example.com/u/deleted")';

    public function testEditModeKeepsTheGuidOfAnUnknownMention(): void
    {
        // The editor must get the mention back as it is stored, so that saving the text does not break it
        $this->assertSame(
            'Hello ' . self::UNKNOWN_MENTION,
            $this->output('Hello ' . self::UNKNOWN_MENTION, true),
        );
    }

    public function testViewModeShowsAnUnknownMentionAsNotFound(): void
    {
        $this->assertSame(
            'Hello [Deleted User](mention:a0b1c2d3-0000-4000-8000-000000000000)',
            $this->output('Hello ' . self::UNKNOWN_MENTION, false),
        );
    }

    public function testEditModeUpdatesTheMentionOfAnExistingUser(): void
    {
        $user = User::findOne(['username' => 'User2']);

        $this->assertSame(
            'Hello ' . MentioningExtension::buildMentioning($user),
            $this->output('Hello [Old Name](mention:' . $user->guid . ' "https://example.com/old")', true),
        );
    }

    public function testEditModeKeepsTheGuidOfADeactivatedUser(): void
    {
        $user = User::findOne(['username' => 'User2']);
        $user->updateAttributes(['status' => User::STATUS_DEACTIVATED]);

        $this->assertSame(
            'Hello [User 2](mention:' . $user->guid . ')',
            $this->output('Hello [User 2](mention:' . $user->guid . ' "https://example.com/u/user2")', true),
        );
    }

    private function output(string $text, bool $edit): string
    {
        return MentioningExtension::instance()->onBeforeOutput(new ProsemirrorRichText(['edit' => $edit]), $text);
    }
}
