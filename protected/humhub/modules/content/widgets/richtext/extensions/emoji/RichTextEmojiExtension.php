<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\modules\content\widgets\richtext\extensions\emoji;

use humhub\components\ActiveRecord;
use humhub\modules\content\widgets\richtext\extensions\RichTextExtension;
use humhub\modules\content\widgets\richtext\ProsemirrorRichText;
use yii\base\Model;

/**
 * Converts the emoji shortcodes of rich texts saved before 1.20 (`:smile:`, `;smile;`) to the emoji itself.
 *
 * Rich texts store emojis as Unicode since 1.20. Older texts are converted when they are read (output, editor,
 * API, converters) and written back converted when they are saved again. Only names of the frozen map
 * `legacy-shortcodes.php` are converted, never inside code, link targets and URLs, and not where the colons or
 * semicolons rather belong to the text (`a;b;c`, `00:1a:cd:ee`), see [[isShortcode()]].
 */
class RichTextEmojiExtension extends Model implements RichTextExtension
{
    /**
     * What keeps its text: fenced code blocks, code spans, the target and title of a link or image, and URLs
     */
    private const SKIP_REGEX = '/^ {0,3}(`{3,}|~{3,})[^\n]*\n.*?(?:^ {0,3}\1[`~]*[ \t]*$|\z)'
        . '|(`+)(?:(?!\n[ \t]*\n).)*?(?<!`)\2(?!`)'
        . '|\]\((?:\\\\.|[^()\\\\\n]++|\((?:\\\\.|[^()\\\\\n]++)*+\))*+\)'
        . '|\bhttps?:\/\/[^\s<>\])]++/msi';

    /**
     * Names which are also common between colons in other text: up to two characters, and (hexadecimal) numbers
     */
    private const AMBIGUOUS_NAME_REGEX = '/^(?:..?|[0-9a-f]+)$/i';

    /**
     * @var array<string, string>|null name => emoji
     */
    private static ?array $emojis = null;

    /**
     * @inheritdoc
     */
    public function onBeforeOutput(ProsemirrorRichText $richtext, string $output): string
    {
        return static::convertEmojiToUtf8($output);
    }

    /**
     * @inheritdoc
     */
    public function onAfterOutput(ProsemirrorRichText $richtext, string $output): string
    {
        return $output;
    }

    /**
     * @inheritdoc
     */
    public function onPostProcess(string $text, ActiveRecord $record, ?string $attribute, array &$result): string
    {
        return static::convertEmojiToUtf8($text);
    }

    /**
     * @inheritdoc
     */
    public function onBeforeConvert(string $text, string $format, array $options = []): string
    {
        return static::convertEmojiToUtf8($text);
    }

    /**
     * @inheritdoc
     */
    public function onAfterConvert(string $text, string $format, array $options = []): string
    {
        return $text;
    }

    /**
     * Replaces the legacy emoji shortcodes of the markdown text, except in code, link targets and URLs
     */
    public static function convertEmojiToUtf8(?string $text): string
    {
        $text = (string)$text;
        if (!str_contains($text, ':') && !str_contains($text, ';')) {
            return $text;
        }

        $result = '';
        $offset = 0;
        preg_match_all(self::SKIP_REGEX, $text, $skipped, PREG_OFFSET_CAPTURE);
        foreach ($skipped[0] as [$skip, $position]) {
            $result .= self::replaceShortcodes(substr($text, $offset, $position - $offset)) . $skip;
            $offset = $position + strlen($skip);
        }

        return $result . self::replaceShortcodes(substr($text, $offset));
    }

    private static function replaceShortcodes(string $text): string
    {
        $result = '';
        $offset = 0;
        $length = strlen($text);
        // The end of the last emoji: the next one may follow without a space
        $emojiEnd = 0;

        while (($start = $offset + strcspn($text, ':;', $offset)) < $length) {
            $name = self::findName($text, $start);
            if ($name !== null && self::isShortcode($text, $start, $name, $start === $emojiEnd)) {
                $end = $start + strlen($name) + 2;
                $result .= substr($text, $offset, $start - $offset) . self::getEmojis()[$name];
                $offset = $emojiEnd = $end;
            } else {
                $result .= substr($text, $offset, $start + 1 - $offset);
                $offset = $start + 1;
            }
        }

        return $result . substr($text, $offset);
    }

    /**
     * The emoji name between the colon or semicolon at the position and the next one
     */
    private static function findName(string $text, int $start): ?string
    {
        $end = strpos($text, $text[$start], $start + 1);
        if ($end === false) {
            return null;
        }

        $name = substr($text, $start + 1, $end - $start - 1);

        return isset(self::getEmojis()[$name]) ? $name : null;
    }

    /**
     * Whether `:name:` or `;name;` is an emoji, or part of a list, an address or code. It is told from the sides on
     * which a word (or another colon) follows directly:
     *
     * - `;name;` and ambiguous names (`:a:`, `:100:`): on none;
     * - a name that is one word (`:key:`): not on both, `Hi:smile:` is an emoji, `foo:key:bar` is none;
     * - any other name (`:slightly_smiling_face:`) is always an emoji.
     */
    private static function isShortcode(string $text, int $start, string $name, bool $followsEmoji): bool
    {
        if ($text[$start] === ':' && !ctype_alnum($name)) {
            return true;
        }

        $end = $start + strlen($name) + 2;
        $before = $followsEmoji ? '' : mb_substr(substr($text, max(0, $start - 4), min(4, $start)), -1);
        $after = mb_substr(substr($text, $end, 4), 0, 1);
        if ($after === $text[$start] && self::findName($text, $end) !== null) {
            $after = '';
        }

        // Scripts without spaces between words have no such notations
        $regex = '/^[\p{Latin}\p{N}_:;]$/u';
        $attached = (int)preg_match($regex, $before) + (int)preg_match($regex, $after);

        return $attached === 0
            || ($attached === 1 && $text[$start] === ':' && !preg_match(self::AMBIGUOUS_NAME_REGEX, $name));
    }

    /**
     * @return array<string, string> name => emoji
     */
    private static function getEmojis(): array
    {
        return self::$emojis ??= require __DIR__ . '/legacy-shortcodes.php';
    }
}
