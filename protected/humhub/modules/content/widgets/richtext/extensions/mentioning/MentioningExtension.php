<?php

namespace humhub\modules\content\widgets\richtext\extensions\mentioning;

use humhub\helpers\Html;
use humhub\libs\UUID;
use humhub\modules\content\components\ContentActiveRecord;
use humhub\modules\content\components\ContentAddonActiveRecord;
use humhub\modules\content\components\ContentContainerActiveRecord;
use humhub\modules\content\widgets\richtext\extensions\link\LinkParserBlock;
use humhub\modules\content\widgets\richtext\extensions\link\RichTextLinkExtension;
use humhub\modules\content\widgets\richtext\extensions\link\RichTextLinkExtensionMatch;
use humhub\modules\content\widgets\richtext\ProsemirrorRichText;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\Mentioning;
use humhub\modules\user\models\User;
use humhub\components\ActiveRecord;

/**
 * This LinkExtension is used to represent mentionings in the richtext as:
 *
 * [<name>](mention:<guid> "<url>")
 */
class MentioningExtension extends RichTextLinkExtension
{
    public $key = 'mention';

    /**
     * @var array<string, ContentContainerActiveRecord|null> the users and spaces mentioned in the text which is
     * converted, see [[findContainers()]]
     */
    private array $containers = [];

    /**
     * @var int see [[getReaderDependentLookups()]]
     */
    private static int $readerDependentLookups = 0;

    public function onBeforeOutput(ProsemirrorRichText $richtext, string $output): string
    {
        $containers = self::findContainers($this->scanExtension($output));

        return static::replace($output, function (RichTextLinkExtensionMatch $match) use ($richtext, $containers): string {
            $container = self::findContainer($match->getExtensionId(), $containers);

            if (!$container instanceof \humhub\modules\content\components\ContentContainerActiveRecord) {
                // If no user or visible space was found we leave out the url in the non edit mode.
                return $richtext->edit
                    ? static::buildExtensionLink($match->getText(), $match->getExtensionId(), $match->getTitle())
                    : static::buildMentioningNotFound($match->getText(), $match->getExtensionId());
            }

            if ($container instanceof User) {
                return $container->isActive()
                    ? static::buildMentioning($container)
                    : static::buildMentioningNotFound($match->getText(), $match->getExtensionId());
            }

            if ($container instanceof Space) {
                return self::buildMentioning($container);
            }

            return '';
        });
    }

    /**
     * @inheritDoc
     */
    public function onBeforeConvert(string $text, string $format, array $options = []): string
    {
        $this->containers = self::findContainers($this->scanExtension($text));

        return parent::onBeforeConvert($text, $format, $options);
    }

    /**
     * @inheritDoc
     */
    public function onAfterConvert(string $text, string $format, array $options = []): string
    {
        $this->containers = [];

        return parent::onAfterConvert($text, $format, $options);
    }

    /**
     * @inheritDoc
     */
    public function onBeforeConvertLink(LinkParserBlock $linkBlock): void
    {
        $guid = $this->cutExtensionKeyFromUrl($linkBlock->getUrl());

        $container = self::findContainer($guid, $this->containers);

        if (!$container instanceof ContentContainerActiveRecord || ($container instanceof User && !$container->isActive())) {
            $linkBlock->setResult('@' . $linkBlock->getParsedText());
            return;
        }

        $name = '@' . $container->getDisplayName();

        // The HTML converters print the text of a link as it is, the other converters use the parsed text
        $linkBlock->setBlock($linkBlock->isImage() ? $name : Html::encode($name), $container->createUrl(null, [], true));
        $linkBlock->setParsedText($name);
    }

    /**
     * Finds a mentioned user or space: from the ones of the text if given, a value which is no GUID not at all.
     * A space only if the current user can see it, as the mentioning search offers only those.
     *
     * @param array<string, ContentContainerActiveRecord|null> $containers the ones of the text, see [[findContainers()]]
     */
    private static function findContainer(string $guid, array $containers): ?ContentContainerActiveRecord
    {
        if (UUID::validate($guid) === null) {
            return null;
        }

        $guid = strtolower($guid);
        if (array_key_exists($guid, $containers)) {
            return $containers[$guid];
        }

        return User::findOne(['guid' => $guid]) ?? self::findVisibleSpaces([$guid])[$guid] ?? null;
    }

    /**
     * Finds the users and spaces mentioned in a text together, with one query each, as a text can contain thousands
     * of mentionings
     *
     * @param RichTextLinkExtensionMatch[] $matches
     * @return array<string, ContentContainerActiveRecord|null> by lower case GUID, null if none was found or the
     * space is not visible for the current user
     */
    private static function findContainers(array $matches): array
    {
        $containers = [];
        foreach ($matches as $match) {
            $guid = strtolower((string) $match->getExtensionId());
            if (UUID::validate($guid) !== null) {
                $containers[$guid] = null;
            }
        }

        if ($containers === []) {
            return [];
        }

        $guids = array_keys($containers);
        foreach (User::find()->andWhere(['user.guid' => $guids])->with('profile')->all() as $user) {
            $containers[strtolower((string) $user->guid)] = $user;
        }

        // Spaces for the GUIDs of no user
        $spaceGuids = array_keys(array_filter($containers, static fn(?ContentContainerActiveRecord $container): bool => !$container instanceof \humhub\modules\content\components\ContentContainerActiveRecord));
        foreach (self::findVisibleSpaces($spaceGuids) as $guid => $space) {
            $containers[$guid] = $space;
        }

        return $containers;
    }

    /**
     * Finds the mentioned spaces the current user can see, and counts the lookups whose result depends on the user,
     * see [[getReaderDependentLookups()]]
     *
     * @param string[] $guids lower case GUIDs
     * @return array<string, Space> by lower case GUID
     * @internal also used for the old mentionings of the compatibility mode
     */
    public static function findVisibleSpaces(array $guids): array
    {
        if ($guids === []) {
            return [];
        }

        $spaces = [];
        foreach (Space::find()->visible()->andWhere(['space.guid' => $guids])->all() as $space) {
            $spaces[strtolower((string) $space->guid)] = $space;
        }

        foreach (array_unique($guids) as $guid) {
            if (!isset($spaces[$guid]) || $spaces[$guid]->visibility != Space::VISIBILITY_ALL) {
                self::$readerDependentLookups++;
            }
        }

        return $spaces;
    }

    /**
     * The number of mentioned spaces looked up so far in this request whose result depends on the current user: a
     * space not visible for all, or a GUID of no space the user can see. A mentioned space is shown with its current
     * name and URL only to the users who can see it. A cache that shares a rendered text between users (e.g. the
     * comment payloads) compares this number before and after rendering, and does not keep a text that depends on
     * the user.
     *
     * @since 1.20
     */
    public static function getReaderDependentLookups(): int
    {
        return self::$readerDependentLookups;
    }

    public static function buildMentioning(ContentContainerActiveRecord $container, $urlScheme = false): string
    {
        $name = self::toMentioningLabel($container->getDisplayName());

        if ($container instanceof User && !$container->isActive()) {
            return static::buildMentioningNotFound($name, $container->guid);
        }

        return static::buildLink($name, 'mention:' . $container->guid, $container->getUrl($urlScheme));
    }

    /**
     * Removes from a user or space name what could end the label of a mentioning early or keep it open, so that the
     * name can not add markdown to the texts it is mentioned in. The browser renders the label as it is written,
     * so escaping would be displayed.
     */
    private static function toMentioningLabel(string $name): string
    {
        return preg_replace('/[\r\n]+/', ' ', str_replace(['[', ']', '\\', '`', '<', '>', '|'], '', $name));
    }

    private static function buildMentioningNotFound($name, $guid): string
    {
        return static::buildExtensionLink($name, $guid);
    }

    public function onPostProcess(string $text, ActiveRecord $record, ?string $attribute, array &$result): string
    {
        $result[$this->key] = [];

        // We currently only support mentionings in content or content addon records
        if (!($record instanceof ContentActiveRecord) && !($record instanceof ContentAddonActiveRecord)) {
            return $text;
        }

        foreach ($this->scanExtension($text) as $match) {
            if ($match->getExtensionId()) {
                $mention = Mentioning::mention($match->getExtensionId(), $record);
                if (!empty($mention)) {
                    $result[$this->key][] = $mention[0];
                }
            }
        }

        // Compatibility with HumHub < 1.8
        $result['mentioning'] = $result[$this->key];

        return $text;
    }
}
