<?php

declare(strict_types=1);

namespace humhub\tests\codeception\unit\components\validators;

use tests\codeception\_support\HumHubDbTestCase;
use yii\base\DynamicModel;
use yii\web\UploadedFile;

class RequiredValidatorTest extends HumHubDbTestCase
{
    public function testWhitespaceOnlyIsEmpty(): void
    {
        $model = new DynamicModel();
        $model->addRule('attr', 'required');


        $model->setAttributes([
            'attr' => "  ",
        ]);
        $this->assertFalse($model->validate());

        $model->setAttributes([
            'attr' => "   ",
        ]);
        $this->assertFalse($model->validate());

        $model->setAttributes([
            'attr' => "\n\t ",
        ]);
        $this->assertFalse($model->validate());

        $model->setAttributes([
            'attr' => "  \u{00A0} ",
        ]);
        $this->assertFalse($model->validate());
    }

    public function testNonWhitespaceIsNotEmpty(): void
    {
        $model = new DynamicModel();
        $model->addRule('attr', 'required');


        $model->setAttributes([
            'attr' => "a",
        ]);
        $this->assertTrue($model->validate());

        $model->setAttributes([
            'attr' => "  x  ",
        ]);
        $this->assertTrue($model->validate());

        $model->setAttributes([
            'attr' => "абв",
        ]);
        $this->assertTrue($model->validate());

        $model->setAttributes([
            'attr' => "🙂",
        ]);
        $this->assertTrue($model->validate());
    }

    public function testBooleanValues(): void
    {
        $model = new DynamicModel();
        $model->addRule('attr', 'required');
        $model->addRule('attr', 'boolean');


        $model->setAttributes([
            'attr' => true,
        ]);
        $this->assertTrue($model->validate());

        $model->setAttributes([
            'attr' => false,
        ]);
        $this->assertTrue($model->validate());

        $model->setAttributes([
            'attr' => 1,
        ]);
        $this->assertTrue($model->validate());

        $model->setAttributes([
            'attr' => 0,
        ]);
        $this->assertTrue($model->validate());

        $model->setAttributes([
            'attr' => '0',
        ]);
        $this->assertTrue($model->validate());
    }

    public function testNumberValues(): void
    {
        $model = new DynamicModel();
        $model->addRule('attr', 'required');
        $model->addRule('attr', 'number');


        $model->setAttributes([
            'attr' => 0,
        ]);
        $this->assertTrue($model->validate());

        $model->setAttributes([
            'attr' => '0',
        ]);
        $this->assertTrue($model->validate());
    }

    public function testFileValues(): void
    {
        $model = new DynamicModel();
        $model->addRule('attr', 'required');
        $model->addRule('attr', 'file');


        $model->setAttributes([
            'attr' => new UploadedFile(),
        ]);
        $this->assertTrue($model->validate());
    }
}
