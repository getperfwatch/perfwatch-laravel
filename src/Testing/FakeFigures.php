<?php

namespace PerfWatch\Laravel\Testing;

/**
 * Made-up figures in the shape of PerfWatch's API, for two sites: 1 is healthy, 2 is slow.
 * The package's own tests check them against PerfWatch's OpenAPI description.
 *
 * @internal
 */
final class FakeFigures
{
    private const BASE = 'https://perfwatch.example.com';

    private const VALUES = [
        1 => ['lcp' => 1840, 'inp' => 120, 'cls' => 0.04, 'fcp' => 1100, 'ttfb' => 420],
        2 => ['lcp' => 4620, 'inp' => 310, 'cls' => 0.31, 'fcp' => 3300, 'ttfb' => 1500],
    ];

    private const LIMITS = ['lcp' => [2500, 4000], 'inp' => [200, 500], 'cls' => [0.1, 0.25], 'fcp' => [1800, 3000], 'ttfb' => [800, 1800]];

    /**
     * @param  array<string, scalar>  $query
     * @return array<string, mixed>|null
     */
    public static function for(string $path, array $query): ?array
    {
        $range = (string) ($query['range'] ?? '7d');

        if ($path === '/') {
            return ['api' => 'v1', 'perfwatch_version' => '1.9.1', 'token' => [
                'name' => 'Test', 'expires_at' => gmdate('c', time() + 86400 * 90), 'rate_limit_per_minute' => 120,
                'all_sites' => false, 'sites' => 2, 'conversions' => true,
            ]];
        }
        if ($path === '/sites') {
            return ['period' => $range, 'range' => $range, 'filters' => (object) [], 'sites' => [self::summary(1), self::summary(2)]];
        }
        if (preg_match('#\A/sites/([12])(?:/(.+))?\z#', $path, $m) !== 1) {
            return null;
        }

        $id = (int) $m[1];
        $part = $m[2] ?? '';
        $site = ['id' => $id, 'name' => self::name($id)];
        $period = ['too_few_views' => false, 'period' => $range, 'range' => $range, 'filters' => (object) array_diff_key($query, ['range' => 1, 'by' => 1, 'dimension' => 1])];

        if (str_starts_with($part, 'metrics/')) {
            return self::metricDetail($site, substr($part, 8), $period, isset($query['by']) ? (string) $query['by'] : null);
        }
        if (preg_match('#\Areports/(\d{4}-\d{2})\z#', $part, $month) === 1) {
            return self::report($site, $month[1]);
        }

        return match ($part) {
            '' => self::overview($id, $period),
            'lab' => ['site' => $site, 'field_period' => '28d', 'pages' => [], 'dashboard_url' => self::link($id, 'lab')],
            'crux' => ['site' => $site, 'api_key_configured' => true, 'rows' => [], 'dashboard_url' => self::link($id, 'crux')],
            'uptime' => [
                'site' => $site, 'enabled' => true, 'url' => self::origin($id).'/', 'certificate' => ['expires' => gmdate('c', time() + 86400 * 60), 'days_left' => 60, 'issuer' => "Let's Encrypt"],
                'state' => 'up', 'since' => self::ago(20), 'last_check' => self::ago(0), 'last_error' => null, 'interval_minutes' => 5,
                'availability_pct' => ['24h' => 100, '7d' => 100, '30d' => 99.98], 'median_response_ms_24h' => 180,
                'outages_30d_total' => 0, 'outages_30d' => [], 'dashboard_url' => self::link($id, 'uptime'),
            ],
            'accessibility' => [
                'site' => $site, 'target' => 'WCAG 2.2 AA', 'dashboard_url' => self::link($id, 'accessibility'), 'note' => 'Automated checks. Guidance, not legal advice.',
                'running_scan' => null, 'scan' => null, 'showing' => 'fails', 'grade' => null, 'score' => null, 'counts' => null, 'coverage' => null,
                'path_to_A' => [], 'all_grades' => null, 'laws' => [], 'questions_left_for_a_person' => null, 'not_on_pages_scanned' => [],
                'failing_criteria' => [], 'issues' => [], 'issues_total' => 0, 'csv_url' => null,
            ],
            'releases' => ['site' => $site, 'markers' => [self::release($id, '2.4.0', 3, 'collecting'), self::release($id, '2.3.0', 17, $id === 1 ? 'better' : 'worse')], 'dashboard_url' => self::link($id, 'releases')],
            'notices' => ['site' => $site, 'notices' => self::notices($id), 'dashboard_url' => self::link($id)],
            'conversions' => $period + [
                'site' => $site, 'enabled' => true, 'visits' => 5000, 'converted_visits' => 150, 'conversion_rate_pct' => 3,
                'values' => [['currency' => 'GBP', 'value' => 7450.5, 'conversions' => 150]], 'names' => [['name' => 'purchase', 'count' => 150]],
                'dashboard_url' => self::link($id, 'conversions'),
            ],
            'reports' => ['site' => $site, 'months' => [
                ['month' => '2026-11', 'label' => 'November 2026', 'dashboard_url' => self::reportLink($id, '2026-11')],
                ['month' => '2026-10', 'label' => 'October 2026', 'dashboard_url' => self::reportLink($id, '2026-10')],
            ]],
            default => null,
        };
    }

    /** @return array<string, mixed> */
    private static function summary(int $id): array
    {
        return [
            'id' => $id, 'name' => self::name($id), 'origin' => self::origin($id), 'views' => 12500 * $id,
            'cwv_assessment' => $id === 1 ? 'passed' : 'failed',
            'metrics' => ['lcp' => self::metric($id, 'lcp'), 'inp' => self::metric($id, 'inp'), 'cls' => self::metric($id, 'cls')],
            'open_notices' => count(self::notices($id)), 'dashboard_url' => self::link($id),
        ] + self::health($id);
    }

    /**
     * @param  array<string, mixed>  $period
     * @return array<string, mixed>
     */
    private static function overview(int $id, array $period): array
    {
        return $period + [
            'site' => ['id' => $id, 'name' => self::name($id), 'origin' => self::origin($id)],
            'views' => 12500 * $id, 'estimated_views' => null, 'pages' => 340, 'cwv_assessment' => $id === 1 ? 'passed' : 'failed',
            'metrics' => array_combine(array_keys(self::LIMITS), array_map(fn ($m) => self::metric($id, $m), array_keys(self::LIMITS))),
            'targets' => [],
            'insights' => $id === 1 ? [] : [['level' => 'warning', 'title' => 'Product pages load slowly on mobile', 'detail' => 'LCP is 5.10 s there.', 'metric' => 'lcp']],
            'open_notices' => self::notices($id), 'dashboard_url' => self::link($id),
        ] + self::health($id);
    }

    /** @return array<string, mixed> */
    private static function health(int $id): array
    {
        return [
            'lab' => ['mobile_score' => $id === 1 ? 92 : 41, 'desktop_score' => $id === 1 ? 99 : 68, 'pages' => 5, 'last_run' => self::ago(0)],
            'uptime' => ['state' => 'up', 'since' => self::ago(20), 'availability_30d_pct' => 99.98],
            'accessibility' => $id === 1 ? ['grade' => 'B', 'score' => 88.5, 'standard' => 'WCAG 2.2 AA', 'failing_criteria' => 2, 'scanned_at' => self::ago(2)] : null,
        ];
    }

    /** @return array<string, mixed> */
    private static function metric(int $id, string $metric): array
    {
        $value = self::VALUES[$id][$metric];
        $unit = $metric === 'cls' ? '' : '_ms';

        return [
            "{$metric}_p75{$unit}" => $value, 'samples' => 12000 * $id, 'good_pct' => $id === 1 ? 86.5 : 38,
            'poor_pct' => $id === 1 ? 3.5 : 31, 'change_pct' => $id === 1 ? -4.2 : 12.5,
            "{$metric}_previous_p75{$unit}" => $metric === 'cls' ? 0.05 : $value + 80,
        ] + ['rating' => self::rating($metric, $value)];
    }

    private static function rating(string $metric, int|float $value): string
    {
        [$good, $poor] = self::LIMITS[$metric];

        return $value <= $good ? 'good' : ($value <= $poor ? 'needs_improvement' : 'poor');
    }

    /**
     * @param  array{id: int, name: string}  $site
     * @param  array<string, mixed>  $period
     * @return array<string, mixed>|null
     */
    private static function metricDetail(array $site, string $metric, array $period, ?string $by): ?array
    {
        if (! isset(self::LIMITS[$metric])) {
            return null;
        }
        $field = $metric === 'cls' ? 'cls_p75' : "{$metric}_p75_ms";
        $base = self::VALUES[$site['id']][$metric];
        $figures = fn (float $times) => [
            $field => $metric === 'cls' ? round($base * $times, 3) : (int) round($base * $times),
            'rating' => self::rating($metric, $base * $times), 'samples' => 400, 'good_pct' => 80, 'poor_pct' => 5,
        ];

        $trend = [];
        foreach ([1.05, 0.98, 1.1, 1.02, 0.95, 1.0, 0.97] as $i => $times) {
            $trend[] = ['at' => gmdate('Y-m-d\T00:00:00+00:00', time() - 86400 * (6 - $i)), 'views' => 420] + $figures($times);
        }

        return $period + [
            'site' => $site, 'metric' => $metric, 'summary' => self::metric($site['id'], $metric), 'trend' => $trend,
            'breakdown' => $by === null ? null : ['by' => $by, 'dimension' => null, 'rows_left_out' => 1, 'rows' => [
                ['value' => 'Product page', 'views' => 4200, 'dashboard_url' => self::link($site['id'])] + $figures(1.1),
                ['value' => 'Home page', 'views' => 2100, 'dashboard_url' => self::link($site['id'])] + $figures(0.8),
            ]],
            'dashboard_url' => self::link($site['id']),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function notices(int $id): array
    {
        return $id === 1 ? [] : [[
            'kind' => 'budget', 'level' => 'warning', 'title' => 'The basket page is over its lab budget',
            'detail' => 'LCP 4.1 s, limit 2.5 s.', 'since' => self::ago(1), 'url' => self::link($id, 'lab'),
        ]];
    }

    /** @return array<string, mixed> */
    private static function release(int $id, string $name, int $days, string $verdict): array
    {
        return [
            'id' => $days, 'kind' => 'release', 'release' => $name, 'note' => null, 'at' => self::ago($days), 'verdict' => $verdict,
            'page_views_deleted' => false, 'metrics' => null, 'page_types_flagged' => 0, 'window_closed' => $verdict !== 'collecting',
            'signed_off_at' => null, 'dashboard_url' => self::link($id, 'releases'),
        ];
    }

    /**
     * @param  array{id: int, name: string}  $site
     * @return array<string, mixed>
     */
    private static function report(array $site, string $month): array
    {
        return [
            'site' => $site, 'month' => $month, 'month_label' => gmdate('F Y', (int) strtotime($month.'-01 UTC')), 'highlights' => ['LCP got 4% faster.'],
            'core_web_vitals_mobile' => ['metrics' => ['lcp' => 'good', 'inp' => 'good', 'cls' => 'good'],
                'cwv_assessment' => 'passed', 'device' => 'mobile', 'passed' => true, 'known' => true],
            'page_views' => 50000, 'page_views_month_before' => 48000, 'page_views_by_device' => ['mobile' => 32000, 'desktop' => 18000],
            'metrics' => (object) [], 'busiest_pages' => [], 'releases' => [], 'staging_checks' => ['total' => 0, 'passed' => 0, 'failed' => 0],
            'accessibility' => null, 'lab_budgets_missed' => 0, 'top_lab_fixes' => [], 'uptime' => null, 'dashboard_url' => self::reportLink($site['id'], $month),
        ];
    }

    private static function name(int $id): string
    {
        return $id === 1 ? 'Acme Shop' : 'Globex Store';
    }

    private static function origin(int $id): string
    {
        return $id === 1 ? 'https://acme.example' : 'https://globex.example';
    }

    private static function link(int $id, string $page = ''): string
    {
        return rtrim(self::BASE."/sites/{$id}/{$page}", '/');
    }

    private static function reportLink(int $id, string $month): string
    {
        return self::BASE."/sites/{$id}-".str_replace(' ', '-', strtolower(self::name($id)))."/report?month={$month}";
    }

    private static function ago(int $days): string
    {
        return gmdate('c', time() - 86400 * $days);
    }
}
