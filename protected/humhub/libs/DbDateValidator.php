<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2017 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\libs;

use Yii;
use yii\validators\DateValidator;

/**
 * Validates (user date format or database format) and converts it to an database date(-time) field
 *
 * @see \yii\validators\DateValidator
 * @author luke
 */
class DbDateValidator extends DateValidator
{
    /**
     * Database Field - Validators
     */
    public const REGEX_DBFORMAT_DATE = '/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/';
    public const REGEX_DBFORMAT_DATETIME = '/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2}):(\d{2})$/';

    /**
     * @var string the format the value should converted to (database datetime or date format)
     */
    public $convertToFormat = 'Y-m-d H:i:s';

    /**
     * @var string attribute which holds the time in format hh::mm
     */
    public $timeAttribute = '';

    /**
     * @var string attribute name to save converted value to
     */
    public $targetAttribute;

    /**
     * @inheritdoc
     */
    public function init(): void
    {
        if (!$this->format) {
            $this->format = Yii::$app->formatter->dateInputFormat;
        }

        if (!$this->timeZone) {
            $this->timeZone = DateHelper::getUserTimeZone(true);
        }

        parent::init();
    }

    /**
     * @inheritdoc
     *
     * HUMHUB PATCH: On some ICU builds, IntlDateFormatter::parse() (used here in strict/non-lenient
     * mode, see yii\validators\DateValidator::parseDateValueIntl()) requires an exact character match
     * for a locale's literal separators - including a "special" space character such as U+202F NARROW
     * NO-BREAK SPACE that CLDR embeds before a trailing quoted literal, e.g. the "г." year-suffix in
     * `ru` or "р." in `uk` - while the very same ICU library's own format() output (used by
     * Yii::$app->formatter->asDate() to render the value the user sees and re-submits, and by the
     * DatePicker widget when a date is picked) can use a plain space there instead. A value that the
     * app itself just displayed can therefore fail to parse back. If the raw value fails to parse,
     * retry after normalizing space variants, so genuinely invalid input is still rejected but this
     * whitespace mismatch alone no longer blocks a save.
     *
     * Since PHP 8.4, IntlDateFormatter::parse() returns the end position of the parsed text in bytes instead
     * of characters, while yii\validators\DateValidator compares it with mb_strlen(). A value containing
     * non-ASCII characters (e.g. digits in `fa-IR` or direction marks in `ar`) is therefore rejected although
     * it was parsed completely. If the raw value fails to parse, retry with the length counted in bytes.
     *
     * @param mixed $value
     * @return int|false
     */
    protected function parseDateValue($value)
    {
        $result = parent::parseDateValue($value);
        if ($result !== false || !is_string($value)) {
            return $result;
        }

        // (0) PHP 8.4+: the parse position is returned in bytes, so compare it with the byte length of the value.
        if (Yii::$app !== null && preg_match('/[^\x00-\x7F]/', $value)) {
            $charset = Yii::$app->charset;
            Yii::$app->charset = '8bit';
            try {
                $result = parent::parseDateValue($value);
            } finally {
                Yii::$app->charset = $charset;
            }

            if ($result !== false) {
                return $result;
            }
        }

        // (a) collapse every "special" space-like character to a plain space - covers the case where
        // ICU wrote/parse wants a plain space but the value has some other Unicode space variant.
        $collapsed = preg_replace('/[\x{00A0}\x{2000}-\x{200A}\x{202F}\x{205F}\x{FEFF}]/u', ' ', $value);
        if ($collapsed !== $value) {
            $result = parent::parseDateValue($collapsed);
            if ($result !== false) {
                return $result;
            }
        }

        // (b) promote only the LAST run of plain spaces (closest to a trailing quoted literal, e.g.
        // the "<year> г." year-suffix in `ru`) to a narrow no-break space and retry - covers the
        // opposite case, observed on some servers, where parse() specifically requires it there.
        if (preg_match('/^(.*) ([^ ]*)$/us', $value, $matches)) {
            $promoted = $matches[1] . "\u{202F}" . $matches[2];
            if ($promoted !== $value) {
                $result = parent::parseDateValue($promoted);
                if ($result !== false) {
                    return $result;
                }
            }
        }

        return false;
    }

    /**
     * @inheritdoc
     */
    public function validateAttribute($model, $attribute): void
    {
        // If the date is already in system format, we do not need any further translation or parsing
        if (DateHelper::isInDbFormat($model->{$attribute}, $this->isDateOnly())) {
            return;
        }

        $timeValue = $this->getTimeValue($model);
        $timestamp = $this->parseDateTimeValue($model->{$attribute}, $timeValue);

        if ($timestamp === false) {
            $this->addError($model, $attribute, $this->message, []);
        } elseif ($this->min !== null && $timestamp < $this->min) {
            $this->addError($model, $attribute, $this->tooSmall, ['min' => $this->minString]);
        } elseif ($this->max !== null && $timestamp > $this->max) {
            $this->addError($model, $attribute, $this->tooBig, ['max' => $this->maxString]);
        } else {
            // If there is no error, and attribute is not yet in DB Format - convert to DB
            $date = new \DateTime('now', new \DateTimeZone('UTC'));
            $date->setTimestamp($timestamp);

            if ($timeValue) {
                // Convert timestamp to apps timezone
                $date->setTimezone(DateHelper::getSystemTimeZone());
            }

            $targetAttribute = $this->targetAttribute ?? $attribute;

            if ($this->convertToFormat !== null) {
                $model->{$targetAttribute} = $date->format($this->convertToFormat);
            }
        }
    }

    /**
     * Parses a date and a time value if timeAttribute is specified.
     *
     * @param string $value
     * @return int|false timestamp in system timezone
     * @throws \Exception
     */
    protected function parseDateTimeValue($value, $timeValue = null)
    {
        // It's already a database datetime / no conversion needed.
        if (DateHelper::isInDbFormat($value)) {
            return strtotime($value);
        }

        if ($this->hasTime() && !empty($timeValue)) {
            if (!DateHelper::isInDbFormat($value, true)) {
                $timestamp = $this->parseDateValue($value);

                if ($timestamp === false) {
                    return false;
                }

                $value = (new \DateTimeImmutable('@' . $timestamp))
                    ->setTimezone(new \DateTimeZone('UTC'))
                    ->format('Y-m-d');
            }

            try {
                $timeValue = (new \DateTimeImmutable($timeValue, new \DateTimeZone('UTC')))->format('H:i:s');
            } catch (\Exception) {
                return false;
            }

            $dateTime = \DateTimeImmutable::createFromFormat(
                '!Y-m-d H:i:s',
                $value . ' ' . $timeValue,
                new \DateTimeZone($this->timeZone),
            );

            return $dateTime === false
                ? false
                : $dateTime->setTimezone(new \DateTimeZone('UTC'))->getTimestamp();
        }

        return $this->parseDateValue($value);
    }

    /**
     * Checks a time attribute name is given, if empty don't handle time
     *
     * @return bool
     */
    protected function hasTime()
    {
        return !empty($this->timeAttribute);
    }

    /**
     * @return bool checks if the validator should validate date only fields
     */
    protected function isDateOnly()
    {
        return !$this->hasTime();
    }

    /**
     * Returns time value if provided by the model
     *
     * @return string|null time value (e.g. 12:00)
     */
    protected function getTimeValue($model)
    {
        if ($this->hasTime()) {
            $attributeName = $this->timeAttribute;
            return $model->{$attributeName} ?: null;
        }

        return null;
    }

    /**
     * Parses a date and optionally a time if timeAttribute is specified.
     *
     * Returns false in case the value could not be parsed.
     *
     * @param string $value
     * @return int|false
     * @throws \Exception
     */
    public static function parseDateTime($value, $timeValue = null)
    {
        return (new self())->parseDateTimeValue($value, $timeValue);
    }

}
