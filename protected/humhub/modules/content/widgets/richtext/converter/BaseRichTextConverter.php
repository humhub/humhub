<?php

namespace humhub\modules\content\widgets\richtext\converter;

use cebe\markdown\GithubMarkdown;
use humhub\components\ActiveRecord;
use humhub\components\Event;
use humhub\helpers\Html;
use humhub\modules\content\components\ContentAddonActiveRecord;
use humhub\modules\content\interfaces\ContentOwner;
use humhub\modules\content\widgets\richtext\extensions\link\LinkParserBlock;
use humhub\modules\content\widgets\richtext\extensions\link\RichTextLinkExtension;
use humhub\modules\content\widgets\richtext\extensions\RichTextExtension;
use humhub\modules\content\widgets\richtext\ProsemirrorRichText;
use Throwable;
use Yii;

/**
 * This class serves as base class for richtext converters used to convert HumHub richtext to other formats.
 *
 * The base converter class extends GithubMarkdown Markdown parser to support:
 *  - `onBeforeParse` and `onAfterParse` events
 *  - new line by `\`
 *  - registration of richtext extensions
 *  - extended link/image regex e.g. for image size [Scaled Image](http://localhost/static/img/logo.png =150x)
 *
 * The [[addExtension()]] function can be used to add additional richtext extensions.
 * By default, all extensions registered in [[ProsemirrorRichText::getExtensions()]] are available.
 *
 * > Note: The result of this parser will not be encoded, so do not directly add the result to a HTML view without encoding it.
 *
 * @since 1.8
 */
abstract class BaseRichTextConverter extends GithubMarkdown
{
    /**
     * Option key for excluding blocks or extensions.
     * Note, this option affects the cached result.
     */
    public const OPTION_EXCLUDE = 'exclude';

    /**
     * Option key for overwriting default link target _blank.
     * Note, this option affects the cached result.
     */
    public const OPTION_LINK_TARGET = 'linkTarget';

    /**
     * Option key used for rendering links as plain text.
     * Note, this option affects the cached result.
     */
    public const OPTION_LINK_AS_TEXT = 'linkAsText';

    /**
     * Option key used for rendering images as links.
     * Note, this option affects the cached result.
     */
    public const OPTION_IMAGE_AS_LINK = 'imageAsLink';

    /**
     * Option key used for rendering images as url links.
     * Note, this option affects the cached result.
     */
    public const OPTION_IMAGE_AS_URL = 'imageAsText';

    /**
     * Option key for preventing link target attribute.
     * Note, this option affects the cached result.
     */
    public const OPTION_PREV_LINK_TARGET = 'prevLinkTarget';

    /**
     * Cache key can be used to cache parser results
     */
    public const OPTION_CACHE_KEY = 'cacheKey';

    /**
     * Maximum entries in the cache
     */
    public const MAX_CACHE_ENTRIES = 200;

    /**
     * @inheritdoc
     */
    public $keepListStartNumber = true;

    /**
     * @inheritdoc
     */
    public $html5 = true;

    /**
     * @var string
     */
    public $format;

    /**
     * @var array
     */
    public $options = [];

    /**
     * @event triggered before text is parsed
     */
    public const EVENT_BEFORE_PARSE = 'beforeParse';

    /**
     * @event triggered after text is parsed
     */
    public const EVENT_AFTER_PARSE = 'afterParse';

    /**
     * @var RichTextLinkExtension[]
     */
    protected $linkExtensions = [];

    /**
     * @var RichTextExtension[]
     */
    protected $extensions = [];

    /**
     * @var array
     */
    public static $cache = [];

    /**
     * @var bool whether or not to support `\\\n` backslash breaks
     * @see https://github.com/cebe/markdown/issues/169
     */
    protected $escapeBackslashBreak = true;


    /**
     * BaseRichTextParser constructor.
     */
    public function __construct(array $options = [])
    {
        $this->options = $options;

        foreach (ProsemirrorRichText::getExtensions() as $extension) {
            $this->addExtension($extension);
        }
    }

    /**
     * Converts markdown into HTML.
     *
     * @param string $text the richtext to parse
     * @return string the parser result
     */
    public static function process($text, $options = [])
    {
        $parser = new static($options);
        return $parser->parse($text);
    }

    /**
     * Builds a cache key for a given content. When using this function with specific parser options a $prefix should be
     * provided in order to not interfere with other parser results.
     *
     * Options only affecting the result within the `onAfterParse` will not alter the cached result and therefore can
     * be used without prefix.
     *
     * @param string|null $prefix a prefix used for use-cases with specific parser options to not interfere with other results
     * @return string
     */
    public static function buildCacheKeyForContent(ContentOwner $content, $prefix = null)
    {
        if ($content instanceof ContentAddonActiveRecord) {
            // prevent cache key for comments to use the same cache key of original content
            return static::buildCacheKeyForRecord($content, $prefix);
        }

        $result = 'content_' . $content->content->id;
        return $prefix ? $prefix . '_' . $result : $result;
    }

    /**
     * Builds a cache key for a given record. When using this function with specific parser options a $prefix should be
     * provided in order to not interfere with other parser results.
     *
     * Options only affecting the result within the `onAfterParse` will not alter the cached result and therefore can
     * be used without prefix.
     *
     * @param ContentOwner $content
     * @param string|null $prefix a prefix used for use-cases with specific parser options to not interfere with other results
     * @return string
     */
    public static function buildCacheKeyForRecord(ActiveRecord $record, $prefix = null)
    {
        $result = $record::class . '_' . $record->getUniqueId();
        return $prefix ? $prefix . '_' . $result : $result;
    }

    /**
     * This function can be used to flush existing parser result caches of this converter class
     */
    public static function flushCache()
    {
        static::$cache = [];
    }

    /**
     * Can be used to add additional richtext extensions
     */
    public function addExtension(RichTextExtension $extension)
    {
        $this->extensions[] = $extension;
        if ($extension instanceof RichTextLinkExtension) {
            $this->linkExtensions[] = $extension;
        }
    }

    /**
     * @inheritDoc
     */
    public function parse($text): string
    {
        try {
            $result = null;
            $cacheKey = $this->getOption(static::OPTION_CACHE_KEY);

            if ($cacheKey && isset(static::$cache[$cacheKey])) {
                $result = static::$cache[$cacheKey];
            }

            if ($result === null) {
                $result = $this->onBeforeParse($text);
                $result = parent::parse($result);

                // We cache the whole parser result, this way we can reuse the same result e.g. for different maxLength
                // or other post processes
                if ($cacheKey && count(static::$cache) < static::MAX_CACHE_ENTRIES) {
                    static::$cache[$cacheKey] = $result;
                }
            }

            return $this->onAfterParse($result);
        } catch (Throwable $t) {
            Yii::error($t);
            return '[ParserError]';
        }
    }

    /**
     * This function is called right before the parser starts parsing the given `$text`.
     * Sub classes may use this function to prepare the richtext prior to parsing.
     *
     * When overwriting, sub classes need to call:
     *
     * ```php
     * protected function onBeforeParse($text)
     * {
     *    $text = parent::onBeforeParse($text);
     *    // do some modification to text
     *    return $text;
     * }
     * ```
     *
     * @return mixed|string
     */
    protected function onBeforeParse($text)
    {
        $evt = new Event(['result' => $text]);
        Event::trigger($this, static::EVENT_BEFORE_PARSE, $evt);
        $text = (string)$evt->result;

        // Remove leading new backslash new lines e.g. "Test\\\n" -> "Test"
        $text = preg_replace('/\\\\(\n|\r){1,2}$/', '', $text);

        foreach ($this->extensions as $extension) {
            $text = $extension->onBeforeConvert($text, $this->format, $this->options);
        }

        return $text;
    }

    protected function renderAbsy($blocks)
    {
        if (!empty($this->getExcludes())) {
            $blocks = array_filter($blocks, fn(array $block): bool => !in_array($block[0], $this->getExcludes(), true));
        }

        return parent::renderAbsy($blocks);
    }


    /**
     * This function is called after the parser starts parsing the given `$text`.
     * Sub classes may use this function to manipulate the parser result.
     *
     * When overwriting, sub classes need to call:
     *
     * ```php
     * protected function onAfterParse($text)
     * {
     *    $text = parent::onAfterParse($text);
     *    // do some modification to text
     *    return $text;
     * }
     * ```
     */
    protected function onAfterParse($text): string
    {
        $evt = new Event(['result' => $text]);
        Event::trigger($this, static::EVENT_AFTER_PARSE, $evt);
        $text = $evt->result;

        foreach ($this->extensions as $extension) {
            $text = $extension->onAfterConvert($text, $this->format, $this->options);
        }

        return $text;
    }

    /**
     * @inheritDoc
     *
     * Parses for backslash hard breaks as `FirstLine\\\nSecondLine` if [[escapeBackslashBreak]] is active (default)
     *
     * @marker \
     * @see https://github.com/cebe/markdown/issues/169
     */
    protected function parseEscape($text)
    {
        # If the backslash is followed by a newline.
        # Note: GFM doesn't allow spaces after the backslash.
        if ($this->escapeBackslashBreak && isset($text[1]) && $text[1] === "\n") {
            $br = $this->html5 ? "<br>\n" : "<br />\n";
            # Return the line break
            return [['text', $br], 2];
        }

        # Otherwise parse the sequence normally
        return parent::parseEscape($text);

    }

    /**
     * Extends parent regex patter in order to support extension metadata as image size ![Scaled Image](http://localhost/static/img/logo.png =150x)
     * @return array|bool
     */
    protected function parseLinkOrImage($markdown)
    {
        $offset = $this->getLinkLabelLength((string) $markdown);
        if ($offset > 0) {
            $text = substr((string) $markdown, 1, $offset - 2);
            $markdown = substr((string) $markdown, $offset);

            $pattern = <<<REGEXP
				/(?(R) # in case of recursion match parentheses
					 \(((?>[^\s()]+)|(?R))*\)
				|      # else match a link with title
					^\((((?>[^\s()]+)|(?R))*)(\s+"(.*?)")?(\s+([^)]*))?\)
				)/x
REGEXP;
            if (preg_match($pattern, $markdown, $refMatches)) {
                // inline link
                return [
                    $text,
                    $refMatches[2] ?? '', // url
                    empty($refMatches[5]) ? null : $refMatches[5], // title
                    $offset + strlen($refMatches[0]), // offset
                    null, // reference key
                    empty($refMatches[7]) ? null : $refMatches[7], // extension metadata
                ];
            }
            if (preg_match('/^([ \n]?\[(.*?)\])?/s', $markdown, $refMatches)) {
                // reference style link
                if (empty($refMatches[2])) {
                    $key = strtolower($text);
                } else {
                    $key = strtolower($refMatches[2]);
                }
                return [
                    $text,
                    null, // url
                    null, // title
                    $offset + strlen($refMatches[0]), // offset
                    $key,
                ];
            }
        }
        return false;
    }

    /**
     * Returns the length of the link label `[...]` (brackets included) the given markdown starts with.
     *
     * The label may contain balanced brackets up to [[maximumNestingLevel]] levels deep. It is searched in one pass
     * and given up after that many unclosed brackets, as this is done for every `[` of a paragraph.
     *
     * @return int 0 if the markdown does not start with a link label
     */
    private function getLinkLabelLength(string $markdown): int
    {
        if (!str_starts_with($markdown, '[')) {
            return 0;
        }

        $length = strlen($markdown);
        $depth = 0;

        for ($i = 0; $i < $length; $i += 1 + strcspn($markdown, '[]', $i + 1)) {
            if ($markdown[$i] === '[') {
                if (++$depth > $this->maximumNestingLevel) {
                    return 0;
                }
            } elseif (--$depth === 0) {
                return $i + 1;
            }
        }

        return 0;
    }

    /**
     * Renders the given link block to plain text <text>(<url>).
     *
     * This function respects richtext link extensions and tries to determine a link extension by extension url. A
     * e.g. The plaintext conversion of a mention extension `[Some Name](metion:guid)` will be handled by the
     * `MentioningExtension` class.
     *
     * @return string
     */
    protected function renderLink($block)
    {
        return $this->renderLinkOrImage(new LinkParserBlock([
            'block' => $block,
            'parsedText' => is_string($block['text']) ? $block['text'] : $this->renderAbsy($block['text']),
        ]));
    }

    protected function renderLinkOrImage(LinkParserBlock $linkBlock)
    {
        if (!$linkBlock->getUrl()) {
            return $linkBlock->getParsedText();
        }

        foreach ($this->linkExtensions as $linkExtension) {
            if (in_array($linkExtension->key, $this->getExcludes())) {
                return '';
            }

            if ($linkExtension->validateExtensionUrl($linkBlock->getUrl())) {
                $linkExtension->onBeforeConvertLink($linkBlock);
                $linkBlock->toAbsoluteUrl();
                return $this->renderLinkExtension($linkExtension, $linkBlock);
            }
        }

        $linkBlock->toAbsoluteUrl();

        if ($linkBlock->isImage()) {
            return $this->renderPlainImage($linkBlock);
        }

        return $this->renderPlainLink($linkBlock);
    }

    private function getExcludes()
    {
        return $this->getOption(static::OPTION_EXCLUDE, []);
    }

    public function getOption(string $key, $default = null)
    {
        return $this->options[$key] ?? $default;
    }

    protected function renderImage($block)
    {
        if ($this->getOption(static::OPTION_IMAGE_AS_URL, false)) {
            return Html::encode($block['url']);
        }

        if ($this->getOption(static::OPTION_IMAGE_AS_LINK, false)) {
            $text = empty($block['text']) ? $block['url'] : $block['text'];
            $linkBlock = $block;
            $linkBlock[0] = 'link';
            $linkBlock['text'] = [['text', $this->renderImageText((string) $text)]];
            return $this->renderPlainLink(new LinkParserBlock(['block' => $linkBlock]));
        }

        $linkBlock = new LinkParserBlock([
            'block' => $block,
            'isImage' => true,
        ]);

        // Set after init(), which removes an alignment mark from the text
        $text = $linkBlock->getText();
        $linkBlock->setParsedText(is_string($text) ? $this->renderImageText($text) : $this->renderAbsy($text));

        return $this->renderLinkOrImage($linkBlock);
    }

    /**
     * Renders the text of an image for the output format, e.g. when it is printed instead of the image.
     *
     * The text of an image is not parsed, so it is not encoded by the parser like the text of a link.
     *
     * @param string $text the text of the image
     * @return string
     * @since 1.20
     */
    protected function renderImageText(string $text): string
    {
        return $text;
    }

    protected function renderLinkExtension(RichTextLinkExtension $ext, LinkParserBlock $linkBlock): string
    {
        if ($linkBlock->getResult()) {
            return $linkBlock->getResult();
        }

        if ($linkBlock->isImage()) {
            return $this->renderPlainImage($linkBlock);
        }

        return $this->renderPlainLink($linkBlock);
    }

    protected function renderPlainLink(LinkParserBlock $linkBlock): string
    {
        $block = $linkBlock->block;

        if (isset($block['refkey'])) {
            if (($ref = $this->lookupReference($block['refkey'])) !== false) {
                $block = array_merge($block, $ref);
            } else {
                return $block['orig'];
            }
        }

        if ($this->getOption(static::OPTION_LINK_AS_TEXT, false)) {
            return $this->renderAbsy($block['text']);
        }

        $target = Html::encode($this->getOption(static::OPTION_LINK_TARGET, '_blank'));
        $targetAttr = !$this->getOption(static::OPTION_PREV_LINK_TARGET, false) ? " target=\"$target\"" : '';

        // The link of an extension that is not available (e.g. its module is disabled) leads to its url
        $extensionUrl = RichTextLinkExtension::getExtensionTargetUrl($block['url']);
        $url = $extensionUrl ?? $block['url'];

        // The meaning of the title of an extension link is up to the extension, so it is not shown without it
        $showTitle = $extensionUrl === null && !empty($block['title']);

        return '<a href="' . htmlspecialchars((string) $url, ENT_COMPAT | ENT_HTML401, 'UTF-8') . '"' . $targetAttr
            . (!$showTitle ? '' : ' title="' . htmlspecialchars((string) $block['title'], ENT_COMPAT | ENT_HTML401 | ENT_SUBSTITUTE, 'UTF-8') . '"')
            . '>' . $this->renderAbsy($block['text']) . '</a>';
    }

    protected function renderPlainImage(LinkParserBlock $linkBlock): string
    {
        $block = $linkBlock->block;

        if (isset($block['refkey'])) {
            if (($ref = $this->lookupReference($block['refkey'])) !== false) {
                $linkBlock->block = array_merge($block, $ref);
            } else {
                if (str_starts_with((string) $block['orig'], '![')) {
                    return '![' . $this->renderAbsy($this->parseInline(substr((string) $block['orig'], 2)));
                }
                return $block['orig'];
            }
        }

        return match ($linkBlock->getType()) {
            'video' => Html::tag('video', '', $linkBlock->getVideoAttributes()),
            'audio' => Html::tag('audio', '', $linkBlock->getAudioAttributes()),
            default => Html::tag('img', '', $linkBlock->getImageAttributes()),
        };
    }

    /**
     * Helper function to translate br tags to new lines
     * @return string
     */
    protected function br2nl($text)
    {
        return preg_replace('/\<br(\s*)?\/?\>/i', "\n", (string)$text);
    }

    /**
     * @inheritdoc
     */
    protected function consumeOl($lines, $current)
    {
        $result = parent::consumeOl($lines, $current);

        if (is_array($lines) && count($lines) > 0 && !empty($result[0]['items'])) {
            $result[0]['origNums'] = [];
            $i = array_keys($result[0]['items'])[0];
            // $lines are all lines of the text, the list consists of the lines $current to $result[1]
            for ($l = $current; $l <= $result[1] && isset($lines[$l]); $l++) {
                if (preg_match('/^(\d+)\./', (string) $lines[$l], $num)) {
                    $result[0]['origNums'][$i++] = $num[1];
                }
            }
        }

        return $result;
    }
}
