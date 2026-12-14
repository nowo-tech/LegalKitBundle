<?php

declare(strict_types=1);

namespace Nowo\LegalKitBundle\Settings;

use Nowo\InstanceSettingsBundle\Section\AbstractSettingsSection;
use Nowo\InstanceSettingsBundle\Section\SettingField;
use Symfony\Component\Validator\Constraints\Range;

/**
 * The `legal_kit` Instance Settings section (1.16, REQ-RUNTIME-004): the runtime settings of {@see LegalKitSettings}
 * that may come from the database. Registered only with `runtime_settings.source: instance_settings`. Every field left
 * empty falls back to the bundle configuration ({@see InstanceSettingsLegalKitConfigProvider}). The ranges match the
 * clamps of {@see LegalKitConfig}.
 */
final class LegalKitRuntimeSettingsSection extends AbstractSettingsSection
{
    public const string TRANSLATION_DOMAIN = 'NowoLegalKitBundle';

    /**
     * `legal_kit`.
     */
    public function getName(): string
    {
        return LegalKitSettings::SECTION;
    }

    /**
     * Title key.
     */
    public function getLabel(): string
    {
        return 'settings.legal_kit.label';
    }

    /**
     * `NowoLegalKitBundle`.
     */
    public function getTranslationDomain(): string
    {
        return self::TRANSLATION_DOMAIN;
    }

    /**
     * Intro key.
     */
    public function getIntro(): string
    {
        return 'settings.legal_kit.intro';
    }

    /**
     * UiKit icon.
     */
    public function getIcon(): string
    {
        return 'tabler:scale';
    }

    /**
     * Fields in form order.
     *
     * @return iterable<SettingField>
     */
    public function getFields(): iterable
    {
        yield SettingField::int(LegalKitSettings::CACHE_MAX_AGE, null, 'settings.legal_kit.cache_max_age', constraints: [new Range(min: LegalKitConfig::MIN_SECONDS, max: LegalKitConfig::MAX_SECONDS)]);
        yield SettingField::int(LegalKitSettings::CACHE_SHARED_MAX_AGE, null, 'settings.legal_kit.cache_shared_max_age', constraints: [new Range(min: LegalKitConfig::MIN_SECONDS, max: LegalKitConfig::MAX_SECONDS)]);
    }
}
