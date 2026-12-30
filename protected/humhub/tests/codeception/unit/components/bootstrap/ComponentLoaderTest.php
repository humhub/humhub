<?php

/**
 * @link https://www.humhub.org/
 * @copyright Copyright (c) 2026 HumHub GmbH & Co. KG
 * @license https://www.humhub.com/licences
 */

declare(strict_types=1);

namespace humhub\tests\codeception\unit\components\bootstrap;

use Codeception\Test\Unit;
use humhub\components\bootstrap\ComponentLoader;
use humhub\components\mail\Mailer;
use humhub\modules\admin\models\forms\MailingSettingsForm;
use ReflectionMethod;
use ReflectionProperty;

/**
 * @since 1.19.6
 */
class ComponentLoaderTest extends Unit
{
    private array $loadedComponents;

    protected function setUp(): void
    {
        parent::setUp();

        $this->loadedComponents = (new ReflectionProperty(ComponentLoader::class, 'loadedComponents'))->getValue();
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(ComponentLoader::class, 'loadedComponents'))->setValue(null, $this->loadedComponents);

        parent::tearDown();
    }

    public function testDsnIsUsed(): void
    {
        $definition = $this->getMailerDefinition('smtp://user:pass@smtp.example.com:25');

        $this->assertSame('smtp://user:pass@smtp.example.com:25', $definition['transport']['dsn']);
        $this->assertArrayNotHasKey('useFileTransport', $definition);
    }

    public function testStoredDsnWithCommandIsNotUsed(): void
    {
        $definition = $this->getMailerDefinition('failover(smtp://smtp.example.com sendmail://default?command=/bin/true%20-t)');

        $this->assertSame('native://default', $definition['transport']['dsn']);
        $this->assertTrue($definition['useFileTransport']);
    }

    public function testFixedDsnWithCommandIsUsed(): void
    {
        $definition = $this->getMailerDefinition('sendmail://default?command=/usr/sbin/sendmail%20-t%20-i', true);

        $this->assertSame('sendmail://default?command=/usr/sbin/sendmail%20-t%20-i', $definition['transport']['dsn']);
        $this->assertArrayNotHasKey('useFileTransport', $definition);
    }

    /**
     * Runs ComponentLoader::setMailerConfig() for an application whose settings use the given custom DSN
     * and returns the resulting mailer definition.
     */
    private function getMailerDefinition(string $dsn, bool $isFixed = false): array
    {
        $settings = new class ($dsn, $isFixed) {
            public function __construct(private readonly string $dsn, private readonly bool $isFixed)
            {
            }

            public function get($name, $default = null)
            {
                return match ($name) {
                    'mailerTransportType' => MailingSettingsForm::TRANSPORT_DSN,
                    'mailerDsn' => $this->dsn,
                    default => $default,
                };
            }

            public function isFixed($name): bool
            {
                return $name === 'mailerDsn' && $this->isFixed;
            }
        };

        $app = new class ($settings) {
            public array $components = ['mailer' => ['class' => Mailer::class]];
            public array $definitions = [];

            public function __construct(public $settings)
            {
            }

            public function set($id, $definition): void
            {
                $this->definitions[$id] = $definition;
            }
        };

        (new ReflectionMethod(ComponentLoader::class, 'setMailerConfig'))->invoke(new ComponentLoader(), $app);

        return $app->definitions['mailer'];
    }
}
