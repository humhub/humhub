<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\widgets;

use humhub\components\Widget;

/**
 * The detail of a data table record, shown in its expanded row (`docs/ui/data-table.md`, "A
 * record's detail"): its facts as label / value pairs flowing in as many columns as fit, then
 * short lists (e.g. the groups of a user, five at most, "Show all" opening a dialog). Below the
 * small width, only the facts and a link to the record.
 *
 * A subclass fills `$facts` and `$lists` for its record in `init()` before calling
 * `parent::init()`, which triggers `EVENT_INIT`; both are keyed by name (e.g. `'username'`,
 * `'groups'`). Modules change them on `EVENT_INIT`: append with `[]`,
 * insert after a key with {@see insertAfter()}, replace or remove by key (e.g. "2FA: On" after
 * `'username'` on {@see \humhub\modules\admin\widgets\UserDetail}). The keys are not rendered.
 *
 * The widget cuts each list to {@see LIST_LIMIT} items itself: a subclass passes all items, or
 * only the first ones and their `total` when it limits a query.
 *
 * @since 1.20
 */
class DataTableRecordDetail extends Widget
{
    /**
     * The most items a list shows; "Show all" opens the rest in a dialog.
     */
    public const LIST_LIMIT = 5;

    /**
     * The most lists that stand beside the facts (the facts in two columns, when the detail is
     * wide enough); with more, facts and lists share one grid.
     */
    public const MAX_LISTS_BESIDE = 2;

    /**
     * @var array[] the facts, in order, keyed by name: `label`, and `value` (plain text) or `html`
     * (encoded HTML, not cut off: keep it short, a badge, a link); `url` makes the value a link
     * — a route or a URL you built, never user input; `wide` gives it the whole width (a
     * message, a description). A fact without a value is left out.
     */
    public array $facts = [];

    /**
     * @var array[] the lists, in order, keyed by name: `title`, `help` (plain text explaining the
     * list, in the tooltip of an info icon after the title), `items` (each `label`, `url`, `image`
     * as HTML, `badge`: a chip after the label, e.g. "Manager", `value`: plain text at the end of
     * the line, e.g. "2 × 19.00 €", never wrapped, the name is cut first; `meta` and `icon`, used
     * by the dialog, are ignored: the item shape of {@see \humhub\widgets\modal\ListModal::$entries}),
     * `total` (all items, by default the count of `items`), `showAllUrl` (the "Show all" dialog, a {@see \humhub\widgets\modal\ListModal};
     * without it, "and N more" below the items), `button` (a small light button below the list opening
     * `url` in a dialog: `label`, `url`, `icon`, e.g. "Manage transactions"), `empty` (the text of an empty list), `wide` (a
     * wider column, for names followed by a chip or a value).
     */
    public array $lists = [];

    /**
     * @var string|array|null the record's page, linked below the facts at the small width
     */
    public string|array|null $recordUrl = null;

    /**
     * @var string the link's text, e.g. "Open profile"
     */
    public string $recordLabel = '';

    /**
     * Inserts entries after a key of facts or lists, e.g. on `EVENT_INIT`:
     * `$detail->facts = DataTableRecordDetail::insertAfter($detail->facts, 'username', ['twofa' => [...]])`
     *
     * @param array $entries the facts or lists
     * @param string $after the key to insert after
     * @param array $insert the entries to insert, key => entry
     * @return array the entries with `$insert` right after `$after`, or at the end when there is
     * no such key; a key of `$insert` that already exists keeps its entry and its place
     * @since 1.20
     */
    public static function insertAfter(array $entries, string $after, array $insert): array
    {
        $at = array_search($after, array_keys($entries), true);
        if ($at === false) {
            return $entries + $insert;
        }

        return array_slice($entries, 0, $at + 1, true) + $insert + array_slice($entries, $at + 1, null, true);
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        $limit = static::LIST_LIMIT;

        return $this->render('@humhub/widgets/views/dataTableRecordDetail', [
            'facts' => array_values(array_filter(
                $this->facts,
                static fn(array $fact): bool => trim((string)($fact['html'] ?? $fact['value'] ?? '')) !== '',
            )),
            'lists' => array_map(static function (array $list) use ($limit): array {
                $items = $list['items'] ?? [];
                $list['total'] ??= count($items);
                $list['items'] = array_slice($items, 0, $limit);
                $hidden = max(0, $list['total'] - count($list['items']));
                $list['showAll'] = $hidden > 0 && !empty($list['showAllUrl']);
                $list['moreCount'] = $list['showAll'] ? 0 : $hidden;

                return $list;
            }, array_values($this->lists)),
            'manyLists' => count($this->lists) > static::MAX_LISTS_BESIDE,
            'recordUrl' => $this->recordUrl,
            'recordLabel' => $this->recordLabel,
            'id' => $this->getId(),
        ]);
    }
}
