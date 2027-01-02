<?php

namespace humhub\modules\content\widgets\richtext\extensions\link;

use humhub\modules\content\widgets\richtext\extensions\RichTextContentExtension;
use humhub\modules\content\widgets\richtext\extensions\RichTextExtensionMatch;
use humhub\modules\content\widgets\richtext\ProsemirrorRichText;

class RichTextLinkExtension extends RichTextContentExtension
{
    /**
     * The schemes of ordinary links and those a browser would execute or open as a document, a link with one of them
     * is never a link of an extension. Keep in sync with `NON_EXTENSION_SCHEMES` of `linkUtil.js`.
     *
     * @since 1.20
     */
    public const NON_EXTENSION_SCHEMES = ['http', 'https', 'ftp', 'ftps', 'mailto', 'javascript', 'data', 'vbscript', 'file', 'blob'];

    /**
     * Can be used to scan for link extensions of the form [<text>](<extension>:<url> "<title>") in which the actual meaning
     * of the placeholders is up to the extension itself.
     *
     * @param $text string rich text content to parse
     * @param $extension string|null extension string if not given all extension types will be included
     * @return RichTextExtensionMatch[]
     */
    public static function scanLinkExtension($text, $extension = null)
    {
        return (new static(['key' => $extension]))->scanExtension($text);
    }

    /**
     * Can be used to scan and replace link extensions of the form [<text>](<extension>:<url> "<title>") in which the actual meaning
     * of the placeholders is up to the extension itself.
     *
     * @param string|null $text rich text content to parse
     * @param string|null $extension extension string if not given all extension types will be included
     * @param callable $callback callable expecting RichTextExtensionMatch as first parameter
     * @return mixed
     */
    public static function replaceLinkExtension(?string $text, ?string $extension, callable $callback)
    {
        return (new static(['key' => $extension]))->replaceExtension($text, $callback);
    }

    /**
     * @return string
     */
    public function initMatch(array $match): RichTextExtensionMatch
    {
        return new RichTextLinkExtensionMatch(['match' => $match]);
    }

    public static function convertToPlainText($text, $url)
    {
        // The link of an extension that is not available (e.g. its module is disabled) leads to the url it carries
        $url = static::getExtensionTargetUrl($url) ?? $url;

        if (!static::validateNonExtensionUrl($url)) {
            return $text;
        }

        return trim((string) $text) . '(' . $url . ')';
    }

    public static function validateNonExtensionUrl($url)
    {
        $protocols = ['http', 'https', 'mailto', '#', 'ftp', 'ftps', '/'];
        foreach ($protocols as $protocol) {
            if (str_starts_with((string) $url, $protocol . ':')) {
                return true;
            }
        }

        return false;
    }

    /**
     * The url of a link `<extension>:<http(s) url>`, e.g. `https://example.com` of `my-extension:https://example.com`.
     *
     * A reader whose rich text has no extension for such a link (e.g. its module is disabled) gets a link to this url
     * instead of a dead link.
     *
     * @param string|null $url the link url
     * @return string|null the http(s) url the extension link leads to, null if the url is not an extension link of this form
     * @since 1.20
     */
    public static function getExtensionTargetUrl(?string $url): ?string
    {
        if (!preg_match('/^([a-z][a-z0-9_-]+):(https?:\/\/.+)$/is', (string) $url, $match)) {
            return null;
        }

        if (in_array(strtolower($match[1]), self::NON_EXTENSION_SCHEMES, true)) {
            return null;
        }

        return $match[2];
    }

    /**
     * @param array $match
     */
    public function getRegex(): string
    {
        return static::getLinkExtensionPattern($this->key);
    }

    public function validateExtensionUrl(string $url): bool
    {
        return str_starts_with($url, $this->key . ':');
    }

    public static function buildLink(string $text, string $url, ?string $title = null): string
    {
        if (!$title) {
            return '[' . $text . '](' . $url . ')';
        }

        return '[' . $text . '](' . $url . ' "' . $title . '")';
    }

    public static function buildExtensionLink(string $text, string $extensionId, ?string $title = null, string $addition = ''): string
    {
        if (!empty($addition)) {
            $addition = ' ' . $addition;
        }

        if (!$title) {
            return '[' . $text . '](' . static::instance()->key . ':' . $extensionId . $addition . ')';
        }

        return '[' . $text . '](' . static::instance()->key . ':' . $extensionId . ' "' . $title . '"' . $addition . ')';
    }

    public function cutExtensionKeyFromUrl(string $url): string
    {
        if (!$this->validateExtensionUrl($url)) {
            return $url;
        }

        return substr($url, strlen($this->key . ':'));
    }

    /**
     * @param string|null $extension the extension to parse, if not set all extensions are included
     * @return string the regex pattern for a given extension or all extension if no specific extension string is given
     */
    public static function getLinkExtensionPattern($extension = '[a-zA-Z-_]+'): string
    {
        $extension ??= '[a-zA-Z-_]+';

        // [<text>](<extension>:<id> "<title>" <addition>   )
        // <text> holds escaped characters (the editor escapes brackets) and pairs of brackets, but no other link: that
        // one is the link then, as in the browser.
        // Linear time on any text: <text> ends at an unpaired "[" (the link starts at the last one, as in the
        // browser), and <id> does not give back characters, which <addition> would only scan again
        $chars = '\\\\.|[^\[\]\\\\]++';

        return '/(?<!\\\\)!?\[((?:' . $chars . '|\[(?:' . $chars . ')*+\](?!\())*+)\]\((' . $extension . '):{1}([^\)\s]*+)(?:\s)?(?:"([^"]*)")?(?:\s)?([^\)]*)\)/is';
    }

    public function onBeforeConvert(string $text, string $format, array $options = []): string
    {
        return $text;
    }

    public function onBeforeConvertLink(LinkParserBlock $linkBlock): void
    {
        // TODO: Implement onBeforeConvertLink() method.
    }

    public function onBeforeOutput(ProsemirrorRichText $richtext, string $output): string
    {
        return $output;
    }

    public function onAfterOutput(ProsemirrorRichText $richtext, string $output): string
    {
        return $output;
    }
}
