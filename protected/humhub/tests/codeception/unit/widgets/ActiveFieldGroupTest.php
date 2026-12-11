<?php

declare(strict_types=1);

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit\widgets;

use humhub\widgets\form\ActiveForm;
use tests\codeception\_support\HumHubDbTestCase;
use yii\base\DynamicModel;

/**
 * A checkbox or radio list is a group named by the label of its field (WCAG 1.3.1, ARIA17), so a screen reader reads
 * the question with the options
 */
class ActiveFieldGroupTest extends HumHubDbTestCase
{
    private const ITEMS = ['a' => 'Option A', 'b' => 'Option B'];

    public function testTheLabelNamesTheCheckboxGroup(): void
    {
        $html = $this->render(fn(ActiveForm $form): \yii\bootstrap5\ActiveField => $form->field($this->model(), 'topics')->checkboxList(self::ITEMS));

        $this->assertMatchesRegularExpression('/<div id="dynamicmodel-topics" role="group" aria-labelledby="dynamicmodel-topics-label">/', $html);
        $this->assertMatchesRegularExpression('/<label id="dynamicmodel-topics-label"[^>]*>Topics<\/label>/', $html);
        $this->assertStringNotContainsString('for="dynamicmodel-topics"', $html);
    }

    public function testTheLabelNamesTheRadioGroup(): void
    {
        $html = $this->render(fn(ActiveForm $form): \yii\bootstrap5\ActiveField => $form->field($this->model(), 'topics')->radioList(self::ITEMS));

        $this->assertMatchesRegularExpression('/<div id="dynamicmodel-topics" aria-labelledby="dynamicmodel-topics-label" role="radiogroup">/', $html);
        $this->assertMatchesRegularExpression('/<label id="dynamicmodel-topics-label"[^>]*>Topics<\/label>/', $html);
    }

    public function testALabelSetAfterTheListNamesTheGroup(): void
    {
        $html = $this->render(fn(ActiveForm $form): \yii\bootstrap5\ActiveField => $form->field($this->model(), 'topics')
            ->checkboxList(self::ITEMS)->label('Your topics'));

        $this->assertStringContainsString('aria-labelledby="dynamicmodel-topics-label"', $html);
        $this->assertMatchesRegularExpression('/<label id="dynamicmodel-topics-label"[^>]*>Your topics<\/label>/', $html);
    }

    /**
     * A label rendered before its list has no id, and the pills have no label
     */
    public function testNoReferenceWithoutALabelToPointTo(): void
    {
        $before = $this->render(fn(ActiveForm $form): \yii\bootstrap5\ActiveField => $form->field($this->model(), 'topics')
            ->label('Your topics')->checkboxList(self::ITEMS));
        $pills = $this->render(fn(ActiveForm $form): \yii\bootstrap5\ActiveField => $form->field($this->model(), 'topics')
            ->radioList(self::ITEMS, ['template' => 'pills']));

        $this->assertStringContainsString('role="group"', $before);
        $this->assertStringNotContainsString('aria-labelledby', $before);
        $this->assertStringNotContainsString('aria-labelledby', $pills);
    }

    public function testTheNameGivenToTheListIsKept(): void
    {
        $html = $this->render(fn(ActiveForm $form): \yii\bootstrap5\ActiveField => $form->field($this->model(), 'topics')
            ->checkboxList(self::ITEMS, ['aria-label' => 'Topics to follow'])->label(false));

        $this->assertMatchesRegularExpression('/<div id="dynamicmodel-topics"[^>]*aria-label="Topics to follow"/', $html);
        $this->assertStringContainsString('role="group"', $html);
        $this->assertStringNotContainsString('aria-labelledby', $html);
    }

    /**
     * `aria-required` is not allowed on the role `group`
     */
    public function testARequiredCheckboxGroupHasNoAriaRequired(): void
    {
        $model = $this->model()->addRule('topics', 'required');

        $html = $this->render(fn(ActiveForm $form): \yii\bootstrap5\ActiveField => $form->field($model, 'topics')->checkboxList(self::ITEMS));

        $this->assertStringContainsString('role="group"', $html);
        $this->assertStringNotContainsString('aria-required', $html);
    }

    private function model(): DynamicModel
    {
        return new DynamicModel(['topics' => null]);
    }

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
