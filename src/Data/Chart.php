<?php

namespace PerfWatch\Laravel\Data;

use Carbon\CarbonImmutable;
use Throwable;

/** Works out a line chart on the server, so that every frontend draws the same one without a chart library. */
final class Chart
{
    public const WIDTH = 640;

    public const HEIGHT = 180;

    private const PADDING = 8;

    /**
     * @param  array<int, mixed>  $trend  From /metrics/{metric}
     * @return array<string, mixed>|null Null when there's nothing to draw
     */
    public static function make(string $metric, array $trend): ?array
    {
        $field = Format::field($metric);
        $points = [];
        foreach (array_values($trend) as $i => $row) {
            $value = is_array($row) ? ($row[$field] ?? null) : null;
            $points[$i] = [is_int($value) || is_float($value) ? $value : null, is_array($row) ? ($row['at'] ?? null) : null];
        }

        $values = array_filter(array_column($points, 0), fn ($v) => $v !== null);
        if ($values === []) {
            return null;
        }

        [$good, $poor] = Format::LIMITS[$metric];
        // The "good" line always shows, so a flat line near zero doesn't look alarming.
        $top = max(max($values), $good) * 1.1;
        $inner = self::HEIGHT - 2 * self::PADDING;
        $y = fn (float|int $v) => round(self::PADDING + $inner * (1 - $v / $top), 1);
        $last = max(count($points) - 1, 1);
        $x = fn (int $i) => round(count($points) === 1 ? self::WIDTH / 2 : self::PADDING + (self::WIDTH - 2 * self::PADDING) * $i / $last, 1);

        // Gaps stay gaps: a stretch without visitors isn't joined up.
        $path = '';
        $dots = [];
        $open = false;
        foreach ($points as $i => [$value]) {
            if ($value === null) {
                $open = false;

                continue;
            }
            $path .= ($open ? 'L' : 'M').$x($i).' '.$y($value).' ';
            $alone = ! $open && ($points[$i + 1][0] ?? null) === null;
            if ($alone) {
                $dots[] = ['x' => $x($i), 'y' => $y($value)];
            }
            $open = true;
        }

        $latest = end($values);

        return [
            'width' => self::WIDTH,
            'height' => self::HEIGHT,
            'path' => trim($path),
            'dots' => $dots,
            'good_y' => $y($good),
            'poor_y' => $poor <= $top ? $y($poor) : null,
            'good_label' => 'Good: up to '.Format::metric($metric, $good),
            'from' => self::day($points[0][1]),
            'to' => self::day($points[count($points) - 1][1]),
            'summary' => strtoupper($metric).' over time. Lowest '.Format::metric($metric, min($values)).', highest '.Format::metric($metric, max($values)).', latest '.Format::metric($metric, $latest).'.',
        ];
    }

    private static function day(mixed $at): string
    {
        try {
            return is_string($at) ? CarbonImmutable::parse($at)->utc()->format('j M') : '';
        } catch (Throwable) {
            return '';
        }
    }
}
