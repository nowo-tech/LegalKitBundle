<?php

declare(strict_types=1);

namespace Nowo\LegalKitBundle\Settings;

/**
 * Declared settings of the bundle (1.16, REQ-RUNTIME-004 rule 5), the same list as the table in docs/CONFIGURATION.md.
 *
 * - `source: port`: runtime settings served by {@see LegalKitConfigProviderInterface}; they may come from the database
 *   (`env_only` false). `key` is the Instance Settings field name (section {@see self::SECTION}).
 * - `source: config`: env-only settings (`env_only` true): compile-time wiring and security controls, read from the
 *   bundle configuration when the container is built and never from the database.
 *
 * `config` is the `nowo_legal_kit` configuration path. The bundle owns no secret and makes no outbound request.
 */
final class LegalKitSettings
{
    /** Instance Settings section name of the runtime settings (key prefix `legal_kit.`). */
    public const string SECTION = 'legal_kit';

    public const string CACHE_MAX_AGE = 'cache_max_age';

    public const string CACHE_SHARED_MAX_AGE = 'cache_shared_max_age';

    /** {@see self::SETTINGS} `source` of the settings served by {@see LegalKitConfigProviderInterface}. */
    public const string SOURCE_PORT = 'port';

    /** {@see self::SETTINGS} `source` of the env-only settings. */
    public const string SOURCE_CONFIG = 'config';

    /**
     * The env-style settings of the `nowo_legal_kit` configuration: type, default, secret, env_only, source and
     * configuration path.
     *
     * @var array<string, array{type: string, default: bool|int|string|null, secret: bool, env_only: bool, source: string, config: string}>
     */
    public const array SETTINGS = [
        // Runtime settings (REQ-RUNTIME-004): from the bundle configuration or, when the host opts in, the database.
        self::CACHE_MAX_AGE        => ['type' => 'int', 'default' => LegalKitConfig::DEFAULT_MAX_AGE, 'secret' => false, 'env_only' => false, 'source' => self::SOURCE_PORT, 'config' => 'public.cache.max_age'],
        self::CACHE_SHARED_MAX_AGE => ['type' => 'int', 'default' => LegalKitConfig::DEFAULT_SHARED_MAX_AGE, 'secret' => false, 'env_only' => false, 'source' => self::SOURCE_PORT, 'config' => 'public.cache.shared_max_age'],

        // Env-only (rule 6): wiring of the provider.
        'runtime_settings.source' => ['type' => 'string', 'default' => 'config', 'secret' => false, 'env_only' => true, 'source' => self::SOURCE_CONFIG, 'config' => 'runtime_settings.source'],
    ];

    /**
     * Every declared setting.
     *
     * @return array<string, array{type: string, default: bool|int|string|null, secret: bool, env_only: bool, source: string, config: string}>
     */
    public static function settings(): array
    {
        return self::SETTINGS;
    }

    /**
     * Keys (Instance Settings field names) of the settings the port serves.
     *
     * @return list<string>
     */
    public static function runtimeKeys(): array
    {
        $keys = [];
        foreach (self::SETTINGS as $key => $setting) {
            if ($setting['source'] === self::SOURCE_PORT) {
                $keys[] = $key;
            }
        }

        return $keys;
    }
}
