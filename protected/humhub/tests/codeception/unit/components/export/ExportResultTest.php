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
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * Class ExportResultTest
 *
 * This class was originally developed by Paul Klimov <klimov.paul@gmail.com> and his
 * project csv-grid (https://github.com/yii2tech/csv-grid).
 */
class ExportResultTest extends Unit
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
     * @param array $config
     * @return ExportResult export result instance
     */
    protected function createExportResult($config = [])
    {
        $exportResult = new ExportResult($config);
        $exportResult->basePath = self::TEST_FILE;
        return $exportResult;
    }

    /**
     * Test new Spreadsheet
     */
    public function testNewSpreadsheet(): void
    {
        $exportResult = $this->createExportResult();

        $spreadsheet = $exportResult->newSpreadsheet();
        $this->assertInstanceOf(Spreadsheet::class, $spreadsheet);
    }

    /**
     * @depends testNewSpreadsheet
     */
    public function testResultFileName(): void
    {
        $exportResult = $this->createExportResult([
            'fileBaseName' => 'newname',
        ]);

        $this->assertEquals('newname.csv', $exportResult->getResultFileName());
    }
}
