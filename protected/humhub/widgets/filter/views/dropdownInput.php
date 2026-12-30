<?php
/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2020 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\components\View;
use humhub\helpers\Html;

/** @var View $this */
/** @var array $options */
/** @var array $selection */
/** @var array $items */
?>
<div class="mb-3">
    <?= Html::dropDownList(null, $selection, $items, $options) ?>
</div>
