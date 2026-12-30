<?php

use humhub\components\View;
use humhub\modules\space\models\Space;
use humhub\modules\space\modules\manage\widgets\MemberMenu;
use humhub\modules\space\modules\manage\widgets\SpaceApplicantTable;

/** @var View $this */
/** @var Space $space */
?>
<?php $this->beginContent('@space/modules/manage/views/layouts/section.php', [
    'title' => Yii::t('SpaceModule.manage', 'Members'),
    'tabs' => new MemberMenu(['space' => $space]),
]) ?>
<?= SpaceApplicantTable::widget(['space' => $space]) ?>
<?php $this->endContent() ?>
