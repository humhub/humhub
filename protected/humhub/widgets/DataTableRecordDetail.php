<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\widgets;

use humhub\components\Widget;
use Yii;
use yii\web\Request;

/**
 * The detail of a data table record, shown in its expanded row (`docs/ui/data-table.md`, "A
 * record's detail"): sections side by side, at most three per line — the facts as label / value
 * pairs in titled sections (e.g. "Profile", "Account"), then short lists, each a section of its
 * own (e.g. the groups of a user, five at most, "Show all" opening a dialog). Below the small
 * width, only the facts and a link to the record.
 *
 * A subclass fills `$sections`, `$facts` and `$lists` for its record in `init()` before calling
 * `parent::init()`, which triggers `EVENT_INIT`; facts and lists are keyed by name (e.g.
 * `'username'`, `'groups'`). Modules change them on `EVENT_INIT`: append with `[]`,
 * insert after a key with {@see insertAfter()}, replace or remove by key (e.g. "2FA: On" after
 * `'username'` on {@see \humhub\modules\admin\widgets\UserDetail}). The keys are not rendered.
 *
 * Nothing repeats what the row shows: a fact or list whose `column` (by default its key) is one
 * of the table's shown columns (`$columns`, sent by the table) is left out.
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
     * @var array the sections of the facts, in order, keyed by name: their titles, e.g.
     * `['profile' => 'Profile', 'account' => 'Account']`, or for a section inside another one, below
     * that one's facts under a smaller title, `['title' => 'Account', 'in' => 'profile']`. Without
     * sections, the facts form one section titled "Details".
     */
    public array $sections = [];

    /**
     * @var array[] the facts, in order, keyed by name: `label` (empty: a plain text under the
     * section's title alone, e.g. a Space's About, cut off after five lines; without a text, the
     * section shows its title alone), and `value` (plain text) or `html`
     * (encoded HTML, not cut off: keep it short, a link) or `badge` (as a badge cell of the table:
     * `text`, `tone`, and with the `filter` of the table and its `value` a button setting that
     * filter, "Filter by …", as in the table; the table shows the filter if its column is hidden); `url` makes the value a link
     * — a route or a URL you built, never user input; `wide` gives it the section's whole width
     * (a message, a description); `section`, the key of its section in `$sections` (without one,
     * or with an unknown one, the section of the fact before it, the first section for the first
     * fact); `column`, the key of the table column showing the same (by default the fact's key).
     * A fact without a value is left out.
     */
    public array $facts = [];

    /**
     * @var array[] the lists, in order, keyed by name, each a section after the facts: `title`,
     * `help` (plain text explaining the list, in the tooltip of an info icon after the title),
     * `items` (each `label`, `url`, `image` as HTML, `badge`: a chip after the label, e.g.
     * "Manager", `value`: plain text at the end of the line, e.g. "2 × 19.00 €", never wrapped,
     * the name is cut first; `meta` and `icon`, used by the dialog, are ignored: the item shape of
     * {@see \humhub\widgets\modal\ListModal::$entries}), `total` (all items, by default the count of
     * `items`), `showAllUrl` (the "Show all" dialog, a {@see \humhub\widgets\modal\ListModal}; without
     * it, "and N more" below the items), `empty` (the text of an empty list), `column` (as for a
     * fact).
     */
    public array $lists = [];

    /**
     * @var string[]|null the keys of the columns the table shows (the chosen ones, folded ones
     * included): a fact or list showing the same is left out. By default the request's `columns`
     * parameter (comma-separated), which the `DataTable` component adds to the detail URL.
     */
    public ?array $columns = null;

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
    public function init()
    {
        if ($this->columns === null && Yii::$app->request instanceof Request) {
            $columns = (string)Yii::$app->request->get('columns', '');
            $this->columns = $columns === '' ? [] : explode(',', $columns);
        }

        parent::init();
    }

    /**
     * @inheritdoc
     */
    public function run()
    {
        $shown = array_flip($this->columns ?? []);
        $repeatsAColumn = static fn(string $key, array $entry): bool => isset($shown[$entry['column'] ?? $key]);

        // The facts by section, in the sections' order; a fact without a known section joins the
        // one of the fact before it
        $titles = [];
        $parents = [];
        foreach ($this->sections ?: ['details' => Yii::t('base', 'Details')] as $key => $section) {
            $titles[$key] = is_array($section) ? $section['title'] : $section;
            // Inside another section only while that one is there (a module may have removed it)
            if (is_array($section) && isset($section['in'], $this->sections[$section['in']])) {
                $parents[$key] = $section['in'];
            }
        }
        $facts = array_fill_keys(array_keys($titles), []);
        $section = array_key_first($titles);
        foreach ($this->facts as $key => $fact) {
            if (isset($fact['section'], $titles[$fact['section']])) {
                $section = $fact['section'];
            }
            // A text without a label keeps its section when empty: the section shows its title alone
            $hasValue = trim((string)($fact['html'] ?? $fact['badge']['text'] ?? $fact['value'] ?? '')) !== '' || ($fact['label'] ?? '') === '';
            if ($hasValue && !$repeatsAColumn((string)$key, $fact)) {
                $facts[$section][] = $fact;
            }
        }

        // A section inside another one goes below its facts; the outer one stays when only the inner one has facts
        $sections = [];
        foreach ($facts as $key => $sectionFacts) {
            if (!isset($parents[$key])) {
                $sections[$key] = ['title' => $titles[$key], 'facts' => $sectionFacts, 'parts' => []];
            }
        }
        foreach ($parents as $key => $parent) {
            if ($facts[$key] !== [] && isset($sections[$parent])) {
                $sections[$parent]['parts'][] = ['title' => $titles[$key], 'facts' => $facts[$key]];
            }
        }
        $sections = array_values(array_filter($sections, static fn(array $section): bool => $section['facts'] !== [] || $section['parts'] !== []));

        $limit = static::LIST_LIMIT;
        foreach ($this->lists as $key => $list) {
            if ($repeatsAColumn((string)$key, $list)) {
                continue;
            }
            $items = $list['items'] ?? [];
            $list['total'] ??= count($items);
            $list['items'] = array_slice($items, 0, $limit);
            $hidden = max(0, $list['total'] - count($list['items']));
            $list['showAll'] = $hidden > 0 && !empty($list['showAllUrl']);
            $list['moreCount'] = $list['showAll'] ? 0 : $hidden;
            $sections[] = ['title' => $list['title'], 'help' => $list['help'] ?? '', 'list' => $list];
        }

        return $this->render('@humhub/widgets/views/dataTableRecordDetail', [
            'sections' => $sections,
            'recordUrl' => $this->recordUrl,
            'recordLabel' => $this->recordLabel,
            // Each detail is rendered by a request of its own, where a widget id would always be `w0`: unique, so the
            // ids of a closing detail and of an opening one never clash on the page
            'id' => $this->getId(false) ?? 'data-table-record-' . substr(md5(uniqid('', true)), 0, 8),
        ]);
    }
}
