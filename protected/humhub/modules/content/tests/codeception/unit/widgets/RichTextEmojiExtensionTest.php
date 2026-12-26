<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace tests\codeception\unit\modules\content\widgets;

use Codeception\Attribute\DataProvider;
use humhub\modules\content\widgets\richtext\extensions\emoji\RichTextEmojiExtension;
use humhub\modules\content\widgets\richtext\ProsemirrorRichTextEditor;
use humhub\modules\content\widgets\richtext\RichText;
use humhub\modules\post\models\Post;
use tests\codeception\_support\HumHubDbTestCase;

/**
 * Rich texts saved before 1.20 store emojis as shortcodes, converted on read and written back as Unicode on save
 */
class RichTextEmojiExtensionTest extends HumHubDbTestCase
{
    #[DataProvider('legacyShortcodes')]
    public function testConvertsLegacyShortcodes(string $text, string $expected): void
    {
        $this->assertSame($expected, RichTextEmojiExtension::convertEmojiToUtf8($text));
    }

    public static function legacyShortcodes(): array
    {
        return [
            'name of the picker' => [':grinning face: :thumbs up:', '😀 👍'],
            'legacy name' => [':smile: :slightly_smiling_face: :+1: :-1: :heart:', '😄 🙂 👍 👎 ❤️'],
            'editor before 1.3' => [';smile; ;heart_eyes;', '😄 😍'],
            'markdown escape of the editor' => [':keycap \\*: :keycap #:', '*️⃣ #️⃣'],
            'quotes in the name' => [':Japanese “free of charge” button:', '🈚'],
            'unknown name' => [':not_an_emoji: and :smile:', ':not_an_emoji: and 😄'],
            'colons of other text' => ['10:30: a:foo:smile:', '10:30: a:foo😄'],
            'next to each other' => [':smile::smile::+1: ;smile;;heart; :de::fr:', '😄😄👍 😄❤️ 🇩🇪🇫🇷'],
            'next to a word' => ['Hi:smile: haha:joy: :heart:you', 'Hi😄 haha😂 ❤️you'],
            'between words' => ['Hi:slightly_smiling_face:you', 'Hi🙂you'],
            'between words without spaces' => ['你好:smile:再见', '你好😄再见'],
            'short names' => ['(:ok:) :a:, :100:!', '(🆗) 🅰️, 💯!'],
            'text of a link and after it' => ['[Hi :smile:](https://example.com) :heart:', '[Hi 😄](https://example.com) ❤️'],
            'no emoji' => ['Hello: world; again', 'Hello: world; again'],
        ];
    }

    #[DataProvider('otherTexts')]
    public function testKeepsOtherText(string $text): void
    {
        $this->assertSame($text, RichTextEmojiExtension::convertEmojiToUtf8($text));
    }

    public static function otherTexts(): array
    {
        return [
            'list with semicolons' => ['a;b;c and 1;id;name;100;x and de;fr;it;es and Obst;cake;sun;fire'],
            'mac address' => ['00:1a:2b:cd:ee:ff'],
            'ipv6 address' => ['fe80::a:b:1 and 2001:db8:a:b:100:1234:cd:1'],
            'code outside a code span' => ['std::cout x::a::b foo:key:bar config:lock:now'],
            'time and ratio' => ['12:100:30 1:1234:5'],
            'link target' => ['[Docs](https://example.com/wiki/Help:smile:Start)'],
            'link target with brackets and title' => ['[Docs](https://example.com/a_(b):smile: "Title :smile:") x'],
            'image target' => ['![x](https://example.com/img:100:.png =100x)'],
            'mention' => ['[Name](mention:abc "/u/name:smile:/")'],
            'address' => ['See https://example.com/a:smile:b and <https://example.com/:heart:>'],
        ];
    }

    public function testKeepsCode(): void
    {
        $text = "`:smile:` and ``a :smile: ``\n\n```\n:smile:\n```\n\n~~~\n;smile;\n~~~\n\n:smile:";

        $this->assertSame(
            "`:smile:` and ``a :smile: ``\n\n```\n:smile:\n```\n\n~~~\n;smile;\n~~~\n\n😄",
            RichTextEmojiExtension::convertEmojiToUtf8($text),
        );
    }

    public function testKeepsUnclosedCodeBlock(): void
    {
        $this->assertSame("😄\n```\n:smile:", RichTextEmojiExtension::convertEmojiToUtf8(":smile:\n```\n:smile:"));
    }

    public function testOutput(): void
    {
        $this->assertStringContainsString('Hi 😄', RichText::output('Hi :smile:'));
        $this->assertSame('Hi 😄', RichText::outputMarkdown('Hi :smile:'));
        $this->assertSame('Hi 😄', RichText::convert('Hi :smile:', RichText::FORMAT_PLAINTEXT));
    }

    public function testEditorStartsWithUnicode(): void
    {
        $this->assertStringContainsString('Hi 😄', ProsemirrorRichTextEditor::widget([
            'name' => 'message',
            'value' => 'Hi :smile:',
        ]));
    }

    public function testSaveWritesUnicode(): void
    {
        $post = Post::findOne(['id' => 1]);
        $post->updateAttributes(['message' => 'Hi :smile: `:smile:`']);

        RichText::postProcess($post->message, $post, 'message');

        $this->assertSame('Hi 😄 `:smile:`', Post::findOne(['id' => 1])->message);
    }
}
