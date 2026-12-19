<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components\listing\filters;

use DateTimeImmutable;
use DateTimeZone;
use humhub\components\listing\FilterValue;
use humhub\components\listing\ListBuilder;
use humhub\components\listing\ListContext;
use humhub\components\listing\QueryListBuilder;
use humhub\libs\DateHelper;
use Yii;

/**
 * A period of days: `from..to`, two ISO dates (`2026-01-01..2026-01-31`), either of them left
 * out for an open end (`2026-01-01..`, `..2026-01-31`); the days are those of the context's
 * user. Both ends empty is absent, a malformed date or a `from` after `to` is refused. From PHP
 * the value may also be an array `['from' => …, 'to' => …]`. The value is
 * `['from' => ?string, 'to' => ?string]`.
 *
 * Applied by the `apply` callback (`fn(ListBuilder $list, array $range, ListContext $context)`),
 * or, on a {@see QueryListBuilder}, on `column` — a datetime column in the system time zone, as
 * HumHub stores them: from the start of `from` up to the end of `to`, both days in the time zone
 * of the context's user ({@see self::bounds()}).
 *
 * ```php
 * new DateRangeFilter('period', column: 'email_log.created_at', definition: ['label' => Yii::t('EmailLogModule.base', 'Period'), 'sortOrder' => 300]);
 * ```
 *
 * The definition defaults to a `daterange` (two date fields, From and To).
 *
 * @since 1.20
 */
class DateRangeFilter extends ConfigurableFilter
{
    /**
     * The separator of the two dates.
     */
    public const SEPARATOR = '..';

    /**
     * @param string|null $column the datetime column the range applies to when there is no
     *        `apply` callback
     */
    public function __construct(
        string $key,
        protected readonly ?string $column = null,
        ?callable $apply = null,
        ?array $definition = null,
    ) {
        parent::__construct($key, $apply, $definition);
    }

    /**
     * @inheritdoc
     */
    public function parse(array $raw, ListContext $context): FilterValue
    {
        $value = $raw[$this->key] ?? null;
        if ($value === null || $value === '' || $value === []) {
            return FilterValue::absent();
        }

        if (is_array($value) && array_diff(array_keys($value), ['from', 'to']) === []) {
            $from = $value['from'] ?? null;
            $to = $value['to'] ?? null;
        } elseif (is_string($value) && substr_count($value, self::SEPARATOR) === 1) {
            [$from, $to] = explode(self::SEPARATOR, $value);
        } else {
            return $this->invalid($this->malformed());
        }

        $from = $from === null || $from === '' ? null : $from;
        $to = $to === null || $to === '' ? null : $to;
        if (($from !== null && !self::isDate($from)) || ($to !== null && !self::isDate($to))) {
            return $this->invalid($this->malformed());
        }
        if ($from === null && $to === null) {
            return FilterValue::absent();
        }
        if ($from !== null && $to !== null && $from > $to) {
            return $this->invalid(Yii::t('base', 'The start date must not be after the end date.'));
        }

        return FilterValue::of(['from' => $from, 'to' => $to]);
    }

    /**
     * @inheritdoc
     */
    public function apply(ListBuilder $list, FilterValue $value, ListContext $context): void
    {
        if ($this->applyCallback($list, $value->value, $context) || $this->column === null || !$list instanceof QueryListBuilder) {
            return;
        }

        [$start, $end] = self::bounds($value->value, $context);
        if ($start !== null) {
            $list->query()->andWhere(['>=', $this->column, $start]);
        }
        if ($end !== null) {
            $list->query()->andWhere(['<', $this->column, $end]);
        }
    }

    /**
     * The range as datetimes of the system time zone (`Y-m-d H:i:s`, how HumHub stores them):
     * the start of `from` and the start of the day after `to`, the days taken in the time zone
     * of the context's user (`User::$time_zone`, the network's default for a user without one of
     * their own; the system's for a guest) — `[start, end)`, either `null` for an open end. For a
     * list that applies the range itself (an `apply` callback, an array list).
     *
     * @param array{from: ?string, to: ?string} $range the parsed value
     * @param ListContext $context the context the list is built for
     * @return array{0: ?string, 1: ?string}
     */
    public static function bounds(array $range, ListContext $context): array
    {
        $userTimeZone = new DateTimeZone($context->user?->time_zone ?: Yii::$app->timeZone);
        $systemTimeZone = DateHelper::getSystemTimeZone();
        $toSystem = static fn(DateTimeImmutable $midnight): string => $midnight->setTimezone($systemTimeZone)->format('Y-m-d H:i:s');
        $from = $range['from'] ?? null;
        $to = $range['to'] ?? null;

        return [
            $from !== null ? $toSystem(new DateTimeImmutable($from, $userTimeZone)) : null,
            $to !== null ? $toSystem((new DateTimeImmutable($to, $userTimeZone))->modify('+1 day')) : null,
        ];
    }

    /**
     * @inheritdoc
     */
    protected function defaultDefinition(ListContext $context): array
    {
        return ['type' => 'daterange'];
    }

    private static function isDate(mixed $value): bool
    {
        if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }
        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year);
    }

    private function malformed(): string
    {
        return Yii::t('base', '{attribute} must be a period of two dates, "YYYY-MM-DD..YYYY-MM-DD".', ['attribute' => $this->key]);
    }
}
