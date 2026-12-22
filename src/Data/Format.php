<?php

namespace PerfWatch\Laravel\Data;

use Carbon\CarbonImmutable;
use Throwable;

/** Turns figures into words. All text is plain: whoever draws it escapes it. */
final class Format
{
    public const METRIC_NAMES = [
        'lcp' => 'Largest Contentful Paint',
        'inp' => 'Interaction to Next Paint',
        'cls' => 'Cumulative Layout Shift',
        'fcp' => 'First Contentful Paint',
        'ttfb' => 'Time to First Byte',
    ];

    /** Good up to the first, poor above the second. */
    public const LIMITS = [
        'lcp' => [2500, 4000],
        'inp' => [200, 500],
        'cls' => [0.1, 0.25],
        'fcp' => [1800, 3000],
        'ttfb' => [800, 1800],
    ];

    private const RATINGS = ['good' => 'Good', 'needs_improvement' => 'Needs improvement', 'poor' => 'Poor', 'no_data' => 'No data'];

    private const ASSESSMENTS = ['passed' => 'Passed', 'failed' => 'Failed', 'not_enough_data' => 'Not enough data'];

    /** The API names each metric's field after its unit: lcp_p75_ms, but cls_p75. */
    public static function field(string $metric): string
    {
        return $metric === 'cls' ? 'cls_p75' : "{$metric}_p75_ms";
    }

    public static function metric(string $metric, mixed $value): string
    {
        if (! is_int($value) && ! is_float($value)) {
            return '–';
        }
        if ($metric === 'cls') {
            return number_format($value, 2);
        }

        return $value >= 1000 ? number_format($value / 1000, 2).' s' : number_format($value).' ms';
    }

    public static function number(mixed $value): string
    {
        return is_int($value) || is_float($value) ? number_format($value) : '–';
    }

    public static function percent(mixed $value): string
    {
        return is_int($value) || is_float($value) ? rtrim(rtrim(number_format($value, 2), '0'), '.').'%' : '–';
    }

    /** One of the known ratings, so it's safe in a class name. */
    public static function rating(mixed $value): string
    {
        return is_string($value) && isset(self::RATINGS[$value]) ? $value : 'no_data';
    }

    public static function ratingLabel(mixed $value): string
    {
        return self::RATINGS[self::rating($value)];
    }

    public static function assessment(mixed $value): string
    {
        return is_string($value) && isset(self::ASSESSMENTS[$value]) ? $value : 'not_enough_data';
    }

    public static function assessmentLabel(mixed $value): string
    {
        return self::ASSESSMENTS[self::assessment($value)];
    }

    public static function text(mixed $value, string $default = ''): string
    {
        return is_scalar($value) ? (string) $value : $default;
    }

    public static function time(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }
        try {
            return CarbonImmutable::parse($value)->utc()->format('j M Y, H:i').' UTC';
        } catch (Throwable) {
            return null;
        }
    }

    /** Only web addresses become links: anything else, such as javascript:, is dropped. */
    public static function link(mixed $value): ?string
    {
        return is_string($value) && preg_match('#\Ahttps?://[^\s\x00-\x1f"\'<>\\\\]+\z#i', $value) === 1 ? $value : null;
    }
}
