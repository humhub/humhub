<?php

use humhub\compat\HForm;
use humhub\helpers\Html;
use humhub\modules\user\models\ProfileField;
use humhub\widgets\ContentCard;
use humhub\widgets\form\ActiveForm;

/** @var ProfileField $field */
/** @var HForm $hForm */
?>

<?php ContentCard::begin([
    'title' => $field->isNewRecord
        ? Yii::t('AdminModule.user', 'Create new profile field')
        : Yii::t('AdminModule.user', 'Edit profile field'),
    'backUrl' => ['index'],
    'backLabel' => Yii::t('AdminModule.base', 'Back to overview'),
    'options' => ['id' => 'edit-profile-field-root'],
]) ?>
<?php $form = ActiveForm::begin(); ?>
<?= $hForm->render($form); ?>
<?php ActiveForm::end(); ?>
<?php ContentCard::end() ?>

<script <?= Html::nonce() ?>>

    /**
     * Switcher for Sub Forms (FormField Type)
     */
    var checkFieldTypeFormState = function () {
        $("#edit-profile-field-root .mb-3").show();

        // Hide all form type specific forms
        $(".fieldTypeSettings").hide();

        var $fieldTypeSelect = $("#profilefield-fieldtypeid");
        var $selectedOption = $fieldTypeSelect.find(':selected');

        // Display only the current selected type form
        $("." + $selectedOption.data('settingsClass')).show();

        var hideFields = $selectedOption.data('hiddenFields');

        hideFields.forEach(function (value) {
            $('.field-profilefield-' + value).hide();
        })
    };

    checkFieldTypeFormState();

    $("#profilefield-fieldtypeid").on('change', function () {
        checkFieldTypeFormState();
    });

</script>
