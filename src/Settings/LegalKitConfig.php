<?php

declare(strict_types=1);

namespace Nowo\LegalKitBundle\Settings;

use Nowo\LegalKitBundle\Controller\LegalPageController;

use function is_int;
use function max;
use function min;

/**
 * Effective runtime settings of the bundle (1.16, REQ-RUNTIME-004). Immutable; validates every value it gets.
 *
 * Both values are `Cache-Control` lifetimes of the public legal pages in seconds, clamped to
 * {@see self::MIN_SECONDS}..{@see self::MAX_SECONDS}. A value that is not an integer becomes 0 (no caching), the
 * fail-safe answer. Whether shared caches may store a page at all is not decided here: it stays the env-only
 * configuration (`public.cache.shared_max_age > 0`, see {@see LegalPageController}).
 */
final readonly class LegalKitConfig
{
    public const int DEFAULT_MAX_AGE = 0;

    public const int DEFAULT_SHARED_MAX_AGE = 0;

    public const int MIN_SECONDS = 0;

    /** One year. */
    public const int MAX_SECONDS = 31_536_000;

    /** `Cache-Control: max-age` of a public legal page (0 = none). */
    public int $maxAge;

    /** `Cache-Control: s-maxage` of a public legal page while shared caching is allowed (0 = private). */
    public int $sharedMaxAge;

    /**
     * @param mixed $maxAge `public.cache.max_age`
     * @param mixed $sharedMaxAge `public.cache.shared_max_age`
     */
    public function __construct(mixed $maxAge = self::DEFAULT_MAX_AGE, mixed $sharedMaxAge = self::DEFAULT_SHARED_MAX_AGE)
    {
        $this->maxAge       = $this->seconds($maxAge);
        $this->sharedMaxAge = $this->seconds($sharedMaxAge);
    }

    private function seconds(mixed $value): int
    {
        return is_int($value) ? max(self::MIN_SECONDS, min(self::MAX_SECONDS, $value)) : 0;
    }
}
