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
/** @var array $options */
/** @var string $title */
/** @var bool $value */
/** @var bool $checked */
/** @var string $iconInActive */
/** @var string $iconActive */
?>

<?= Html::beginTag('a', $options) ?>
<i class="ti <?= ($checked) ? $iconActive : $iconInActive ?>" aria-hidden="true"></i> <?= $title ?>
<?= Html::endTag('a') ?>
