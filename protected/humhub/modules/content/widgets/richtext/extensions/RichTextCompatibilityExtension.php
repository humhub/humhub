<?php

namespace humhub\modules\content\widgets\richtext\extensions;

use humhub\components\ActiveRecord;
use humhub\libs\UUID;
use humhub\models\UrlOembed;
use humhub\modules\content\Module;
use humhub\modules\content\widgets\richtext\extensions\mentioning\MentioningExtension;
use humhub\modules\content\widgets\richtext\ProsemirrorRichText;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use Yii;
use yii\base\Model;

/**
 * This extension is used to support legacy richtext format (HumHub <1.3).
 *
 * The legacy format uses a different syntax for emoji, mentioning, oembed.
 *
 * This conversion can be deactivated either by module configuration or by module db setting `richtextCompatMode`.
 */
class RichTextCompatibilityExtension extends Model implements RichTextExtension
{
    /**
     * Content module db setting used to deactivate this feature
     */
    public const DB_SETTING_KEY = 'richtextCompatMode';

    /**
     * @inheritdoc
     */
    public function onBeforeOutput(ProsemirrorRichText $richtext, string $output): string
    {
        if (!$this->isCompatibilityMode()) {
            return $output;
        }

        $output = static::translateEmojis($output);
        $output = static::translateLinks($output);
        return static::translateMentionings($output);
    }

    /**
     * Replace emojis from text to img tag
     *
     * @param string $text Contains the complete message
     * @param string $show show smilies or remove it (for activities and notifications)
     */
    public static function translateEmojis(string $text): string
    {
        $emojis = [
            'Relaxed', 'Yum', 'Relieved', 'Hearteyes', 'Cool', 'Smirk',
            'KissingClosedEyes', 'StuckOutTongue', 'StuckOutTongueWinkingEye', 'StuckOutTongueClosedEyes', 'Disappointed', 'Frown',
            'ColdSweat', 'TiredFace', 'Grin', 'Sob', 'Gasp', 'Gasp2',
            'Laughing', 'Joy', 'Sweet', 'Satisfied', 'Innocent', 'Wink',
            'Ambivalent', 'Expressionless', 'Sad', 'Slant', 'Worried', 'Kissing',
            'KissingHeart', 'Angry', 'Naughty', 'Furious', 'Cry', 'OpenMouth',
            'Fearful', 'Confused', 'Weary', 'Scream', 'Astonished', 'Flushed',
            'Sleeping', 'NoMouth', 'Mask', 'Worried', 'Smile', 'Muscle',
            'Facepunch', 'ThumbsUp', 'ThumbsDown', 'Beers', 'Cocktail', 'Burger',
            'PoultryLeg', 'Party', 'Cake', 'Sun', 'Fire', 'Heart',
        ];

        $emojiMapping = [
            'Cool' => 'sunglasses',
            'Hearteyes' => 'heart_eyes',
            'KissingClosedEyes' => 'kissing_closed_eyes',
            'StuckOutTongue' => 'stuck_out_tongue',
            'StuckOutTongueWinkingEye' => 'stuck_out_tongue_winking_eye',
            'StuckOutTongueClosedEyes' => 'stuck_out_tongue_closed_eyes',
            'Frown' => 'frowning_face',
            'ColdSweat' => 'cold_sweat',
            'TiredFace' => 'tired_face',
            'Gasp' => 'open_mouth',
            'Gasp2' => 'astonished',
            'Sweet' => 'grin',
            'Ambivalent' => 'neutral_face',
            'Sad' => 'disappointed',
            'Slant' => 'confused',
            'KissingHeart' => 'kissing_heart',
            'Naughty' => 'rage',
            'Furious' => 'angry',
            'OpenMouth' => 'open_mouth',
            'NoMouth' => 'no_mouth',
            'ThumbsUp' => 'thumbsup',
            'ThumbsDown' => 'thumbsdown',
            'Burger' => 'hamburger',
            'PoultryLeg' => 'poultry_leg',
            'Party' => 'beers',
            'sun' => 'sun_with_face',
        ];

        return preg_replace_callback('@;(\w*?);@', function ($hit) use (&$emojis, &$emojiMapping): string {
            if (array_key_exists($hit[1], $emojiMapping)) {
                return ':' . $emojiMapping[$hit[1]] . ':';
            }
            if (in_array($hit[1], $emojis)) {
                return ':' . strtolower($hit[1]) . ':';
            }
            return $hit[0];
        }, $text);
    }

    /**
     * Translates links to either default markdown links or oembeds.
     */
    private static function translateLinks(string $text): string
    {
        return preg_replace_callback('/(?<=^|\s)(https?:\/\/(?:www\.|(?!www))[^\s\.]+\.[^\s\]\)\\"\'\<]{2,})(?=$|\s)/', function ($hit): string {
            $url = $hit[0];
            return UrlOembed::getOEmbed($url) ? '[' . $url . '](oembed:' . $url . ')' : $url;
        }, $text);
    }

    /**
     * Translates old mentionings to new markdown based mentionings.
     */
    private static function translateMentionings(string $text): string
    {
        $pattern = '@\@\-([us])([\w\-]*?)($|[\.,:;\'"!\?\s])@';
        $containers = self::findMentionedContainers(preg_match_all($pattern, $text, $hits) ? $hits : [[], [], []]);

        return preg_replace_callback($pattern, function ($hit) use ($containers): string {
            $container = $containers[$hit[1]][strtolower($hit[2])] ?? null;

            if ($container === null) {
                return '';
            }

            return MentioningExtension::buildMentioning($container);
        }, $text);
    }

    /**
     * Finds the users and spaces of old mentionings together, with one query each, as a text can contain thousands
     * of mentionings, and a value which is no GUID not at all. A space only if the current user can see it, as in
     * MentioningExtension.
     *
     * @param array $hits the type ('u' or 's') of each mentioning in $hits[1], its GUID in $hits[2]
     * @return array<string, array<string, User|Space>> by type and lower case GUID
     */
    private static function findMentionedContainers(array $hits): array
    {
        $guids = ['u' => [], 's' => []];
        foreach ($hits[1] as $i => $type) {
            if (UUID::validate($hits[2][$i]) !== null) {
                $guids[$type][] = strtolower($hits[2][$i]);
            }
        }

        $containers = ['u' => [], 's' => []];
        if ($guids['u'] !== []) {
            foreach (User::find()->andWhere(['user.guid' => array_unique($guids['u'])])->all() as $user) {
                $containers['u'][strtolower((string) $user->guid)] = $user;
            }
        }
        if ($guids['s'] !== []) {
            $containers['s'] = MentioningExtension::findVisibleSpaces(array_values(array_unique($guids['s'])));
        }

        return $containers;
    }

    /**
     * Checks if the compatibility mode is enabled.
     * The compatibility mode is only required, if old content is present and won't be activated for new installations.
     *
     * @return bool
     */
    private function isCompatibilityMode()
    {
        /** @var $module Module */
        $module = Yii::$app->getModule('content');
        return $module->richtextCompatMode && $module->settings->get(static::DB_SETTING_KEY, 1);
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
        return $text;
    }

    /**
     * @inheritdoc
     */
    public function onBeforeConvert(string $text, string $format, array $options = []): string
    {
        return $text;
    }

    /**
     * @inheritdoc
     */
    public function onAfterConvert(string $text, string $format, array $options = []): string
    {
        return $text;
    }
}
