<?php

use humhub\components\View;
use humhub\modules\space\assets\SpaceAsset;
use humhub\modules\space\models\Space;
use humhub\widgets\modal\Modal;
use humhub\widgets\modal\ModalButton;

/** @var array $availableModules available modules for space */
/** @var Space $space */
/** @var View $this */

SpaceAsset::register($this);
?>

<?php Modal::beginDialog([
    'closeButton' => false,
    'title' => Yii::t('SpaceModule.manage', 'Add <strong>Modules</strong>'),
    'size' => Modal::SIZE_LARGE,
    'footer' => ModalButton::accent(Yii::t('SpaceModule.manage', 'Next'))->post(['/space/create/invite', 'spaceId' => $space->id]),
]) ?>
    <div class="text-body-secondary">
        <?= Yii::t('SpaceModule.manage', 'Choose the modules you want to use for this Space. If you are undecided, you can also activate them later on via the Space settings.') ?>
    </div>

    <div class="container container-cards container-modules container-create-space-modules">
        <div class="modules-group">
            <?php foreach ($availableModules as $module) : ?>
                <?= $this->render('module-entry', [
                    'space' => $space,
                    'module' => $module,
                ]) ?>
            <?php endforeach; ?>
        </div>
    </div>
<?php Modal::endDialog() ?>
