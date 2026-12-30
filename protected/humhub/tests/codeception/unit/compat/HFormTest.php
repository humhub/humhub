<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2018-2023 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

/**
 * @noinspection PhpIllegalPsrClassPathInspection
 */

declare(strict_types=1);

namespace humhub\tests\codeception\unit\compat;

use Codeception\Test\Unit;
use humhub\compat\HForm;
use humhub\widgets\form\ActiveForm;
use yii\base\DynamicModel;

class HFormTest extends Unit
{
    public function testFieldsetLegendIsEncoded(): void
    {
        $form = new HForm();

        $output = $form->renderForm(['title' => '<script>alert(1)</script>']);

        $this->assertStringContainsString('<legend>&lt;script&gt;alert(1)&lt;/script&gt;</legend>', $output);
        $this->assertStringNotContainsString('<script>', $output);
    }

    public function testFieldsetClassIsEncoded(): void
    {
        $form = new HForm();

        $output = $form->renderForm(['class' => 'my-form" onmouseover="alert(1)']);

        $this->assertStringContainsString('class="my-form&quot; onmouseover=&quot;alert(1)"', $output);
        $this->assertStringNotContainsString('onmouseover="alert(1)"', $output);
    }

    public function testCheckboxListRenderKeepsTheModelValue(): void
    {
        $model = new DynamicModel(['tags' => "a\nc"]);
        $form = new HForm([
            'elements' => [
                'tags' => [
                    'type' => 'checkboxlist',
                    'delimiter' => "\n",
                    'items' => ['a' => 'Option A', 'b' => 'Option B', 'c' => 'Option C'],
                ],
            ],
            'buttons' => [],
        ], $model);

        // The form widget buffers the output between begin() and end()
        ob_start();
        $output = $form->render(ActiveForm::begin(['action' => '/']));
        ActiveForm::end();
        ob_end_clean();

        $this->assertSame("a\nc", $model->tags);
        $this->assertMatchesRegularExpression('/<input[^>]*value="a"[^>]*checked/', $output);
        $this->assertDoesNotMatchRegularExpression('/<input[^>]*value="b"[^>]*checked/', $output);
        $this->assertMatchesRegularExpression('/<input[^>]*value="c"[^>]*checked/', $output);
    }

    public function testFieldsetWithoutTitle(): void
    {
        $form = new HForm();

        $this->assertSame('<fieldset class="">', $form->renderForm([]));
        $this->assertSame('</fieldset>', $form->renderFormEnd([]));
    }
}
