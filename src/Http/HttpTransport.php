<?php

namespace PerfWatch\Laravel\Http;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use PerfWatch\Laravel\PerfWatchException;
use SensitiveParameter;
use SensitiveParameterValue;
use Throwable;

final class HttpTransport implements Transport
{
    private const MAX_BYTES = 10 * 1024 * 1024;

    private readonly string $url;

    /** Wrapped, because dd() and dump() print private fields. */
    private readonly SensitiveParameterValue $token;

    public function __construct(
        private readonly Factory $http,
        ?string $url,
        #[SensitiveParameter] ?string $token,
        bool $allowHttp = false,
        private readonly int $timeout = 10,
        private readonly int $connectTimeout = 3,
    ) {
        $this->url = self::checkUrl($url, $allowHttp);

        if (! is_string($token) || $token === '') {
            throw new PerfWatchException('not_configured', 'No PerfWatch token is set. Create one in PerfWatch under API access.');
        }
        // The message must not repeat the value: it may be another system's secret pasted by mistake.
        if (preg_match('/\Apwi_[A-Za-z0-9_|-]+\z/', $token) !== 1) {
            throw new PerfWatchException('not_configured', 'The PerfWatch token should start with "pwi_". Create one in PerfWatch under API access.');
        }

        $this->token = new SensitiveParameterValue($token);
    }

    public function get(string $path, array $query): Response
    {
        try {
            $response = $this->http->baseUrl($this->url.'/api/v1')
                ->withToken($this->token->getValue())
                ->withUserAgent('perfwatch-laravel')
                ->acceptJson()
                // A redirect could carry the token to another server. The API never sends one.
                ->withoutRedirecting()
                ->timeout($this->timeout)
                ->connectTimeout($this->connectTimeout)
                ->get($path, $query);

            $body = $response->body();
        } catch (ConnectionException) {
            // The original exception holds the request, and so the token: drop it.
            throw new PerfWatchException('connection_failed', "PerfWatch couldn't be reached.");
        } catch (Throwable) {
            throw new PerfWatchException('connection_failed', "The request to PerfWatch didn't finish.");
        }

        return new Response(
            $response->status(),
            strlen($body) > self::MAX_BYTES ? null : json_decode($body, true),
            $response->header('Retry-After') ?: null,
        );
    }

    public function identity(): string
    {
        return $this->url.'|'.$this->token->getValue();
    }

    /** Keeps the token out of dd(), dump() and error pages. */
    public function __debugInfo(): array
    {
        return ['url' => $this->url, 'token' => '(hidden)'];
    }

    private static function checkUrl(?string $url, bool $allowHttp): string
    {
        if ($url === null || trim($url) === '') {
            throw new PerfWatchException('not_configured', 'No PerfWatch address is set.');
        }

        $url = rtrim(trim($url), '/');
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || preg_match('/[\s\x00-\x1f\\\\]/', $url)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new PerfWatchException('not_configured', 'The PerfWatch address should look like https://perfwatch.example.com.');
        }

        $local = in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)
            || str_ends_with($host, '.localhost') || str_ends_with($host, '.test');

        if ($scheme === 'http' && ! $local && ! $allowHttp) {
            throw new PerfWatchException('not_configured', 'The PerfWatch address must start with https://, or the token could be read on the way.');
        }

        return $url;
    }
}
