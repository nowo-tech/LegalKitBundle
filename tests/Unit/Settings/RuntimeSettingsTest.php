<?php

declare(strict_types=1);

namespace Nowo\LegalKitBundle\Tests\Unit\Settings;

use Nowo\InstanceSettingsBundle\NowoInstanceSettingsBundle;
use Nowo\InstanceSettingsBundle\Section\SettingField;
use Nowo\LegalKitBundle\DependencyInjection\Configuration;
use Nowo\LegalKitBundle\DependencyInjection\NowoLegalKitExtension;
use Nowo\LegalKitBundle\Settings\ConfiguredLegalKitConfigProvider;
use Nowo\LegalKitBundle\Settings\InstanceSettingsLegalKitConfigProvider;
use Nowo\LegalKitBundle\Settings\LegalKitConfig;
use Nowo\LegalKitBundle\Settings\LegalKitConfigProviderInterface;
use Nowo\LegalKitBundle\Settings\LegalKitRuntimeSettingsSection;
use Nowo\LegalKitBundle\Settings\LegalKitSettings;
use Nowo\LegalKitBundle\Tests\Support\RecordingInstanceSettings;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;
use RuntimeException;
use Stringable;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;
use Symfony\Component\DependencyInjection\Compiler\MergeExtensionConfigurationPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;

use function array_filter;
use function array_keys;
use function array_map;
use function explode;
use function iterator_to_array;
use function json_encode;
use function sort;

use const JSON_THROW_ON_ERROR;

/**
 * REQ-RUNTIME-004 (1.16): the settings port, its value object, the declared settings and the Instance Settings
 * provider and section.
 */
final class RuntimeSettingsTest extends TestCase
{
    public function testDefaultsMatchTheConfigurationDefaults(): void
    {
        $config = new LegalKitConfig();
        self::assertSame(0, $config->maxAge);
        self::assertSame(0, $config->sharedMaxAge);

        $processed = (new Processor())->processConfiguration(new Configuration(), []);
        foreach (LegalKitSettings::SETTINGS as $setting) {
            $value = $processed;
            foreach (explode('.', $setting['config']) as $part) {
                self::assertIsArray($value);
                self::assertArrayHasKey($part, $value, $setting['config']);
                $value = $value[$part];
            }
            self::assertSame($setting['default'], $value, $setting['config']);
        }
    }

    public function testEveryValueIsClampedAndAnInvalidValueMeansNoCaching(): void
    {
        $low = new LegalKitConfig(-9, -1);
        self::assertSame(0, $low->maxAge);
        self::assertSame(0, $low->sharedMaxAge);

        $high = new LegalKitConfig(99_999_999, 99_999_999);
        self::assertSame(31_536_000, $high->maxAge);
        self::assertSame(31_536_000, $high->sharedMaxAge);

        $inside = new LegalKitConfig(60, 300);
        self::assertSame(60, $inside->maxAge);
        self::assertSame(300, $inside->sharedMaxAge);

        // Fail-safe: anything that is not an integer (an unresolved placeholder, a string, null) caches nothing.
        $invalid = new LegalKitConfig('60', null);
        self::assertSame(0, $invalid->maxAge);
        self::assertSame(0, $invalid->sharedMaxAge);
    }

    public function testConfiguredProviderServesTheConfiguration(): void
    {
        $provider = new ConfiguredLegalKitConfigProvider(60, 300);
        self::assertSame(60, $provider->current()->maxAge);
        self::assertSame(300, $provider->current()->sharedMaxAge);
        self::assertSame(0, (new ConfiguredLegalKitConfigProvider())->current()->maxAge);
    }

    public function testInstanceSettingsProviderOverlaysStoredValuesOnEveryCall(): void
    {
        $settings = new RecordingInstanceSettings();
        $provider = new InstanceSettingsLegalKitConfigProvider($settings, new ConfiguredLegalKitConfigProvider(60, 300));

        self::assertSame(60, $provider->current()->maxAge, 'nothing stored: the configuration applies');
        self::assertSame(300, $provider->current()->sharedMaxAge);

        // A value saved later applies to the next call, with no rebuild (worker mode).
        $settings->values = ['legal_kit.cache_max_age' => 5, 'legal_kit.cache_shared_max_age' => 0];
        self::assertSame(5, $provider->current()->maxAge);
        self::assertSame(0, $provider->current()->sharedMaxAge);

        // Out of range is clamped, a non-integer falls back to the configuration.
        $settings->values = ['legal_kit.cache_max_age' => 99_999_999, 'legal_kit.cache_shared_max_age' => 'long'];
        self::assertSame(31_536_000, $provider->current()->maxAge);
        self::assertSame(300, $provider->current()->sharedMaxAge);
    }

    public function testOnlyRuntimeKeysAreRead(): void
    {
        $settings = new RecordingInstanceSettings(['legal_kit.runtime_settings.source' => 'config']);
        (new InstanceSettingsLegalKitConfigProvider($settings, new ConfiguredLegalKitConfigProvider()))->current();

        $read = $settings->keys;
        sort($read);
        self::assertSame(['legal_kit.cache_max_age', 'legal_kit.cache_shared_max_age'], $read);
        self::assertSame([], $settings->secretKeys);
    }

    public function testAStoreThatCannotBeReadFallsBackAndLogsTheClassOnly(): void
    {
        $logger = new class extends AbstractLogger {
            /** @var list<array{mixed, string|Stringable, array<mixed>}> */
            public array $records = [];

            public function log($level, string|Stringable $message, array $context = []): void
            {
                $this->records[] = [$level, $message, $context];
            }
        };
        $settings = new RecordingInstanceSettings([], new RuntimeException('detail that must not leak'));
        $provider = new InstanceSettingsLegalKitConfigProvider($settings, new ConfiguredLegalKitConfigProvider(60, 300), $logger);

        self::assertSame(60, $provider->current()->maxAge);
        self::assertSame(300, $provider->current()->sharedMaxAge);
        self::assertSame(['exception_class' => RuntimeException::class], $logger->records[0][2]);
        self::assertStringNotContainsString('must not leak', json_encode($logger->records, JSON_THROW_ON_ERROR));

        // No logger: still falls back.
        self::assertSame(60, (new InstanceSettingsLegalKitConfigProvider($settings, new ConfiguredLegalKitConfigProvider(60)))->current()->maxAge);
    }

    public function testDeclaredSettingsAndRuntimeKeys(): void
    {
        self::assertSame(LegalKitSettings::SETTINGS, LegalKitSettings::settings());
        self::assertSame(['cache_max_age', 'cache_shared_max_age'], LegalKitSettings::runtimeKeys());
        self::assertSame([], array_keys(array_filter(LegalKitSettings::settings(), static fn (array $setting): bool => $setting['secret'])), 'the bundle owns no secret');
    }

    public function testSectionDeclaresTheRuntimeFieldsOnly(): void
    {
        $section = new LegalKitRuntimeSettingsSection();
        self::assertSame('legal_kit', $section->getName());
        self::assertSame('NowoLegalKitBundle', $section->getTranslationDomain());
        self::assertSame('settings.legal_kit.label', $section->getLabel());
        self::assertSame('settings.legal_kit.intro', $section->getIntro());
        self::assertSame('tabler:scale', $section->getIcon());

        $fields = array_map(static fn (SettingField $field): string => $field->name, iterator_to_array($section->getFields(), false));
        self::assertSame(LegalKitSettings::runtimeKeys(), $fields);
    }

    public function testExtensionDefaultsToTheConfiguredProvider(): void
    {
        $container = $this->loaded(['public' => ['cache' => ['max_age' => 12, 'shared_max_age' => 34]]]);

        self::assertSame(ConfiguredLegalKitConfigProvider::class, (string) $container->getAlias(LegalKitConfigProviderInterface::class));
        self::assertTrue($container->getAlias(LegalKitConfigProviderInterface::class)->isPublic());
        self::assertSame([12, 34], $container->getDefinition(ConfiguredLegalKitConfigProvider::class)->getArguments());
        self::assertFalse($container->hasDefinition(LegalKitRuntimeSettingsSection::class));
        self::assertFalse($container->hasDefinition(InstanceSettingsLegalKitConfigProvider::class));
    }

    public function testExtensionPassesEnvPlaceholdersThroughUncast(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', []);
        $container->registerExtension(new NowoLegalKitExtension());
        $container->loadFromExtension('nowo_legal_kit', ['public' => ['cache' => ['max_age' => '%env(int:LEGAL_MAX_AGE)%']]]);
        (new MergeExtensionConfigurationPass())->process($container);

        // The env placeholder reaches the provider untouched: the container resolves it at run time (never a 0 from a cast).
        $argument = $container->getDefinition(ConfiguredLegalKitConfigProvider::class)->getArgument(0);
        self::assertIsString($argument);
        self::assertStringContainsString('LEGAL_MAX_AGE', $argument);
    }

    public function testExtensionRegistersTheInstanceSettingsProviderAndSectionOnOptIn(): void
    {
        $container = $this->loaded(['runtime_settings' => ['source' => 'instance_settings']]);

        self::assertSame(InstanceSettingsLegalKitConfigProvider::class, (string) $container->getAlias(LegalKitConfigProviderInterface::class));
        $section = $container->getDefinition(LegalKitRuntimeSettingsSection::class);
        self::assertTrue($section->hasTag(NowoInstanceSettingsBundle::SECTION_TAG));
        self::assertSame(ConfiguredLegalKitConfigProvider::class, (string) $container->getDefinition(InstanceSettingsLegalKitConfigProvider::class)->getArgument(1));
    }

    public function testOptInWithoutInstanceSettingsFailsTheBuild(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', []);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('nowo-tech/instance-settings-bundle is not installed');
        (new NowoLegalKitExtension(NowoLegalKitExtension::COOKIE_CONSENT_CONFIGURATION, 'App\\Missing\\InstanceSettingsInterface'))
            ->load([['runtime_settings' => ['source' => 'instance_settings']]], $container);
    }

    public function testUnknownSourceIsRefused(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        (new Processor())->processConfiguration(new Configuration(), [['runtime_settings' => ['source' => 'database']]]);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function loaded(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', []);
        (new NowoLegalKitExtension())->load([$config], $container);

        return $container;
    }
}
