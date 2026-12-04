<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\widgets;

use humhub\widgets\form\ActiveForm;
use tests\codeception\_support\HumHubDbTestCase;
use yii\base\DynamicModel;
use yii\base\Model;

/**
 * An input is described by its hint and its error message (WCAG 1.3.1, 3.3.1), so a screen reader reads them with the
 * field
 */
class ActiveFieldTest extends HumHubDbTestCase
{
    private const ITEMS = ['a' => 'Option A', 'b' => 'Option B'];

    public function testTheErrorMessageDescribesTheInput()
    {
        $model = $this->model();
        $model->addError('email', 'The address is not valid.');

        $html = $this->render(fn(ActiveForm $form) => $form->field($model, 'email')->textInput());

        $this->assertMatchesRegularExpression('/<input[^>]*id="dynamicmodel-email"[^>]*aria-invalid="true"/', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*aria-describedby="dynamicmodel-email-error"/', $html);
        $this->assertMatchesRegularExpression('/<div[^>]*id="dynamicmodel-email-error"[^>]*>The address is not valid.<\/div>/', $html);
    }

    /**
     * The message the client validation adds later is read too
     */
    public function testAnInputWithoutAnErrorIsDescribedByTheEmptyMessage()
    {
        $html = $this->render(fn(ActiveForm $form) => $form->field($this->model(), 'email')->textInput());

        $this->assertMatchesRegularExpression('/<input[^>]*aria-describedby="dynamicmodel-email-error"/', $html);
        $this->assertMatchesRegularExpression('/<div[^>]*id="dynamicmodel-email-error"[^>]*><\/div>/', $html);
    }

    public function testAnInputOfItsOwnIdKeepsItsDescription()
    {
        $html = $this->render(fn(ActiveForm $form) => $form->field($this->model(), 'email')
            ->textInput(['id' => 'login_email', 'aria-describedby' => 'login_email-note']));

        $this->assertMatchesRegularExpression('/<input[^>]*aria-describedby="login_email-note login_email-error"/', $html);
        $this->assertStringContainsString('id="login_email-error"', $html);
    }

    public function testAFieldWithoutAnErrorMessageIsNotDescribedByOne()
    {
        $html = $this->render(fn(ActiveForm $form) => $form->field($this->model(), 'email', ['enableError' => false])->textInput());

        $this->assertStringNotContainsString('aria-describedby', $html);
    }

    /**
     * The hint describes the input too, before the error message, as in the Vue form fields
     */
    public function testTheHintOfTheModelDescribesTheInput()
    {
        $model = new class extends Model {
            public $email = '';

            public function formName()
            {
                return 'Test';
            }

            public function attributeHints()
            {
                return ['email' => 'We never share it.'];
            }
        };

        $html = $this->render(fn(ActiveForm $form) => $form->field($model, 'email')->textInput());

        $this->assertMatchesRegularExpression('/<input[^>]*aria-describedby="test-email-hint test-email-error"/', $html);
        $this->assertMatchesRegularExpression('/<div[^>]*id="test-email-hint"[^>]*>We never share it.<\/div>/', $html);
    }

    public function testAHintSetAfterTheInputDescribesIt()
    {
        $html = $this->render(fn(ActiveForm $form) => $form->field($this->model(), 'email')
            ->textInput(['id' => 'login_email'])
            ->hint('We never share it.'));

        $this->assertMatchesRegularExpression('/<input[^>]*aria-describedby="login_email-hint login_email-error"/', $html);
        $this->assertMatchesRegularExpression('/<div[^>]*id="login_email-hint"[^>]*>We never share it.<\/div>/', $html);
    }

    public function testAFieldWithoutAHintIsNotDescribedByOne()
    {
        $withoutHint = $this->render(fn(ActiveForm $form) => $form->field($this->model(), 'email')->textInput());
        $hintTurnedOff = $this->render(fn(ActiveForm $form) => $form->field($this->model(), 'email')
            ->hint('We never share it.')
            ->textInput()
            ->hint(false));

        foreach ([$withoutHint, $hintTurnedOff] as $html) {
            $this->assertStringNotContainsString('-hint', $html);
            $this->assertMatchesRegularExpression('/<input[^>]*aria-describedby="dynamicmodel-email-error"/', $html);
        }
    }

    public function testTheHintOfACheckboxDescribesIt()
    {
        $model = (new DynamicModel(['accept' => false]))->addRule('accept', 'boolean');

        $html = $this->render(fn(ActiveForm $form) => $form->field($model, 'accept')->checkbox()->hint('Optional.'));

        $this->assertMatchesRegularExpression('/<input type="checkbox"[^>]*aria-describedby="dynamicmodel-accept-hint dynamicmodel-accept-error"/', $html);
        $this->assertStringContainsString('id="dynamicmodel-accept-hint"', $html);
    }

    /**
     * Yii puts a `label` option as plain text next to the box; it has to be a label of the box (WCAG 1.3.1, 4.1.2)
     */
    public function testTheLabelOptionOfACheckboxLabelsIt()
    {
        $model = (new DynamicModel(['accept' => false]))->addRule('accept', 'boolean');

        $html = $this->render(fn(ActiveForm $form) => $form->field($model, 'accept')->checkbox(['label' => 'Force a new password']));

        $this->assertMatchesRegularExpression('/<label class="form-check-label" for="dynamicmodel-accept">Force a new password<\/label>/', $html);
    }

    public function testTheLabelOptionOfARadioLabelsIt()
    {
        $model = (new DynamicModel(['accept' => false]))->addRule('accept', 'boolean');

        $html = $this->render(fn(ActiveForm $form) => $form->field($model, 'accept')->radio(['label' => 'Yes, please']));

        $this->assertMatchesRegularExpression('/<label class="form-check-label" for="dynamicmodel-accept">Yes, please<\/label>/', $html);
    }

    public function testACheckboxWithoutALabelOptionKeepsTheLabelOfTheAttribute()
    {
        $model = (new DynamicModel(['accept' => false]))->addRule('accept', 'boolean');

        $html = $this->render(fn(ActiveForm $form) => $form->field($model, 'accept')->checkbox());

        $this->assertMatchesRegularExpression('/<label class="form-check-label" for="dynamicmodel-accept">Accept<\/label>/', $html);
    }

    /**
     * A list of checkboxes or radios is a group named by the label of its field (WCAG 1.3.1, H71), so a screen reader
     * reads the question with the options
     */
    public function testTheFieldOfACheckboxListIsAFieldsetWithItsLabelAsLegend()
    {
        $html = $this->render(fn(ActiveForm $form) => $form->field($this->listModel(), 'topics')->checkboxList(self::ITEMS));

        $this->assertMatchesRegularExpression('/^<fieldset class="mb-3 field-dynamicmodel-topics">\s*<legend class="form-label">Topics<\/legend>\s*<input type="hidden"[^>]*><div id="dynamicmodel-topics"/', $html);
        $this->assertStringEndsWith('</fieldset>', $html);
        $this->assertStringNotContainsString('<label class="form-label"', $html);
        $this->assertSame(2, substr_count($html, '<label class="form-check-label"'));
    }

    public function testTheFieldOfARadioListIsAFieldsetWithItsLabelAsLegend()
    {
        $html = $this->render(fn(ActiveForm $form) => $form->field($this->listModel(), 'topics')->radioList(self::ITEMS));

        $this->assertMatchesRegularExpression('/^<fieldset class="mb-3 field-dynamicmodel-topics">\s*<legend class="form-label">Topics<\/legend>/', $html);
        $this->assertStringContainsString('<div id="dynamicmodel-topics" role="radiogroup"', $html);
        $this->assertStringEndsWith('</fieldset>', $html);
    }

    public function testALabelSetBeforeOrAfterTheListIsTheLegend()
    {
        $after = $this->render(fn(ActiveForm $form) => $form->field($this->listModel(), 'topics')
            ->checkboxList(self::ITEMS)
            ->label('Your <b>topics</b>', ['class' => 'my-label', 'id' => 'my-label']));
        $before = $this->render(fn(ActiveForm $form) => $form->field($this->listModel(), 'topics')
            ->label('Your <b>topics</b>', ['class' => 'my-label', 'id' => 'my-label'])
            ->radioList(self::ITEMS));

        foreach ([$after, $before] as $html) {
            $this->assertStringStartsWith('<fieldset ', $html);
            $this->assertStringContainsString('<legend id="my-label" class="my-label">Your <b>topics</b></legend>', $html);
            $this->assertStringNotContainsString('<label id="my-label"', $html);
        }
    }

    public function testTheLabelOptionsOfTheFieldAreThoseOfTheLegend()
    {
        $html = $this->render(fn(ActiveForm $form) => $form
            ->field($this->listModel(), 'topics', ['labelOptions' => ['class' => 'form-label fw-bold', 'label' => 'Follow']])
            ->checkboxList(self::ITEMS));

        $this->assertStringContainsString('<legend class="form-label fw-bold">Follow</legend>', $html);
    }

    /**
     * Nothing names the group: the field stays a `<div>`, e.g. the pills of a filter
     */
    public function testAListWithoutALabelHasNoFieldsetAndNoLegend()
    {
        $labelTurnedOff = $this->render(fn(ActiveForm $form) => $form->field($this->listModel(), 'topics')
            ->checkboxList(self::ITEMS)
            ->label(false));
        $pills = $this->render(fn(ActiveForm $form) => $form->field($this->listModel(), 'topics')
            ->radioList(self::ITEMS, ['template' => 'pills']));

        foreach ([$labelTurnedOff, $pills] as $html) {
            $this->assertStringStartsWith('<div class="mb-3 field-dynamicmodel-topics">', $html);
            $this->assertStringNotContainsString('fieldset', $html);
            $this->assertStringNotContainsString('legend', $html);
        }
    }

    /**
     * No legend would be rendered, so no fieldset either
     */
    public function testAListInATemplateWithoutTheLabelPartKeepsItsMarkup()
    {
        $html = $this->render(fn(ActiveForm $form) => $form
            ->field($this->listModel(), 'topics', ['template' => "{beginLabel}{labelTitle}{endLabel}\n{input}\n{hint}"])
            ->checkboxList(self::ITEMS));

        $this->assertStringStartsWith('<div class="mb-3 field-dynamicmodel-topics">', $html);
        $this->assertStringContainsString('<label class="form-label" for="dynamicmodel-topics">Topics</label>', $html);
        $this->assertStringNotContainsString('fieldset', $html);
    }

    /**
     * Only an element with a role takes a name; `aria-required` is not allowed on a `group`
     */
    public function testACheckboxListNamedByItsOwnAttributeIsAGroup()
    {
        $model = $this->listModel()->addRule('topics', 'required');

        $html = $this->render(fn(ActiveForm $form) => $form->field($model, 'topics')
            ->checkboxList(self::ITEMS, ['aria-label' => 'Topics to follow'])
            ->label(false));

        $this->assertStringContainsString('<div id="dynamicmodel-topics" aria-label="Topics to follow" role="group">', $html);
        $this->assertStringNotContainsString('aria-required', $html);
    }

    public function testAnInlineListIsAFieldsetToo()
    {
        $html = $this->render(fn(ActiveForm $form) => $form->field($this->listModel(), 'topics')
            ->inline()
            ->checkboxList(self::ITEMS));

        $this->assertMatchesRegularExpression('/^<fieldset [^>]*>\s*<legend class="form-label">Topics<\/legend>/', $html);
        $this->assertSame(2, substr_count($html, '<div class="form-check form-check-inline">'));
    }

    public function testAListInAFieldsetKeepsItsHintAndItsErrorMessage()
    {
        $model = $this->listModel();
        $model->addError('topics', 'Choose a topic.');

        $html = $this->render(fn(ActiveForm $form) => $form->field($model, 'topics')
            ->checkboxList(self::ITEMS)
            ->hint('As many as you like.'));

        $this->assertMatchesRegularExpression('/<div id="dynamicmodel-topics"[^>]*aria-invalid="true" aria-describedby="dynamicmodel-topics-hint"/', $html);
        $this->assertMatchesRegularExpression('/<div[^>]*id="dynamicmodel-topics-hint"[^>]*>As many as you like.<\/div>/', $html);
        $this->assertStringContainsString('<div class="invalid-feedback">Choose a topic.</div>', $html);
    }

    /**
     * The label of a single field stays a `<label>` of its input
     */
    public function testAFieldThatIsNotAListKeepsItsLabel()
    {
        $html = $this->render(fn(ActiveForm $form) => $form->field($this->model(), 'email')->textInput()->label('E-mail'));

        $this->assertStringStartsWith('<div class="mb-3 field-dynamicmodel-email">', $html);
        $this->assertStringContainsString('<label class="form-label" for="dynamicmodel-email">E-mail</label>', $html);
    }

    private function model(): DynamicModel
    {
        return (new DynamicModel(['email' => '']))->addRule('email', 'email');
    }

    private function listModel(): DynamicModel
    {
        return (new DynamicModel(['topics' => null]))->addRule('topics', 'safe');
    }

    /**
     * The field of `$field`, rendered inside a form whose own output is dropped
     */
    private function render(callable $field): string
    {
        ob_start();
        $form = ActiveForm::begin(['id' => 'test-form', 'action' => '/test']);
        $html = (string) $field($form);
        ActiveForm::end();
        ob_end_clean();

        return $html;
    }
}
