<?php

use humhub\compat\HForm;
use humhub\modules\admin\widgets\UserEditMenu;
use humhub\widgets\ContentCard;
use humhub\widgets\form\ActiveForm;

/** @var HForm $hForm */
/** @var \humhub\modules\user\models\User $user */
/** @var UserEditMenu $tabs */
?>

<?php ContentCard::begin([
    'title' => Yii::t('AdminModule.user', 'Edit user: {name}', ['name' => $user->displayName]),
    'backUrl' => ['index'],
    'backLabel' => Yii::t('AdminModule.base', 'Back to overview'),
    'tabs' => $tabs,
]) ?>
<?php $form = ActiveForm::begin(['acknowledge' => true]); ?>
<?= $hForm->render($form); ?>
<?php ActiveForm::end(); ?>
<?php ContentCard::end() ?>
