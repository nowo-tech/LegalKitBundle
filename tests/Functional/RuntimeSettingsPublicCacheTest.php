<?php

declare(strict_types=1);

namespace Nowo\LegalKitBundle\Tests\Functional;

use Nowo\LegalKitBundle\Settings\LegalKitConfig;
use Nowo\LegalKitBundle\Tests\Support\KernelTestCase;
use Nowo\LegalKitBundle\Tests\Support\MutableLegalKitConfigProvider;

/**
 * REQ-RUNTIME-004 (1.16): the public page asks the settings port on every view, in one booted kernel (FrankenPHP
 * worker mode, no container rebuild), and a value from the port can never turn shared caching on.
 */
final class RuntimeSettingsPublicCacheTest extends KernelTestCase
{
    public function testAChangedValueAppliesToTheNextRequestWithoutARebuild(): void
    {
        $kernel   = $this->bootKernel(['public' => ['cache' => ['max_age' => 60, 'shared_max_age' => 300]]], ['mutable_settings']);
        $client   = $this->client($kernel);
        $provider = $kernel->getContainer()->get(MutableLegalKitConfigProvider::class);
        self::assertInstanceOf(MutableLegalKitConfigProvider::class, $provider);

        $provider->config = new LegalKitConfig(120, 600);
        $client->request('GET', '/legal/notice');
        $cacheControl = (string) $client->getResponse()->headers->get('Cache-Control');
        self::assertStringContainsString('public', $cacheControl);
        self::assertStringContainsString('s-maxage=600', $cacheControl);
        self::assertStringContainsString('max-age=120', $cacheControl);

        // Saved again (e.g. by an admin): the same container serves the new value on the next request.
        $provider->config = new LegalKitConfig(30, 0);
        $client->request('GET', '/legal/notice');
        $cacheControl = (string) $client->getResponse()->headers->get('Cache-Control');
        self::assertStringContainsString('private', $cacheControl, 'a stored 0 switches shared caching off');
        self::assertStringNotContainsString('s-maxage', $cacheControl);
        self::assertStringContainsString('max-age=30', $cacheControl);
        self::assertSame(2, $provider->calls);
    }

    public function testThePortNeverTurnsSharedCachingOn(): void
    {
        // Configured private (shared_max_age 0, the default): the switch is env-only.
        $kernel   = $this->bootKernel([], ['mutable_settings']);
        $client   = $this->client($kernel);
        $provider = $kernel->getContainer()->get(MutableLegalKitConfigProvider::class);
        self::assertInstanceOf(MutableLegalKitConfigProvider::class, $provider);
        $provider->config = new LegalKitConfig(60, 600);

        $client->request('GET', '/legal/notice');
        $cacheControl = (string) $client->getResponse()->headers->get('Cache-Control');
        self::assertStringContainsString('private', $cacheControl);
        self::assertStringNotContainsString('s-maxage', $cacheControl);
        self::assertStringNotContainsString('max-age=60', $cacheControl, 'configured max_age 0: a stored value cannot add max-age');
        self::assertStringContainsString('max-age=0', $cacheControl);
    }

    public function testThePortNeverTurnsMaxAgeOn(): void
    {
        // Configured max_age 0 (the default): a stored value cannot add a browser max-age.
        $kernel   = $this->bootKernel([], ['mutable_settings']);
        $client   = $this->client($kernel);
        $provider = $kernel->getContainer()->get(MutableLegalKitConfigProvider::class);
        self::assertInstanceOf(MutableLegalKitConfigProvider::class, $provider);
        $provider->config = new LegalKitConfig(31_536_000, 0);

        $client->request('GET', '/legal/notice');
        $cacheControl = (string) $client->getResponse()->headers->get('Cache-Control');
        self::assertStringContainsString('private', $cacheControl);
        // Symfony's own revalidating default, never the stored one-year lifetime.
        self::assertStringContainsString('max-age=0', $cacheControl);
        self::assertStringNotContainsString('max-age=31536000', $cacheControl);
    }

    public function testThePortCanShortenOrZeroMaxAge(): void
    {
        $kernel   = $this->bootKernel(['public' => ['cache' => ['max_age' => 600]]], ['mutable_settings']);
        $client   = $this->client($kernel);
        $provider = $kernel->getContainer()->get(MutableLegalKitConfigProvider::class);
        self::assertInstanceOf(MutableLegalKitConfigProvider::class, $provider);

        $provider->config = new LegalKitConfig(30, 0);
        $client->request('GET', '/legal/notice');
        self::assertStringContainsString('max-age=30', (string) $client->getResponse()->headers->get('Cache-Control'));

        $provider->config = new LegalKitConfig(0, 0);
        $client->request('GET', '/legal/notice');
        self::assertStringContainsString('max-age=0', (string) $client->getResponse()->headers->get('Cache-Control'));
    }
}
