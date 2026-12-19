<?php

declare(strict_types=1);

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\components\listing;

use humhub\components\listing\ArrayListBuilder;
use humhub\components\listing\filters\BoolFilter;
use humhub\components\listing\filters\DateRangeFilter;
use humhub\components\listing\filters\EnumFilter;
use humhub\components\listing\filters\IdsFilter;
use humhub\components\listing\filters\SearchFilter;
use humhub\components\listing\FilterValue;
use humhub\components\listing\ListContext;
use humhub\components\listing\ListFilter;
use humhub\components\listing\QueryListBuilder;
use humhub\modules\space\models\Space;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\base\InvalidConfigException;

/**
 * The ready filters: parsing (values, absence, errors), applying, definitions.
 *
 * @since 1.20
 */
class ListFiltersTest extends HumHubDbTestCase
{
    private function parse(ListFilter $filter, mixed $raw): FilterValue
    {
        return $filter->parse($raw === null ? [] : [$filter->key() => $raw], new ListContext());
    }

    private function assertValue(mixed $expected, FilterValue $value): void
    {
        $this->assertTrue($value->present, 'present');
        $this->assertSame([], $value->errors);
        $this->assertSame($expected, $value->value);
    }

    private function assertAbsent(FilterValue $value): void
    {
        $this->assertFalse($value->present);
        $this->assertTrue($value->isValid());
    }

    public function testSearchFilter(): void
    {
        $filter = new SearchFilter();

        $this->assertSame('q', $filter->key());
        $this->assertValue('marketing', $this->parse($filter, '  marketing '));
        $this->assertAbsent($this->parse($filter, null));
        $this->assertAbsent($this->parse($filter, '   '));
        $this->assertSame(['q'], array_keys($this->parse($filter, ['x'])->errors));
        $this->assertNull($filter->definition(new ListContext()), 'no definition without one');
    }

    public function testSearchFilterMaxLength(): void
    {
        $filter = new SearchFilter(maxLength: 5);

        $this->assertValue('abcde', $this->parse($filter, ' abcde  '), 'measured after trimming');
        $this->assertValue('äöüßé', $this->parse($filter, 'äöüßé'), 'in characters, not bytes');
        $this->assertSame(['q' => ['q should contain at most 5 characters.']], $this->parse($filter, 'abcdef')->errors);
        $this->assertValue(str_repeat('x', 1000), $this->parse(new SearchFilter(), str_repeat('x', 1000)), 'no limit without one');
    }

    public function testSearchFilterOverColumns(): void
    {
        $filter = new SearchFilter('name', columns: ['space.name', 'space.description']);
        $list = new QueryListBuilder(Space::find());

        $filter->apply($list, FilterValue::of('Space 2'), new ListContext());

        $this->assertSame(
            ['or', ['like', 'space.name', 'Space 2'], ['like', 'space.description', 'Space 2']],
            $list->query()->where,
        );
    }

    public function testSearchFilterDefinition(): void
    {
        $filter = new SearchFilter(definition: ['label' => 'Search', 'placeholder' => 'Search…', 'sortOrder' => 100]);

        $definition = $filter->definition(new ListContext());
        $this->assertSame('text', $definition->type);
        $this->assertSame(100, $definition->sortOrder);
        $this->assertSame(
            ['key' => 'q', 'type' => 'text', 'label' => 'Search', 'placeholder' => 'Search…', 'placement' => 'primary'],
            $definition->withKey('q')->toArray(),
        );
    }

    public function testEnumFilterSingle(): void
    {
        $filter = new EnumFilter('scope', values: ['all' => null, 'member' => 'Member', '1' => 'One']);

        $this->assertValue('member', $this->parse($filter, 'member'));
        $this->assertValue('all', $this->parse($filter, 'all'), 'a value without a label is accepted');
        $this->assertValue('1', $this->parse($filter, 1), 'numeric values are strings');
        $this->assertAbsent($this->parse($filter, ''));
        $this->assertSame(['scope' => ['Unknown value "friends".']], $this->parse($filter, 'friends')->errors);
        $this->assertSame(['scope' => ['Unknown value "".']], $this->parse($filter, ['member'])->errors);

        $this->assertSame(
            ['type' => 'select', 'options' => [['value' => 'member', 'label' => 'Member'], ['value' => '1', 'label' => 'One']]],
            array_intersect_key((new EnumFilter('scope', values: ['all' => null, 'member' => 'Member', '1' => 'One'], definition: []))
                ->definition(new ListContext())->withKey('scope')->toArray(), ['type' => 1, 'options' => 1]),
        );
    }

    public function testEnumFilterMultiple(): void
    {
        $filter = new EnumFilter('status', values: ['a' => 'A', 'b' => 'B', 'c' => 'C'], multiple: true);

        $this->assertValue(['a', 'b'], $this->parse($filter, 'a, b,,a'));
        $this->assertValue(['c', 'a'], $this->parse($filter, ['c', 'a']));
        $this->assertAbsent($this->parse($filter, ','));
        $this->assertSame(['status' => ['Unknown value "x".', 'Unknown value "y".']], $this->parse($filter, 'a,x,y')->errors);
    }

    public function testEnumFilterMultipleMax(): void
    {
        $filter = new EnumFilter('status', values: ['a' => 'A', 'b' => 'B', 'c' => 'C'], multiple: true, max: 2);

        $this->assertValue(['a', 'b'], $this->parse($filter, 'a,b,a'), 'counted once each');
        $this->assertSame(['status' => ['At most 2 values can be named.']], $this->parse($filter, ['a', 'b', 'c'])->errors);
    }

    public function testEnumFilterPattern(): void
    {
        $filter = new EnumFilter('useCase', multiple: true, pattern: '/^[a-z0-9_-]+$/');

        $this->assertValue(['intranet', 'higher-education'], $this->parse($filter, 'intranet,higher-education'));
        $this->assertFalse($this->parse($filter, 'Bad Value!')->isValid());
    }

    public function testEnumFilterNeedsValuesOrAPattern(): void
    {
        $this->expectException(InvalidConfigException::class);
        new EnumFilter('x');
    }

    public function testEnumFilterApplyMap(): void
    {
        $applied = [];
        $filter = new EnumFilter(
            'scope',
            values: ['member' => 'Member', 'archived' => 'Archived'],
            apply: static function (ArrayListBuilder $list, string $scope) use (&$applied): void {
                $applied[] = 'apply:' . $scope;
            },
            applyMap: ['archived' => static function (ArrayListBuilder $list) use (&$applied): void {
                $applied[] = 'archived';
            }],
        );

        $filter->apply(new ArrayListBuilder(), FilterValue::of('member'), new ListContext());
        $filter->apply(new ArrayListBuilder(), FilterValue::of('archived'), new ListContext());

        $this->assertSame(['apply:member', 'archived'], $applied);
    }

    public function testBoolFilter(): void
    {
        $filter = new BoolFilter('archived', definition: ['label' => 'Archived']);

        $this->assertValue(true, $this->parse($filter, '1'));
        $this->assertValue(false, $this->parse($filter, '0'));
        $this->assertValue(true, $this->parse($filter, true));
        $this->assertValue(false, $this->parse($filter, 0));
        $this->assertAbsent($this->parse($filter, ''));
        $this->assertSame(['archived'], array_keys($this->parse($filter, 'yes')->errors));
        $this->assertSame('checkbox', $filter->definition(new ListContext())->type);
    }

    public function testIdsFilter(): void
    {
        $filter = new IdsFilter('ids');

        $this->assertValue([1, 2], $this->parse($filter, '1,2,1'));
        $this->assertValue([3, 4], $this->parse($filter, ['3', 4]));
        $this->assertAbsent($this->parse($filter, ''));
        $this->assertSame(['ids'], array_keys($this->parse($filter, '1,x')->errors));
        $this->assertSame(['ids'], array_keys($this->parse($filter, '0')->errors), 'ids are positive');
        $this->assertSame(['ids'], array_keys($this->parse($filter, implode(',', range(1, 101)))->errors), 'at most 100');
        $this->assertTrue($this->parse($filter, implode(',', range(1, 100)))->present);
        $this->assertNull($filter->definition(new ListContext()));
    }

    public function testIdsFilterOnAColumn(): void
    {
        $only = new QueryListBuilder(Space::find());
        (new IdsFilter('ids', column: 'space.id'))->apply($only, FilterValue::of([2, 3]), new ListContext());
        $this->assertSame(['space.id' => [2, 3]], $only->query()->where);

        $without = new QueryListBuilder(Space::find());
        (new IdsFilter('exclude', column: 'space.id', exclude: true))->apply($without, FilterValue::of([2, 3]), new ListContext());
        $this->assertSame(['not in', 'space.id', [2, 3]], $without->query()->where);
    }

    public function testDateRangeFilter(): void
    {
        $filter = new DateRangeFilter('period');

        $this->assertValue(['from' => '2026-01-01', 'to' => '2026-01-31'], $this->parse($filter, '2026-01-01..2026-01-31'));
        $this->assertValue(['from' => '2026-01-01', 'to' => null], $this->parse($filter, '2026-01-01..'), 'an open end');
        $this->assertValue(['from' => null, 'to' => '2026-01-31'], $this->parse($filter, '..2026-01-31'), 'an open start');
        $this->assertValue(['from' => '2026-01-05', 'to' => '2026-01-05'], $this->parse($filter, '2026-01-05..2026-01-05'), 'one day');
        $this->assertValue(['from' => '2026-01-01', 'to' => null], $this->parse($filter, ['from' => '2026-01-01']), 'an array from PHP');
        $this->assertAbsent($this->parse($filter, null));
        $this->assertAbsent($this->parse($filter, ''));
        $this->assertAbsent($this->parse($filter, '..'));

        foreach (['2026-01-01', '2026-02-30..', '01/02/2026..', '2026-01-01..2026-01-31..', 'x', ['2026-01-01']] as $malformed) {
            $this->assertSame(['period'], array_keys($this->parse($filter, $malformed)->errors), json_encode($malformed));
        }
        $this->assertSame(
            ['period' => ['The start date must not be after the end date.']],
            $this->parse($filter, '2026-02-01..2026-01-31')->errors,
        );
        $this->assertSame(['type' => 'daterange', 'label' => 'Period', 'placement' => 'primary'], (new DateRangeFilter('period', definition: ['label' => 'Period']))->definition(new ListContext())->toArray());
        $this->assertNull($filter->definition(new ListContext()), 'no definition without one');
    }

    public function testDateRangeFilterOnAColumnInTheViewersDays(): void
    {
        $timeZone = Yii::$app->timeZone;
        Yii::$app->timeZone = 'UTC';
        $context = new ListContext(new User(['time_zone' => 'Europe/Berlin']));

        try {
            $this->assertSame(['2025-12-31 23:00:00', '2026-01-31 23:00:00'], DateRangeFilter::bounds(['from' => '2026-01-01', 'to' => '2026-01-31'], $context));
            $this->assertSame([null, '2026-07-31 22:00:00'], DateRangeFilter::bounds(['from' => null, 'to' => '2026-07-31'], $context), 'summer time');
            $this->assertSame(['2026-01-01 00:00:00', null], DateRangeFilter::bounds(['from' => '2026-01-01', 'to' => null], new ListContext()), 'a guest: the system time zone');

            $list = new QueryListBuilder(Space::find());
            (new DateRangeFilter('period', column: 'space.created_at'))->apply($list, FilterValue::of(['from' => '2026-01-01', 'to' => '2026-01-31']), $context);
            $this->assertSame(
                ['and', ['>=', 'space.created_at', '2025-12-31 23:00:00'], ['<', 'space.created_at', '2026-01-31 23:00:00']],
                $list->query()->where,
            );

            $open = new QueryListBuilder(Space::find());
            (new DateRangeFilter('period', column: 'space.created_at'))->apply($open, FilterValue::of(['from' => '2026-01-01', 'to' => null]), $context);
            $this->assertSame(['>=', 'space.created_at', '2025-12-31 23:00:00'], $open->query()->where);

            $applied = null;
            $callback = new QueryListBuilder(Space::find());
            (new DateRangeFilter('period', column: 'space.created_at', apply: static function ($list, array $range) use (&$applied): void {
                $applied = $range;
            }))->apply($callback, FilterValue::of(['from' => '2026-01-01', 'to' => null]), new ListContext());
            $this->assertSame(['from' => '2026-01-01', 'to' => null], $applied, 'the callback wins over the column');
            $this->assertNull($callback->query()->where);
        } finally {
            Yii::$app->timeZone = $timeZone;
        }
    }
}
