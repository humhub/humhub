<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\components\table;

use humhub\components\listing\FilterableList;
use humhub\components\listing\ListContext;
use yii\base\Component;
use yii\helpers\Url;

/**
 * The server side of a table of records shown by the `DataTable` Vue component
 * (docs/ui/data-table.md): its list ({@see self::getList()}, the filters and sorts of a
 * {@see FilterableList}), its columns ({@see ColumnDefinition}) and row actions ({@see RowAction}),
 * and the row of a record ({@see self::row()}).
 *
 * The page hands the definitions to the component ({@see self::definitions()}); the API endpoint
 * the component loads builds the list from the request and answers the rows:
 *
 * ```php
 * $table = new UserTable();
 * $query = $table->getList()->build($this->listParams(), ListContext::forCurrentUser())->query();
 * $pagination = $this->handlePagination($query);
 * return $this->returnPagination($pagination, array_map($table->row(...), $query->all()));
 * ```
 *
 * Modules add, replace or remove columns and actions on {@see self::EVENT_INIT}, and narrow the
 * rows on the list's own events (`FilterableList::EVENT_BUILD`):
 *
 * ```php
 * ['class' => UserTable::class, 'event' => UserTable::EVENT_INIT, 'callback' => [Events::class, 'onUserTableInit']],
 *
 * public static function onUserTableInit(Event $event)
 * {
 *     $event->sender->addAction(new RowAction('reset-twofa', Yii::t(…, 'Reset two-factor authentication'),
 *         RowAction::KIND_POST, fn(User $user) => ['/twofa/admin/reset-user', 'id' => $user->id], …));
 * }
 * ```
 *
 * @since 1.20
 */
abstract class DataTable extends Component
{
    public const EVENT_INIT = 'init';

    /**
     * @var ColumnDefinition[] by key
     */
    private array $columns = [];

    /**
     * @var RowAction[] by id
     */
    private array $actions = [];

    private ?FilterableList $list = null;

    /**
     * Whether the rows have a detail ({@see self::hasRowDetail()}), asked once per table
     */
    private ?bool $rowDetail = null;

    /**
     * @inheritdoc
     */
    public function init()
    {
        parent::init();

        foreach ($this->columns() as $column) {
            $this->addColumn($column);
        }
        foreach ($this->actions() as $action) {
            $this->addAction($action);
        }

        $this->trigger(self::EVENT_INIT);
    }

    /**
     * @return ColumnDefinition[] the table's own columns
     */
    abstract protected function columns(): array;

    /**
     * @return RowAction[] the table's own row actions
     */
    protected function actions(): array
    {
        return [];
    }

    /**
     * The list whose records are the rows.
     */
    abstract protected function createList(): FilterableList;

    /**
     * The cells of a record by column key (see {@see ColumnDefinition} for their shape); a cell
     * of a column the table does not have is dropped.
     */
    abstract protected function cells($model): array;

    /**
     * Whether the viewer may see the table, its page and its endpoint. A table restricted to some
     * viewers overrides it (the endpoint has no access rules of its own to extend).
     */
    public function canAccess(): bool
    {
        return true;
    }

    /**
     * The key of a record's row.
     */
    protected function rowId($model): int|string
    {
        return $model->id;
    }

    /**
     * A route or a local URL of a record's row detail: what the table does not show in columns
     * (e.g. an order's items, totals and notes), as an HTML fragment the row loads when it is
     * expanded with its chevron. `null` (the default) for a row without one.
     *
     * The route answers a view fragment without layout (`renderPartial()` or
     * `renderAjaxContent()`) and checks the viewer's permission on the record itself; see
     * docs/ui/data-table.md, "Row detail".
     *
     * @since 1.20
     */
    protected function rowDetailUrl($model): array|string|null
    {
        return null;
    }

    /**
     * Whether the table's rows have a detail ({@see self::rowDetailUrl()}), so that the table has
     * the chevron column at every width. By default, whether the table's class overrides
     * `rowDetailUrl()`; a base table overriding it for some of its subclasses only overrides this
     * too. When it is `false`, {@see row()} does not ask `rowDetailUrl()`: the rows have no
     * `detailUrl` (it is asked once per table).
     *
     * @since 1.20
     */
    protected function hasRowDetail(): bool
    {
        return (new \ReflectionMethod($this, 'rowDetailUrl'))->getDeclaringClass()->getName() !== self::class;
    }

    public function getList(): FilterableList
    {
        return $this->list ??= $this->createList();
    }

    /**
     * Adds a column, or replaces the one with the same key.
     */
    public function addColumn(ColumnDefinition $column): void
    {
        $this->columns[$column->key] = $column;
    }

    public function removeColumn(string $key): void
    {
        unset($this->columns[$key]);
    }

    public function getColumn(string $key): ?ColumnDefinition
    {
        return $this->columns[$key] ?? null;
    }

    /**
     * @return ColumnDefinition[] in their `sortOrder` (equal ones in the order they were added)
     */
    public function getColumns(): array
    {
        $columns = array_values($this->columns);
        usort($columns, static fn(ColumnDefinition $a, ColumnDefinition $b): int => $a->sortOrder <=> $b->sortOrder);

        return $columns;
    }

    /**
     * Adds a row action, or replaces the one with the same id.
     */
    public function addAction(RowAction $action): void
    {
        $this->actions[$action->id] = $action;
    }

    public function removeAction(string $id): void
    {
        unset($this->actions[$id]);
    }

    public function getAction(string $id): ?RowAction
    {
        return $this->actions[$id] ?? null;
    }

    /**
     * @return RowAction[] in their `sortOrder`, the destructive ones last
     */
    public function getActions(): array
    {
        $actions = array_values($this->actions);
        usort($actions, static fn(RowAction $a, RowAction $b): int => [$a->destructive, $a->sortOrder] <=> [$b->destructive, $b->sortOrder]);

        return $actions;
    }

    /**
     * The row of a record: `{id, cells: {<column>: cell}, actions: [{id, url}]}` — the actions
     * this record offers, in their order — and, for a record with a row detail
     * ({@see self::rowDetailUrl()}), its `detailUrl`.
     */
    public function row($model): array
    {
        $cells = $this->cells($model);
        $row = [];
        foreach ($this->columns as $key => $column) {
            $cell = $column->value !== null ? ($column->value)($model) : ($cells[$key] ?? null);
            if ($cell !== null) {
                $row[$key] = $cell;
            }
        }

        $actions = [];
        foreach ($this->getActions() as $action) {
            if ($action->isVisibleFor($model)) {
                $actions[] = ['id' => $action->id, 'url' => $action->urlFor($model)];
            }
        }

        $result = [
            'id' => $this->rowId($model),
            'cells' => (object)$row,
            'actions' => $actions,
        ];

        // A table without row details is not asked for one per row
        if ($this->rowDetail ??= $this->hasRowDetail()) {
            $detailUrl = $this->rowDetailUrl($model);
            if ($detailUrl !== null && $detailUrl !== '' && $detailUrl !== []) {
                $result['detailUrl'] = Url::to($detailUrl);
            }
        }

        return $result;
    }

    /**
     * The text shown when the table has no rows and no filter is set, instead of the default
     * "No results found!" (e.g. "So far, no one has answered"); `null` for the default. While
     * filters are set, an empty table says "No results found!" with "Clear filters".
     *
     * @since 1.20
     */
    public function emptyText(): ?string
    {
        return null;
    }

    /**
     * The definitions the `DataTable` component takes: `columns`, `actions` and the list's
     * `filters` (see {@see FilterableList::definitions()}) — `rowDetail` for a table with
     * row details ({@see self::hasRowDetail()}): the chevron column is then part of the table,
     * whatever the rows of a page — and `emptyText` for a table with its own ({@see self::emptyText()}).
     */
    public function definitions(ListContext $context): array
    {
        $definitions = [
            'columns' => array_map(static fn(ColumnDefinition $column): array => $column->toArray(), $this->getColumns()),
            'actions' => array_map(static fn(RowAction $action): array => $action->toArray(), $this->getActions()),
            'filters' => $this->getList()->definitions($context),
        ];

        if ($this->rowDetail ??= $this->hasRowDetail()) {
            $definitions['rowDetail'] = true;
        }

        $emptyText = $this->emptyText();
        if ($emptyText !== null && $emptyText !== '') {
            $definitions['emptyText'] = $emptyText;
        }

        return $definitions;
    }
}
