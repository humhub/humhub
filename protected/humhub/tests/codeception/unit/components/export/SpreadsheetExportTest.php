<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2018 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace humhub\tests\codeception\unit;

use Codeception\Test\Unit;
use humhub\components\export\ExportResult;
use humhub\components\export\SpreadsheetExport;
use yii\data\ArrayDataProvider;

/**
 * Class SpreadsheetExportTest
 *
 * This class was originally developed by Paul Klimov <klimov.paul@gmail.com> and his
 * project csv-grid (https://github.com/yii2tech/csv-grid).
 */
class SpreadsheetExportTest extends Unit
{
    public const TEST_FILE = 'test.csv';

    /**
     * @var \UnitTester
     */
    protected $tester;

    /**
     * @Override
     */
    protected function _after(): void
    {
        if (is_writable(self::TEST_FILE)) {
            unlink(self::TEST_FILE);
        }
    }

    /**
     * @param array $config SpreadsheetExport configuration
     * @return SpreadsheetExport Export instance
     */
    protected function createSpreadsheetExport(array $config = [])
    {
        if (!isset($config['dataProvider']) && !isset($config['query'])) {
            $config['dataProvider'] = new ArrayDataProvider();
        }
        return new SpreadsheetExport($config);
    }

    /**
     * Test export
     * @throws \PhpOffice\PhpSpreadsheet\Exception
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     * @throws \yii\base\InvalidConfigException
     */
    public function testExport(): void
    {
        $exporter = new SpreadsheetExport([
            'dataProvider' => new ArrayDataProvider([
                'allModels' => [
                    [
                        'id' => 1,
                        'name' => 'first',
                    ],
                    [
                        'id' => 2,
                        'name' => 'second',
                    ],
                ],
            ]),
        ]);

        $result = $exporter->export();
        $this->assertInstanceOf(ExportResult::class, $result);

        $result->saveAs(self::TEST_FILE);
        $this->assertFileExists(self::TEST_FILE, 'Result file does not exist.');

        $data = file_get_contents(self::TEST_FILE);
        $this->assertStringContainsString('"Id","Name"', $data, 'Header not present in content.');
        $this->assertStringContainsString('"1","first"', $data, 'Data not present in content.');
        $this->assertStringContainsString('"2","second"', $data, 'Data not present in content.');
    }

    public function testExportPreventsFormulas(): void
    {
        $exporter = new SpreadsheetExport([
            'dataProvider' => new ArrayDataProvider([
                'allModels' => [
                    ['name' => '=1+1', 'tags' => '=HYPERLINK("https://example.com")'],
                ],
            ]),
            'columns' => [
                'name',
                ['attribute' => 'tags', 'value' => fn($model) => $model['tags']],
            ],
        ]);

        $exporter->export()->saveAs(self::TEST_FILE);
        $data = file_get_contents(self::TEST_FILE);

        $this->assertStringContainsString('"\'=1+1"', $data);
        // The default "text" format of the column encodes the quotes
        $this->assertStringContainsString('"\'=HYPERLINK(', $data);
    }
}
