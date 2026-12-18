<?php

declare(strict_types=1);

namespace Ibochkarev\Msp3DeliverySkeleton\Service;

/**
 * Normalization of scalar values shared by API response and webhook parsing.
 */
final class ScalarValue
{
    public static function stringOrNull(mixed $value): ?string
    {
        return is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }

    /**
     * Returns the URL only for http/https, otherwise null.
     */
    public static function httpUrl(mixed $value): ?string
    {
        $url = self::stringOrNull($value);
        if ($url === null) {
            return null;
        }
        $scheme = parse_url($url, PHP_URL_SCHEME);

        return in_array($scheme, ['http', 'https'], true) ? $url : null;
    }
}
