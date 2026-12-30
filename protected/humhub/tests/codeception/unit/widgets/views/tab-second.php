<?php
/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2021 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

use humhub\widgets\form\ActiveForm;
use humhub\tests\codeception\unit\widgets\TestTabbedFormModel;

/** @var ActiveForm $form */
/** @var TestTabbedFormModel $tabbedForm */
?>

<?= $form->field($tabbedForm, 'countryId')->textInput() ?>
<?= $form->field($tabbedForm, 'stateId')->textInput() ?>
<?= $form->field($tabbedForm, 'cityId')->textInput() ?>
