<?php

namespace PerfWatch\Laravel;

use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use InvalidArgumentException;
use PerfWatch\Laravel\Http\Response;
use PerfWatch\Laravel\Http\Transport;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Reads one PerfWatch install. Every method throws PerfWatchException when there's nothing to show.
 *
 * $params are the ones in PerfWatch's API guide: range, or from and to; device, page_type, page,
 * country, browser, connection, navigation and release.
 */
final class Client
{
    public const METRICS = ['lcp', 'inp', 'cls', 'fcp', 'ttfb'];

    private ?Transport $resolved = null;

    /**
     * @param  Closure(): Transport  $transport  Made on first use, so a missing setting only matters when figures are asked for
     */
    public function __construct(
        public readonly string $server,
        private readonly Closure $transport,
        private readonly Repository $cache,
        private readonly LoggerInterface $log,
        private readonly int $ttl = 300,
        private readonly int $keep = 86400,
        private readonly int $retryAfter = 30,
    ) {}

    /** What the token can read, and until when. */
    public function status(): Result
    {
        return $this->get('/');
    }

    /** Every site with its headline figures, in one request. */
    public function sites(?string $range = null): Result
    {
        return $this->get('/sites', ['range' => $range]);
    }

    /** @param array<string, scalar|null> $params */
    public function site(int $site, array $params = []): Result
    {
        return $this->get("/sites/{$site}", $params);
    }

    /**
     * One metric over time. Add 'by' to split it, such as by page_type or device.
     *
     * @param  array<string, scalar|null>  $params
     */
    public function metric(int $site, string $metric, array $params = []): Result
    {
        if (! in_array($metric, self::METRICS, true)) {
            throw new InvalidArgumentException('The metric must be one of: '.implode(', ', self::METRICS).'.');
        }

        return $this->get("/sites/{$site}/metrics/{$metric}", $params);
    }

    /** @param array<string, scalar|null> $params page, device */
    public function lab(int $site, array $params = []): Result
    {
        return $this->get("/sites/{$site}/lab", $params);
    }

    /** @param array<string, scalar|null> $params device */
    public function crux(int $site, array $params = []): Result
    {
        return $this->get("/sites/{$site}/crux", $params);
    }

    public function uptime(int $site): Result
    {
        return $this->get("/sites/{$site}/uptime");
    }

    /** @param array<string, scalar|null> $params standard, include_review */
    public function accessibility(int $site, array $params = []): Result
    {
        return $this->get("/sites/{$site}/accessibility", $params);
    }

    /** @param array<string, scalar|null> $params kind */
    public function releases(int $site, array $params = []): Result
    {
        return $this->get("/sites/{$site}/releases", $params);
    }

    public function notices(int $site): Result
    {
        return $this->get("/sites/{$site}/notices");
    }

    /**
     * Needs a token with "Can read conversions".
     *
     * @param  array<string, scalar|null>  $params
     */
    public function conversions(int $site, array $params = []): Result
    {
        return $this->get("/sites/{$site}/conversions", $params);
    }

    /** The months that have a report. From PerfWatch 1.9.1, each has a link to it for people with a PerfWatch login. */
    public function reports(int $site): Result
    {
        return $this->get("/sites/{$site}/reports");
    }

    /** @param string $month Such as 2026-11 */
    public function report(int $site, string $month): Result
    {
        if (preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/', $month) !== 1) {
            throw new InvalidArgumentException('The month must look like 2026-11.');
        }

        return $this->get("/sites/{$site}/reports/{$month}");
    }

    /** @param array<string, scalar|null> $params */
    private function get(string $path, array $params = []): Result
    {
        $query = [];
        foreach ($params as $name => $value) {
            if ($value !== null) {
                $query[$name] = is_bool($value) ? (int) $value : $value;
            }
        }
        ksort($query);

        $transport = $this->resolved ??= ($this->transport)();
        $server = 'perfwatch:'.hash('sha256', $transport->identity());
        $key = $server.':'.hash('sha256', $path.'?'.http_build_query($query));

        $known = $this->known($key);
        if ($known !== null && time() < $known['fetched_at'] + $this->ttl) {
            return $this->result($known);
        }

        // PerfWatch was out of reach or refused the token a moment ago: don't make every page wait for the same answer.
        $pause = $this->cache->get($server.':pause');
        if (is_array($pause) && is_string($pause['code'] ?? null) && is_string($pause['message'] ?? null)) {
            $e = new PerfWatchException($pause['code'], $pause['message'], (int) ($pause['status'] ?? 0));

            return $e->isTemporary() ? $this->fallBack($known, $e) : throw $e;
        }

        try {
            $body = $this->read($transport->get($path, $query));
        } catch (PerfWatchException $e) {
            $this->log->warning('PerfWatch request failed.', [
                'server' => $this->server, 'path' => $path, 'code' => $e->errorCode, 'status' => $e->status,
            ]);

            // These go for every address on the server, not only this one.
            if (in_array($e->errorCode, ['connection_failed', 'rate_limited', 'unavailable', 'redirected', 'ip_not_allowed'], true) || $e->status === 401) {
                $seconds = max(1, min(300, $e->retryAfter ?? $this->retryAfter));
                $this->cache->put($server.':pause', ['code' => $e->errorCode, 'message' => $e->getMessage(), 'status' => $e->status], $seconds);
            }
            if (! $e->isTemporary()) {
                // The token was revoked, or can't read this any more: the old figures must go too.
                $this->cache->forget($key);
                throw $e;
            }

            return $this->fallBack($known, $e);
        }

        $entry = ['data' => $body['data'], 'generated_at' => $body['generated_at'], 'fetched_at' => time()];
        if ($this->ttl > 0 || $this->keep > 0) {
            $this->cache->put($key, $entry, max($this->ttl, $this->keep));
        }

        return $this->result($entry);
    }

    /** @return array{data: array<string, mixed>, generated_at: ?string, fetched_at: int}|null */
    private function known(string $key): ?array
    {
        $entry = $this->cache->get($key);

        return is_array($entry) && is_array($entry['data'] ?? null) && is_int($entry['fetched_at'] ?? null)
            ? ['data' => $entry['data'], 'generated_at' => $entry['generated_at'] ?? null, 'fetched_at' => $entry['fetched_at']]
            : null;
    }

    /** @param array{data: array<string, mixed>, generated_at: ?string, fetched_at: int}|null $known */
    private function fallBack(?array $known, PerfWatchException $e): Result
    {
        if ($known === null || time() >= $known['fetched_at'] + $this->keep) {
            throw $e;
        }

        return $this->result($known, stale: true);
    }

    /** @param array{data: array<string, mixed>, generated_at: ?string, fetched_at: int} $entry */
    private function result(array $entry, bool $stale = false): Result
    {
        try {
            $at = $entry['generated_at'] === null ? null : CarbonImmutable::parse($entry['generated_at']);
        } catch (Throwable) {
            $at = null;
        }

        return new Result($entry['data'], $at, $stale);
    }

    /** @return array{data: array<string, mixed>, generated_at: ?string} */
    private function read(Response $response): array
    {
        $json = is_array($response->json) ? $response->json : [];

        if ($response->status === 200 && is_array($json['data'] ?? null)) {
            $at = $json['meta']['generated_at'] ?? null;

            return ['data' => $json['data'], 'generated_at' => is_string($at) ? $at : null];
        }

        if ($response->status >= 300 && $response->status < 400) {
            throw new PerfWatchException('redirected', 'That address redirects somewhere else, so the token was not sent on. Check the PerfWatch address, including https://.', $response->status);
        }

        $retry = is_string($response->retryAfter) && ctype_digit($response->retryAfter) ? (int) $response->retryAfter : null;
        $code = $json['error']['code'] ?? null;
        $message = $json['error']['message'] ?? null;

        if (is_string($code) && is_string($message)) {
            $fields = $json['error']['fields'] ?? [];

            throw new PerfWatchException($code, $message, $response->status, is_array($fields) ? $fields : [], $retry);
        }

        // Not PerfWatch's own answer: a proxy, a firewall or another website.
        throw match (true) {
            $response->status === 429 => new PerfWatchException('rate_limited', 'Too many requests to PerfWatch.', 429, [], $retry),
            in_array($response->status, [502, 503, 504], true) => new PerfWatchException('unavailable', "PerfWatch isn't available right now.", $response->status, [], $retry),
            $response->status >= 500 => new PerfWatchException('server_error', 'PerfWatch had an error.', $response->status),
            default => new PerfWatchException('unexpected_response', "The answer didn't come from PerfWatch's API. Check the address, and that PerfWatch is up to date.", $response->status),
        };
    }
}
