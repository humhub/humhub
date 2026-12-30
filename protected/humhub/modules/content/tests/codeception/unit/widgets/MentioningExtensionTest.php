<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace tests\codeception\unit\modules\content\widgets;

use humhub\libs\UUID;
use humhub\modules\content\widgets\richtext\extensions\mentioning\MentioningExtension;
use humhub\modules\content\widgets\richtext\extensions\RichTextCompatibilityExtension;
use humhub\modules\content\widgets\richtext\ProsemirrorRichText;
use humhub\modules\content\widgets\richtext\RichText;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\caching\DummyCache;

class MentioningExtensionTest extends HumHubDbTestCase
{
    private const UNKNOWN_MENTION = '[Deleted User](mention:a0b1c2d3-0000-4000-8000-000000000000 "https://example.com/u/deleted")';

    public function testEditModeKeepsTheGuidOfAnUnknownMention(): void
    {
        // The editor must get the mention back as it is stored, so that saving the text does not break it
        $this->assertSame(
            'Hello ' . self::UNKNOWN_MENTION,
            $this->renderOutput('Hello ' . self::UNKNOWN_MENTION, true),
        );
    }

    public function testViewModeShowsAnUnknownMentionAsNotFound(): void
    {
        $this->assertSame(
            'Hello [Deleted User](mention:a0b1c2d3-0000-4000-8000-000000000000)',
            $this->renderOutput('Hello ' . self::UNKNOWN_MENTION, false),
        );
    }

    public function testEditModeUpdatesTheMentionOfAnExistingUser(): void
    {
        $user = User::findOne(['username' => 'User2']);

        $this->assertSame(
            'Hello ' . MentioningExtension::buildMentioning($user),
            $this->renderOutput('Hello [Old Name](mention:' . $user->guid . ' "https://example.com/old")', true),
        );
    }

    public function testEditModeKeepsTheGuidOfADeactivatedUser(): void
    {
        $user = User::findOne(['username' => 'User2']);
        $user->updateAttributes(['status' => User::STATUS_DEACTIVATED]);

        $this->assertSame(
            'Hello [User 2](mention:' . $user->guid . ')',
            $this->renderOutput('Hello [User 2](mention:' . $user->guid . ' "https://example.com/u/user2")', true),
        );
    }

    public function testNameOfAMentionedUserAddsNoMarkdown(): void
    {
        $user = User::findOne(['username' => 'User2']);
        $user->profile->updateAttributes([
            'firstname' => 'x](http://evil.test)',
            'lastname' => "![](http://evil.test/p.png)\r\n\r\n`[y\\|<z>",
        ]);
        Yii::$app->runtimeCache->flush();

        foreach ([false, true] as $edit) {
            $this->assertSame(
                'Hello [x(http://evil.test) !(http://evil.test/p.png) yz](mention:' . $user->guid . ' "' . $user->getUrl() . '") bye',
                $this->renderOutput('Hello [Sara Tester](mention:' . $user->guid . ' "https://example.com/u/user2") bye', $edit),
            );
        }
    }

    public function testNameOfAMentionedSpaceAddsNoMarkdown(): void
    {
        // A reader who may see the space, which is visible for registered users only
        $this->becomeUser('Admin');
        $space = Space::findOne(['id' => 1]);
        $space->updateAttributes(['name' => 'x](http://evil.test) | [y']);

        $this->assertSame(
            'Hello [x(http://evil.test)  y](mention:' . $space->guid . ' "' . $space->getUrl() . '") bye',
            $this->renderOutput('Hello [Space 1](mention:' . $space->guid . ' "https://example.com/s/space-1") bye', false),
        );
    }

    public function testLegacyMentionAddsNoMarkdown(): void
    {
        Yii::$app->getModule('content')->settings->set(RichTextCompatibilityExtension::DB_SETTING_KEY, 1);
        // A reader who may see the space, which is visible for registered users only
        $this->becomeUser('Admin');
        $space = Space::findOne(['id' => 1]);
        $space->updateAttributes(['name' => 'x](http://evil.test) [y']);

        $this->assertSame(
            'Hello [x(http://evil.test) y](mention:' . $space->guid . ' "' . $space->getUrl() . '")bye',
            $this->outputAll('Hello @-s' . $space->guid . ' bye'),
        );
    }

    public function testMentionOfAPrivateSpaceShowsItsNameToMembersOnly(): void
    {
        // Space 5 is private, User1 is a member of it, User2 not
        $space = Space::findOne(['id' => 5]);
        $text = 'Hello [Stored name](mention:' . $space->guid . ' "#")';

        foreach (['User1' => true, 'User2' => false, 'User1 again' => true] as $userName => $isMember) {
            $this->becomeUser(explode(' ', $userName)[0]);

            if ($isMember) {
                $this->assertSame('Hello ' . MentioningExtension::buildMentioning($space), $this->renderOutput($text, false));
                $this->assertSame('Hello @Space 5(' . $space->createUrl(null, [], true) . ')', RichText::convert($text));
            } else {
                $this->assertSame('Hello [Stored name](mention:' . $space->guid . ')', $this->renderOutput($text, false));
                $this->assertSame($text, $this->renderOutput($text, true));
                $this->assertSame('Hello @Stored name', RichText::convert($text));
            }
        }
    }

    public function testLegacyMentionOfAPrivateSpaceShowsItsNameToMembersOnly(): void
    {
        Yii::$app->getModule('content')->settings->set(RichTextCompatibilityExtension::DB_SETTING_KEY, 1);
        $space = Space::findOne(['id' => 5]);

        $this->becomeUser('User1');
        $this->assertSame('Hello ' . MentioningExtension::buildMentioning($space) . 'bye', $this->outputAll('Hello @-s' . $space->guid . ' bye'));

        $this->becomeUser('User2');
        $this->assertSame('Hello bye', $this->outputAll('Hello @-s' . $space->guid . ' bye'));
    }

    public function testMentionsOfATextAreLookedUpTogether(): void
    {
        $user = User::findOne(['username' => 'User2']);
        $space = Space::findOne(['id' => 1]);
        $text = function (int $count) use ($user, $space): string {
            $text = '';
            for ($i = 0; $i < $count; $i++) {
                $text .= '[a](mention:0) [b](mention:' . UUID::v4() . ') [c](mention:' . $user->guid . ') '
                    . '[d](mention:' . $space->guid . ') ';
            }

            return $text;
        };

        $this->assertQueriesDoNotGrow($text, [
            'output' => fn(string $text): string => $this->renderOutput($text, false),
            'convert' => fn(string $text): string => RichText::convert($text),
        ]);
    }

    public function testLegacyMentionsOfATextAreLookedUpTogether(): void
    {
        Yii::$app->getModule('content')->settings->set(RichTextCompatibilityExtension::DB_SETTING_KEY, 1);
        $user = User::findOne(['username' => 'User2']);
        $space = Space::findOne(['id' => 1]);
        $text = function (int $count) use ($user, $space): string {
            $text = '';
            for ($i = 0; $i < $count; $i++) {
                $text .= '@-u0 @-u' . UUID::v4() . ' @-s' . UUID::v4() . ' @-u' . $user->guid . ' @-s' . $space->guid . ' ';
            }

            return $text;
        };

        $this->assertQueriesDoNotGrow($text, ['output' => $this->outputAll(...)]);
    }

    /**
     * Asserts that the number of queries to render a text does not grow with the number of its links, with and
     * without a runtime cache (console requests, e.g. queue jobs, have none)
     *
     * @param callable $text returns a text with the given number of sets of links
     * @param callable[] $renderers
     */
    private function assertQueriesDoNotGrow(callable $text, array $renderers): void
    {
        $runtimeCache = Yii::$app->runtimeCache;

        try {
            foreach ([$runtimeCache, new DummyCache()] as $cache) {
                Yii::$app->set('runtimeCache', $cache);

                foreach ($renderers as $name => $render) {
                    $render($text(1));

                    $cache->flush();
                    $queriesOfOne = $this->countQueries(fn() => $render($text(1)));

                    $cache->flush();
                    $queriesOfMany = $this->countQueries(fn() => $render($text(50)));

                    $message = $name . ' with ' . $cache::class;
                    $this->assertGreaterThan(0, $queriesOfOne, $message);
                    $this->assertSame($queriesOfOne, $queriesOfMany, $message);
                }
            }
        } finally {
            Yii::$app->set('runtimeCache', $runtimeCache);
        }
    }

    private function countQueries(callable $callback): int
    {
        $queries = fn(): int => (int) Yii::$app->db->createCommand("SHOW SESSION STATUS LIKE 'Questions'")->queryOne()['Value'];

        $before = $queries();
        $callback();

        // Without the query of the counter itself
        return $queries() - $before - 1;
    }

    private function renderOutput(string $text, bool $edit): string
    {
        return MentioningExtension::instance()->onBeforeOutput(new ProsemirrorRichText(['edit' => $edit]), $text);
    }

    private function outputAll(string $text): string
    {
        $richText = new ProsemirrorRichText();
        foreach (ProsemirrorRichText::getExtensions() as $extension) {
            $text = $extension->onBeforeOutput($richText, $text);
        }

        return $text;
    }
}
