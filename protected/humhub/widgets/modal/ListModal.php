<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\widgets\modal;

use humhub\components\Widget;

/**
 * A dialog listing entries of any kind (users, Spaces, groups, products...): each row its picture
 * (or an icon), its name, a sub line (`meta`), a chip (e.g. "Manager") and a value at the end,
 * linked to the record, in core's list style (`.hh-list`). The list scrolls inside the dialog and
 * shows at most {@see LIMIT} entries, then a link to a page listing all (`more`) or "and N more".
 * See docs/ui/list-modal.md.
 *
 * An action, e.g. the one of a data table's "Show all" (`humhub\widgets\DataTableRecordDetail`),
 * renders it with `renderAjaxContent()`:
 *
 * ```php
 * $query = GroupDetail::managerQuery($group);
 * return $this->renderAjaxContent(ListModal::widget([
 *     // A translated title, its parameters encoded
 *     'title' => Yii::t('AdminModule.user', '<strong>Group managers</strong> of {name}', ['name' => Html::encode($group->name)]),
 *     'entries' => array_map(..., (clone $query)->limit(ListModal::LIMIT)->all()),
 *     'total' => (int)$query->count(),
 * ]));
 * ```
 *
 * @since 1.20
 */
class ListModal extends Widget
{
    /**
     * The most entries the dialog lists. The caller queries at most this many and gives the
     * `total`; the rest is reached by `more`, or counted ("and N more").
     */
    public const LIMIT = 100;

    /**
     * @var string the dialog's title, HTML: a translated string with the first word bold, whose
     * parameters the caller encodes, e.g.
     * `Yii::t('AdminModule.user', '<strong>Groups</strong> of {name}', ['name' => Html::encode($user->displayName)])`
     */
    public string $title = '';

    /**
     * @var array[] the entries: each `label`, and optionally `url`, `image` (HTML), `icon` (an
     * icon name, when there is no image; `circle` without either), `meta` (plain text, the sub line), `badge` (plain text,
     * a chip), `value` (plain text at the end of the line, e.g. "2 × 19.00 €")
     */
    public array $entries = [];

    /**
     * @var int|null all entries, when the caller gave only the first {@see LIMIT}; by default
     * the count of `entries`
     */
    public ?int $total = null;

    /**
     * @var array|null the page listing all entries (`label`, `url`), linked after the last entry
     * when the list is cut
     */
    public ?array $more = null;

    /**
     * @inheritdoc
     */
    public function run()
    {
        $entries = array_slice(array_values($this->entries), 0, static::LIMIT);
        $hidden = max(0, ($this->total ?? count($this->entries)) - count($entries));

        return $this->render('listModal', [
            'title' => $this->title,
            'entries' => $entries,
            'more' => $hidden > 0 ? $this->more : null,
            'moreCount' => $hidden > 0 && empty($this->more) ? $hidden : 0,
        ]);
    }
}
