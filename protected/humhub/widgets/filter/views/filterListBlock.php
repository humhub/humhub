<?php
/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 *
 */

use humhub\components\View;
use humhub\helpers\Html;

/** @var View $this */
/** @var string $title */
/** @var array $filters */
/** @var array $options */

?>

<?= Html::beginTag('div', $options) ?>
<strong><?= $title ?></strong>
<ul class="filter-list">

    <?php foreach ($filters as $filter): ?>
        <li>
            <?= call_user_func($filter['class'] . '::widget', $filter) ?>
        </li>
    <?php endforeach; ?>

</ul>
<?= Html::endTag('div') ?>
