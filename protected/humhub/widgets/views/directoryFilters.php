<?php
/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2021 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\helpers\Html;
use humhub\widgets\DirectoryFilters;
use yii\helpers\Url;

/** @var DirectoryFilters $directoryFilters */
/** @var array $options */
?>

<?= Html::beginForm(Url::to([$directoryFilters->pageUrl]), 'get', $options); ?>
<?php if ($directoryFilters->paginationUsed) : ?>
    <?= Html::hiddenInput('page', '1'); ?>
<?php endif; ?>
<div class="d-flex flex-wrap gap-2">
    <?= $directoryFilters->renderFilters() ?>
</div>
<?= Html::endForm(); ?>
