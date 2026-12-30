<?php

use humhub\components\View;
use humhub\modules\admin\widgets\AdminMenu;
use humhub\modules\admin\widgets\SettingsMenu;
use humhub\widgets\ContentCard;
use humhub\widgets\PageHeader;

/** @var View $this */
/** @var string $content */

AdminMenu::markAsActive('settings');
?>
<?php $this->beginContent('@admin/views/layouts/main.php') ?>
<div class="d-flex flex-column gap-3">
    <?= PageHeader::title(Yii::t('AdminModule.base', 'Settings'))->tabs(SettingsMenu::class) ?>
    <?php if (ContentCard::isRendered($this)) : ?>
        <?= $content ?>
    <?php else : ?>
        <div class="card content-card">
            <?= $content ?>
        </div>
    <?php endif; ?>
</div>
<?php $this->endContent() ?>
