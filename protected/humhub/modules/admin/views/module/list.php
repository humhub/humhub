<?php
/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2021 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\components\View;
use humhub\modules\admin\widgets\AvailableModuleUpdatesInfo;
use humhub\modules\admin\widgets\ModulesHeaderActions;
use humhub\modules\admin\widgets\ModuleTable;
use humhub\widgets\PageHeader;

/** @var View $this */
?>
<div class="d-flex flex-column gap-3">
    <?= PageHeader::title(Yii::t('AdminModule.base', 'Modules'))->actions(ModulesHeaderActions::class) ?>
    <?= AvailableModuleUpdatesInfo::widget() ?>
    <?= ModuleTable::widget() ?>
</div>
