<?php

use humhub\helpers\Html;
use humhub\widgets\bootstrap\Link;
use yii\base\Model;

/** @var string $id */
/** @var Model|null $model */
/** @var string|null $attribute */
/** @var string|null $name */
/** @var string|null $value */
/** @var string $toggleClass */
/** @var string $currentTimeZoneLabel */
/** @var array|null $timeZoneItems */

?>
<?= Link::withAction($currentTimeZoneLabel, 'ui.form.elements.toggleTimeZoneInput')->cssClass($toggleClass)->cssClass('timeZoneToggle') ?>
<div class="timeZoneInputContainer d-none">
    <?= Html::label(Yii::t('base', 'Time Zone'), $id, ['class' => 'control-label'])?>
    <?php if($model) : ?>
        <?= Html::activeDropDownList($model, $attribute, $timeZoneItems, ['id' => $id, 'data-action-change' => 'ui.form.elements.timeZoneSelected', 'style' => 'width:100%']) ?>
    <?php elseif($name) : ?>
        <?= Html::dropDownList($name, $value, $timeZoneItems, ['data-action-change' => 'ui.form.elements.timeZoneSelected', 'style' => 'width:100%']) ?>
    <?php endif; ?>
</div>
