<?php

declare(strict_types=1);

namespace Nowo\LegalKitBundle\Settings;

/**
 * {@see LegalKitConfigProviderInterface} that reads only the bundle configuration (and the `%env()%` values in it):
 * the 1.15 behaviour, and the default unless the host opts in to `runtime_settings.source: instance_settings` or
 * aliases the port to its own provider.
 *
 * The values are fixed for the process (they come from env and YAML), so the provider builds its settings once.
 * Immutable and stateless: worker-safe.
 */
final readonly class ConfiguredLegalKitConfigProvider implements LegalKitConfigProviderInterface
{
    private LegalKitConfig $config;

    /**
     * @param mixed $maxAge `public.cache.max_age` (raw: an `%env(int:…)%` value is resolved by the container)
     * @param mixed $sharedMaxAge `public.cache.shared_max_age`
     */
    public function __construct(
        mixed $maxAge = LegalKitConfig::DEFAULT_MAX_AGE,
        mixed $sharedMaxAge = LegalKitConfig::DEFAULT_SHARED_MAX_AGE,
    ) {
        $this->config = new LegalKitConfig($maxAge, $sharedMaxAge);
    }

    /**
     * The configured settings.
     */
    public function current(): LegalKitConfig
    {
        return $this->config;
    }
}
