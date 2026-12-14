<?php

declare(strict_types=1);

namespace Nowo\LegalKitBundle\Settings;

use Nowo\InstanceSettingsBundle\Settings\InstanceSettingsInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * {@see LegalKitConfigProviderInterface} over the `legal_kit` Instance Settings section
 * ({@see LegalKitRuntimeSettingsSection}); every field left empty falls back to the bundle configuration
 * ({@see ConfiguredLegalKitConfigProvider}). Selected with `runtime_settings.source: instance_settings`.
 *
 * Only the runtime keys of {@see LegalKitSettings::runtimeKeys()} are read: an env-only setting is never taken from the
 * database. Every value goes through the checks of {@see LegalKitConfig}.
 *
 * Reads the store on every call and keeps nothing (Instance Settings memoizes per request and clears its memo when a
 * section is saved), so a saved value applies to the next page view, in FPM and in worker mode. A store that cannot be
 * read never breaks a legal page: the bundle configuration applies and a warning without any value is logged.
 */
final readonly class InstanceSettingsLegalKitConfigProvider implements LegalKitConfigProviderInterface
{
    /**
     * @param InstanceSettingsInterface $settings Instance Settings (the `legal_kit` section)
     * @param LegalKitConfigProviderInterface $fallback bundle configuration ({@see ConfiguredLegalKitConfigProvider})
     * @param LoggerInterface|null $logger warnings without any stored value
     */
    public function __construct(
        private InstanceSettingsInterface $settings,
        private LegalKitConfigProviderInterface $fallback,
        private ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * Stored values over the bundle configuration.
     */
    public function current(): LegalKitConfig
    {
        $fallback = $this->fallback->current();

        try {
            return new LegalKitConfig(
                $this->settings->getInt($this->key(LegalKitSettings::CACHE_MAX_AGE)) ?? $fallback->maxAge,
                $this->settings->getInt($this->key(LegalKitSettings::CACHE_SHARED_MAX_AGE)) ?? $fallback->sharedMaxAge,
            );
        } catch (Throwable $e) {
            // The exception class only: a store error message is not needed and could quote a value.
            $this->logger?->warning('Legal Kit settings could not be read from the instance settings ({exception_class}); using the bundle configuration.', ['exception_class' => $e::class]);

            return $fallback;
        }
    }

    private function key(string $field): string
    {
        return LegalKitSettings::SECTION . '.' . $field;
    }
}
