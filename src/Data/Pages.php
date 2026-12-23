<?php

namespace PerfWatch\Laravel\Data;

use Closure;
use PerfWatch\Laravel\Access;
use PerfWatch\Laravel\Client;
use PerfWatch\Laravel\PerfWatchException;
use PerfWatch\Laravel\PerfWatchManager;
use PerfWatch\Laravel\Result;

/**
 * Everything the pages show, as plain arrays. Blade, Livewire, Inertia and Filament all draw these,
 * so access, wording and rounding are the same in each. Nothing here holds the token.
 */
final class Pages
{
    public const RANGES = ['24h' => 'Last 24 hours', '7d' => 'Last 7 days', '28d' => 'Last 28 days', '90d' => 'Last 90 days'];

    public const DEVICES = ['' => 'All devices', 'mobile' => 'Mobile', 'desktop' => 'Desktop', 'tablet' => 'Tablet'];

    public function __construct(private readonly PerfWatchManager $perfwatch, private readonly Access $access) {}

    public static function range(mixed $range): string
    {
        $default = config('perfwatch.range');

        return match (true) {
            is_string($range) && isset(self::RANGES[$range]) => $range,
            is_string($default) && isset(self::RANGES[$default]) => $default,
            default => '28d',
        };
    }

    public static function device(mixed $device): string
    {
        return is_string($device) && isset(self::DEVICES[$device]) ? $device : '';
    }

    public static function metric(mixed $metric): string
    {
        return in_array($metric, Client::METRICS, true) ? $metric : 'lcp';
    }

    /**
     * @param  Closure(string, int): ?string  $url  The address of a site's page, or null for no link
     * @param  string|null  $server  One server, or null for all of them
     * @return array<string, mixed>|null Null when this user can't see PerfWatch
     */
    public function sites(mixed $range, Closure $url, ?string $server = null): ?array
    {
        if (! $this->access->allowed()) {
            return null;
        }

        $range = self::range($range);
        $servers = [];
        foreach ($server === null ? $this->perfwatch->serverNames() : [$server] as $name) {
            $servers[] = $this->group($name, $range, $url);
        }

        return ['range' => $range, 'ranges' => self::options(self::RANGES), 'servers' => $servers];
    }

    /**
     * One site's headline figures. Uses the same request as the list of sites.
     *
     * @return array<string, mixed>|null Null when there's no such site or this user can't see it
     */
    public function summary(string $server, int $site, mixed $range, Closure $url): ?array
    {
        if (! $this->perfwatch->hasServer($server) || ! $this->access->allowsSite($site, $server)) {
            return null;
        }

        $group = $this->group($server, self::range($range), $url, $site);
        if ($group['error'] === null && $group['sites'] === []) {
            return null;
        }

        return ['site' => $group['sites'][0] ?? null, 'error' => $group['error'], 'stale' => $group['stale'], 'updated' => $group['updated']];
    }

    /**
     * One site in full.
     *
     * @return array<string, mixed>|null Null when there's no such site or this user can't see it: the two look the same on purpose
     */
    public function site(string $server, int $site, mixed $range = null, mixed $metric = null, mixed $device = null): ?array
    {
        if (! $this->perfwatch->hasServer($server) || ! $this->access->allowsSite($site, $server)) {
            return null;
        }

        $range = self::range($range);
        $metric = self::metric($metric);
        $device = self::device($device);
        $params = ['range' => $range, 'device' => $device ?: null];

        $page = [
            'server' => $server,
            'id' => $site,
            'range' => $range,
            'ranges' => self::options(self::RANGES),
            'device' => $device,
            'devices' => self::options(self::DEVICES),
            'metric' => $metric,
            'name' => null, 'origin' => '', 'views' => '–', 'too_few_views' => false,
            'assessment' => 'not_enough_data', 'assessment_label' => Format::assessmentLabel(null),
            'metrics' => [], 'health' => self::health([]), 'insights' => [], 'notices' => [],
            'dashboard_url' => null, 'detail' => null, 'releases' => null, 'reports' => null,
            'error' => null, 'stale' => false, 'updated' => null,
        ];

        try {
            $client = $this->perfwatch->server($server);
            $overview = $client->site($site, $params);
        } catch (PerfWatchException $e) {
            return $e->errorCode === 'not_found' ? null : ['error' => self::error($e)] + $page;
        }

        $detail = $this->part(fn () => $client->metric($site, $metric, $params + ['by' => 'page_type']));
        $releases = $this->part(fn () => $client->releases($site));
        $reports = $this->part(fn () => $client->reports($site));

        return [
            'name' => Format::text($overview->get('site.name')),
            'origin' => Format::text($overview->get('site.origin')),
            'views' => Format::number($overview['views']),
            'too_few_views' => $overview['too_few_views'] === true,
            'assessment' => Format::assessment($overview['cwv_assessment']),
            'assessment_label' => Format::assessmentLabel($overview['cwv_assessment']),
            'metrics' => self::metrics($overview['metrics'], Client::METRICS),
            'health' => self::health($overview->data),
            'insights' => self::messages($overview['insights']),
            'notices' => self::messages($overview['open_notices']),
            'dashboard_url' => Format::link($overview['dashboard_url']),
            'detail' => $detail instanceof Result ? self::detail($metric, $detail) : ['error' => $detail],
            'releases' => $releases instanceof Result ? self::releases($releases) : ['error' => $releases],
            'reports' => $reports instanceof Result ? self::reports($reports) : ['error' => $reports],
            'stale' => $overview->stale || ($detail instanceof Result && $detail->stale) || ($releases instanceof Result && $releases->stale) || ($reports instanceof Result && $reports->stale),
            'updated' => Format::time($overview->generatedAt?->toIso8601String()),
        ] + $page;
    }

    /** @return array<string, mixed> */
    private function group(string $server, string $range, Closure $url, ?int $only = null): array
    {
        $group = [
            'name' => $server, 'label' => $this->perfwatch->serverLabel($server),
            'sites' => [], 'error' => null, 'stale' => false, 'updated' => null,
        ];

        try {
            $result = $this->perfwatch->server($server)->sites($range);
        } catch (PerfWatchException $e) {
            return ['error' => self::error($e)] + $group;
        }

        foreach (self::rows($result['sites']) as $site) {
            $id = $site['id'] ?? null;
            if (! is_int($id) || ($only !== null && $id !== $only) || ! $this->access->allowsSite($id, $server)) {
                continue;
            }
            $group['sites'][] = [
                'id' => $id,
                'name' => Format::text($site['name'] ?? null),
                'origin' => Format::text($site['origin'] ?? null),
                'url' => $url($server, $id),
                'views' => Format::number($site['views'] ?? null),
                'assessment' => Format::assessment($site['cwv_assessment'] ?? null),
                'assessment_label' => Format::assessmentLabel($site['cwv_assessment'] ?? null),
                'metrics' => self::metrics($site['metrics'] ?? null, ['lcp', 'inp', 'cls']),
                'health' => self::health($site),
                'notices' => is_int($site['open_notices'] ?? null) ? $site['open_notices'] : 0,
                'dashboard_url' => Format::link($site['dashboard_url'] ?? null),
            ];
        }

        return ['stale' => $result->stale, 'updated' => Format::time($result->generatedAt?->toIso8601String())] + $group;
    }

    /**
     * A part of the page that can fail without taking the rest with it.
     *
     * @param  Closure(): Result  $read
     * @return Result|array{code: string, message: string}
     */
    private function part(Closure $read): Result|array
    {
        try {
            return $read();
        } catch (PerfWatchException $e) {
            return self::error($e);
        }
    }

    /**
     * Visitors to the page get a plain sentence. The exact reason is in the log and `php artisan perfwatch:check`.
     *
     * @return array{code: string, message: string}
     */
    private static function error(PerfWatchException $e): array
    {
        return ['code' => $e->errorCode, 'message' => match (true) {
            $e->errorCode === 'not_configured' => "PerfWatch isn't set up yet.",
            $e->isTemporary() => "PerfWatch can't be reached right now. Try again in a few minutes.",
            $e->status === 401, $e->status === 403 => "This app isn't allowed to read these figures from PerfWatch.",
            default => "These figures couldn't be read from PerfWatch.",
        }];
    }

    /**
     * @param  list<string>  $names
     * @return list<array<string, mixed>>
     */
    private static function metrics(mixed $metrics, array $names): array
    {
        $out = [];
        foreach ($names as $name) {
            $m = is_array($metrics) && is_array($metrics[$name] ?? null) ? $metrics[$name] : [];
            $change = $m['change_pct'] ?? null;
            $hasChange = is_int($change) || is_float($change);
            $out[] = [
                'key' => $name,
                'short' => strtoupper($name),
                'name' => Format::METRIC_NAMES[$name],
                'value' => Format::metric($name, $m[Format::field($name)] ?? null),
                'rating' => Format::rating($m['rating'] ?? null),
                'rating_label' => Format::ratingLabel($m['rating'] ?? null),
                // Above zero is slower, so worse. Said in words: a bare +4% is easy to read the wrong way round.
                'change' => match (true) {
                    ! $hasChange => null,
                    round($change, 1) == 0 => 'No change',
                    default => Format::percent(round(abs($change), 1)).($change > 0 ? ' worse than before' : ' better than before'),
                },
                'trend' => $hasChange && round($change, 1) != 0 ? ($change > 0 ? 'worse' : 'better') : null,
            ];
        }

        return $out;
    }

    /**
     * Lab, uptime and accessibility, each null when PerfWatch doesn't check it.
     *
     * @param  array<string, mixed>  $site
     * @return array<string, mixed>
     */
    private static function health(array $site): array
    {
        $lab = is_array($site['lab'] ?? null) ? $site['lab'] : null;
        $uptime = is_array($site['uptime'] ?? null) ? $site['uptime'] : null;
        $a11y = is_array($site['accessibility'] ?? null) ? $site['accessibility'] : null;
        $state = $uptime['state'] ?? null;
        $grade = $a11y['grade'] ?? null;

        return [
            'lab' => $lab === null ? null : [
                'mobile' => Format::number($lab['mobile_score'] ?? null),
                'desktop' => Format::number($lab['desktop_score'] ?? null),
            ],
            'uptime' => $uptime === null ? null : [
                'state' => in_array($state, ['up', 'down'], true) ? $state : 'unknown',
                'label' => match ($state) {
                    'up' => 'Up', 'down' => 'Down', default => 'Not checked yet'
                },
                'availability' => Format::percent($uptime['availability_30d_pct'] ?? null),
            ],
            'accessibility' => $a11y === null ? null : [
                'grade' => is_string($grade) && preg_match('/\A[A-F]\z/', $grade) ? $grade : '–',
                'standard' => Format::text($a11y['standard'] ?? null),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private static function detail(string $metric, Result $result): array
    {
        $rows = [];
        foreach (self::rows($result->get('breakdown.rows')) as $row) {
            $rows[] = [
                'label' => Format::text($row['value'] ?? null) ?: '(not set)',
                'views' => Format::number($row['views'] ?? null),
                'value' => Format::metric($metric, $row[Format::field($metric)] ?? null),
                'rating' => Format::rating($row['rating'] ?? null),
                'rating_label' => Format::ratingLabel($row['rating'] ?? null),
            ];
        }
        $left = $result->get('breakdown.rows_left_out');

        return [
            'error' => null,
            'chart' => Chart::make($metric, self::rows($result['trend'])),
            'rows' => $rows,
            'rows_left_out' => is_int($left) ? $left : 0,
        ];
    }

    /** @return array<string, mixed> */
    private static function releases(Result $result): array
    {
        $rows = [];
        foreach (array_slice(self::rows($result['markers']), 0, 10) as $row) {
            $verdict = $row['verdict'] ?? null;
            $rows[] = [
                'name' => Format::text($row['release'] ?? null) ?: Format::text($row['note'] ?? null),
                'at' => Format::time($row['at'] ?? null),
                'verdict' => in_array($verdict, ['better', 'worse', 'same', 'collecting'], true) ? $verdict : 'unknown',
                'verdict_label' => match ($verdict) {
                    'better' => 'Faster', 'worse' => 'Slower', 'same' => 'No real change',
                    'collecting' => 'Collecting visits', default => 'Not known'
                },
            ];
        }

        return ['error' => null, 'rows' => $rows];
    }

    /**
     * Links to the last year of monthly reports, newest first. PerfWatch before 1.9.1 gives no links, so there are no rows.
     *
     * @return array<string, mixed>
     */
    private static function reports(Result $result): array
    {
        $rows = [];
        foreach (self::rows($result['months']) as $row) {
            $url = Format::link($row['dashboard_url'] ?? null);
            $label = Format::text($row['label'] ?? null) ?: Format::text($row['month'] ?? null);
            if ($url !== null && $label !== '') {
                $rows[] = ['label' => $label, 'url' => $url];
            }
        }

        return ['error' => null, 'rows' => array_slice($rows, 0, 12)];
    }

    /** @return list<array<string, mixed>> */
    private static function messages(mixed $items): array
    {
        $out = [];
        foreach (self::rows($items) as $item) {
            $out[] = [
                'title' => Format::text($item['title'] ?? null),
                'detail' => Format::text($item['detail'] ?? null) ?: null,
                'since' => Format::time($item['since'] ?? null),
            ];
        }

        return $out;
    }

    /** @return list<array<string, mixed>> */
    private static function rows(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }

    /**
     * @param  array<string, string>  $choices
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $choices): array
    {
        return array_map(fn ($value, $label) => ['value' => (string) $value, 'label' => $label], array_keys($choices), $choices);
    }
}
