<?php

declare(strict_types=1);

namespace Nowo\LegalKitBundle\Settings;

/**
 * Source of the env-style runtime settings of the bundle (1.16, REQ-RUNTIME-004): the `Cache-Control` lifetimes of the
 * public legal pages. The full list, env-only settings included, is {@see LegalKitSettings::SETTINGS}.
 *
 * The public page controller asks the port on every page view, never once when the container is built, so a value
 * changed in the database applies to the next request without a cache clear or a worker restart. The returned
 * {@see LegalKitConfig} clamps every number itself, and the controller only lets the shared lifetime apply while the
 * configuration allows shared caching: an implementation is never trusted.
 *
 * Default implementations: {@see ConfiguredLegalKitConfigProvider} (bundle configuration and env, the 1.15 behaviour)
 * and, when the host sets `runtime_settings.source: instance_settings`, {@see InstanceSettingsLegalKitConfigProvider}
 * (the `legal_kit` Instance Settings section over the bundle configuration). A host serves the settings from its own
 * store by aliasing this interface to its service. An implementation must be worker-safe: do not memoize across
 * requests, or reset the memo with `kernel.reset`.
 */
interface LegalKitConfigProviderInterface
{
    /**
     * Effective settings for a page view happening now.
     */
    public function current(): LegalKitConfig;
}
