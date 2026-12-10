<?php

/*
 * @link      https://www.humhub.org/
 * @copyright Copyright (c) 2018-2023 HumHub GmbH & Co. KG
 * @license   https://www.humhub.com/licences
 */

namespace humhub\tests\codeception\unit;

use Codeception\Test\Unit;
use humhub\exceptions\InvalidArgumentTypeException;
use humhub\exceptions\InvalidArgumentValueException;
use humhub\libs\StdClass;
use humhub\libs\StdClassConfigurable;
use humhub\modules\file\libs\Metadata;
use WeakReference;
use Yii;

/**
 * Class MimeHelperTest
 */
class StdClassTest extends Unit
{
    public function testInstantiationStdClass(): void
    {
        $serialized = 'O:20:"humhub\libs\StdClass":1:{s:1:"v";i:1;}';

        $instance = new StdClass();

        static::assertInstanceOf(StdClass::class, $instance);
        static::assertCount(0, $instance);
        static::assertEquals([], $instance->fields());
        static::assertEquals($serialized, $instance->serialize());
        static::assertEquals($serialized, serialize($instance));

        $instance = new StdClass([]);
        static::assertInstanceOf(StdClass::class, $instance);
        static::assertCount(0, $instance);
        static::assertEquals([], $instance->fields());
        static::assertEquals($serialized, $instance->serialize());

        $instance = new StdClass(null);
        static::assertInstanceOf(StdClass::class, $instance);
        static::assertCount(0, $instance);

        $instance = new StdClass($serialized);
        static::assertCount(0, $instance);
        static::assertEquals([], $instance->fields());
        static::assertEquals($serialized, $instance->serialize());

        $instance = new StdClass('O:20:"humhub\libs\StdClass":2:{s:1:"v";i:1;i:0;a:0:{}}');
        static::assertCount(0, $instance);
        static::assertEquals([], $instance->fields());
        static::assertEquals($serialized, $instance->serialize());

        $serialized = 'O:20:"humhub\libs\StdClass":2:{s:1:"v";i:1;s:2:"_0";a:1:{s:3:"foo";s:3:"bar";}}';

        $instance = new StdClass(['foo' => 'bar']);
        static::assertInstanceOf(StdClass::class, $instance);
        static::assertCount(1, $instance);
        static::assertEquals(['foo' => 'foo'], $instance->fields());
        static::assertEquals(['foo' => 'bar'], $instance->toArray());
        static::assertEquals($serialized, $instance->serialize());

        $instance = new StdClass($serialized);
        static::assertCount(1, $instance);
        static::assertEquals(['foo' => 'foo'], $instance->fields());
        static::assertEquals(['foo' => 'bar'], $instance->toArray());
        static::assertEquals($serialized, $instance->serialize());

        $this->expectException(InvalidArgumentValueException::class);
        $this->expectExceptionMessage('Argument $serialized passed to humhub\libs\StdClass::unserialize must be string starting with \'O:20:"humhub\libs\StdClass"\' - O:20:"some\dangerous\class":1:{s:4:"data";a:1:{s:3:"foo";s:3:"bar";}} given.');

        new StdClass('O:20:"some\\dangerous\\class":1:{s:4:"data";a:1:{s:3:"foo";s:3:"bar";}}');
    }

    public function testInvalidInstantiationStdClassWithTrue(): void
    {
        $this->expectException(InvalidArgumentTypeException::class);
        $this->expectExceptionMessage('Argument ...$args passed to humhub\libs\StdClass::addValues must be one of the following types: array, Traversable - bool given.');

        new StdClass(false);
    }

    public function testInvalidInstantiationStdClassWithFalse(): void
    {
        $this->expectException(InvalidArgumentTypeException::class);
        $this->expectExceptionMessage('Argument ...$args passed to humhub\libs\StdClass::addValues must be one of the following types: array, Traversable - bool given.');

        new StdClass(false);
    }

    public function testInstantiationStdClassConfigurable(): void
    {
        $serialized = 'O:32:"humhub\libs\StdClassConfigurable":2:{s:1:"v";i:1;s:6:"config";O:8:"stdClass":1:{s:1:"v";i:1;}}';

        $instance = new StdClassConfigurable();
        static::assertInstanceOf(StdClassConfigurable::class, $instance);
        static::assertCount(0, $instance);
        static::assertEquals([], $instance->fields());
        static::assertEquals($serialized, $instance->serialize());

        // try again with the now initialized config storage
        $instance = new StdClassConfigurable();
        static::assertInstanceOf(StdClassConfigurable::class, $instance);
        static::assertCount(0, $instance);

        // try with different parameter values

        $instance = new StdClassConfigurable([]);
        static::assertInstanceOf(StdClassConfigurable::class, $instance);
        static::assertCount(0, $instance);
        static::assertEquals([], $instance->fields());

        $instance = new StdClassConfigurable(null);
        static::assertInstanceOf(StdClassConfigurable::class, $instance);
        static::assertCount(0, $instance);
        static::assertEquals([], $instance->fields());

        $instance = new StdClassConfigurable($serialized);
        static::assertInstanceOf(StdClassConfigurable::class, $instance);
        static::assertCount(0, $instance);
        static::assertEquals([], $instance->fields());
        static::assertEquals($serialized, $instance->serialize());

        $instance = new StdClassConfigurable('O:32:"humhub\libs\StdClassConfigurable":3:{s:1:"v";i:1;i:0;a:0:{}s:6:"config";O:8:"stdClass":5:{s:1:"v";i:1;s:2:"_0";a:1:{s:7:"default";N;}s:2:"_1";b:0;s:2:"_2";b:0;s:2:"_3";b:0;}}');
        static::assertInstanceOf(StdClassConfigurable::class, $instance);
        static::assertCount(0, $instance);
        static::assertEquals([], $instance->fields());
        static::assertEquals($serialized, $instance->serialize());

        $serialized = 'O:32:"humhub\libs\StdClassConfigurable":3:{s:1:"v";i:1;s:2:"_0";a:1:{s:3:"foo";s:3:"bar";}s:6:"config";O:8:"stdClass":1:{s:1:"v";i:1;}}';

        $instance = new StdClassConfigurable(['foo' => 'bar']);
        static::assertInstanceOf(StdClassConfigurable::class, $instance);
        static::assertCount(1, $instance);
        static::assertEquals(['foo' => 'foo'], $instance->fields());
        static::assertEquals(['foo' => 'bar'], $instance->toArray());
        static::assertEquals($serialized, $instance->serialize());

        $instance = new StdClassConfigurable($serialized);
        static::assertInstanceOf(StdClassConfigurable::class, $instance);
        static::assertCount(1, $instance);
        static::assertEquals(['foo' => 'foo'], $instance->fields());
        static::assertEquals(['foo' => 'bar'], $instance->toArray());
        static::assertFalse($instance->isFixed());
        static::assertEquals($serialized, $instance->serialize());

        $serialized = 'O:32:"humhub\libs\StdClassConfigurable":3:{s:1:"v";i:1;s:2:"_0";a:1:{s:3:"foo";s:3:"bar";}s:6:"config";O:8:"stdClass":2:{s:1:"v";i:1;s:2:"_1";b:1;}}';

        $instance = StdClassConfigurable::create(['foo' => 'bar'])->fixate();
        static::assertInstanceOf(StdClassConfigurable::class, $instance);
        static::assertCount(1, $instance);
        static::assertEquals(['foo' => 'foo'], $instance->fields());
        static::assertEquals(['foo' => 'bar'], $instance->toArray());
        static::assertTrue($instance->isFixed(), 'StdClassConfigurable object is not fixated!');
        static::assertEquals($serialized, $instance->serialize());

        $instance = new StdClassConfigurable($serialized);
        static::assertInstanceOf(StdClassConfigurable::class, $instance);
        static::assertCount(1, $instance);
        static::assertEquals(['foo' => 'foo'], $instance->fields());
        static::assertTrue($instance->isFixed(), 'StdClassConfigurable object is not fixated!');
        static::assertEquals($serialized, $instance->serialize());
    }

    public function testStdClassConfigurableIsFreedWhenUnset(): void
    {
        $instance = new StdClassConfigurable(['foo' => 'bar']);
        $reference = WeakReference::create($instance);

        unset($instance);
        gc_collect_cycles();

        static::assertNull($reference->get(), 'The config storage must not keep the instance alive');
    }

    /**
     * A deprecation while the class is declared becomes an exception under Yii's error handler in debug mode, so the
     * first use of a `StdClass` in a web request failed (e.g. reading file metadata)
     */
    public function testDeclaringTheClassesRaisesNoDeprecation(): void
    {
        $vendor = Yii::getAlias('@humhub/../vendor');
        $code = 'require ' . var_export($vendor . '/autoload.php', true) . ';'
            . 'require ' . var_export($vendor . '/yiisoft/yii2/Yii.php', true) . ';'
            . 'Yii::setAlias("@humhub", ' . var_export(Yii::getAlias('@humhub'), true) . ');'
            . 'exit(class_exists(' . var_export(Metadata::class, true) . ') ? 0 : 2);';

        exec(escapeshellarg(PHP_BINARY) . ' -d error_reporting=-1 -d display_errors=stderr -r ' . escapeshellarg($code) . ' 2>&1', $output, $status);

        static::assertSame(0, $status);
        static::assertSame([], $output, implode("\n", $output));
    }
}
