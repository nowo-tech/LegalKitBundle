<?php

declare(strict_types=1);

namespace Nowo\LegalKitBundle\Tests\Support;

use Nowo\LegalKitBundle\Settings\LegalKitConfig;
use Nowo\LegalKitBundle\Settings\LegalKitConfigProviderInterface;

/**
 * Port that a test changes between requests of one booted kernel, like a database value saved by an admin while a
 * FrankenPHP worker keeps the container (pseudo-option `mutable_settings` of {@see TestKernel}).
 */
final class MutableLegalKitConfigProvider implements LegalKitConfigProviderInterface
{
    public int $calls = 0;

    public function __construct(public LegalKitConfig $config = new LegalKitConfig())
    {
    }

    public function current(): LegalKitConfig
    {
        ++$this->calls;

        return $this->config;
    }
}
