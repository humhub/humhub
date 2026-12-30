<?php

use humhub\helpers\Html;
use humhub\modules\space\models\Space;
use humhub\modules\space\widgets\Image;
use humhub\widgets\AjaxLinkPager;
use humhub\widgets\modal\Modal;
use humhub\widgets\modal\ModalButton;
use yii\data\Pagination;

/** @var string $title */
/** @var Space[] $spaces */
/** @var Pagination $pagination */
?>


<?php Modal::beginDialog([
    'title' => $title,
    'footer' => ModalButton::cancel(Yii::t('base', 'Close')),
    'bodyOptions' => ['style' => 'margin: 0 calc(var(--hh-modal-content-padding) * -1); padding: var(--bs-modal-padding) 0;'], // Body fullwidth
]) ?>

    <?php if (count($spaces) === 0) : ?>
        <p><?= Yii::t('SpaceModule.base', 'No Spaces found.'); ?></p>
    <?php endif; ?>

    <div id="spacelist-content" class="hh-list">
        <!-- BEGIN: Results -->
        <?php foreach ($spaces as $space) : ?>
            <a href="<?= $space->getUrl() ?>" data-modal-close="1" class="d-flex">
                <div class="flex-shrink-0 me-2">
                    <?= Image::widget([
                        'space' => $space,
                        'width' => 50,
                    ]) ?>
                </div>

                <div class="flex-grow-1">
                    <h4 class="mt-0 fs-6"><?= Html::encode($space->name) ?></h4>
                    <h5 class="fs-6 fw-normal"><?= Html::encode($space->description) ?></h5>
                </div>
            </a>

        <?php endforeach; ?>
        <!-- END: Results -->
    </div>

    <div class="pagination-container">
        <?= AjaxLinkPager::widget(['pagination' => $pagination]) ?>
    </div>

    <script <?= Html::nonce() ?>>
        // scroll to top of list
        $(".modal-body").animate({scrollTop: 0}, 200);
    </script>

<?php Modal::endDialog() ?>
