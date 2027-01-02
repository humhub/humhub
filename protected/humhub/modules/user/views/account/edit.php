<?php

use humhub\compat\HForm;
use humhub\components\View;
use humhub\widgets\form\ActiveForm;

/** @var View $this */
/** @var HForm $hForm */
?>

<?php $this->beginContent('@user/views/account/_userProfileLayout.php', [
    'description' => Yii::t('UserModule.account', 'Here you can edit your general profile data, which is visible in the about page of your profile.'),
]) ?>
<?php $form = ActiveForm::begin(['enableClientValidation' => false, 'acknowledge' => true]); ?>
<?= $hForm->render($form) ?>
<?php ActiveForm::end(); ?>
<?php $this->endContent(); ?>
