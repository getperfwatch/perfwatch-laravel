<?php

namespace PerfWatch\Laravel\Tests;

use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use PerfWatch\Laravel\Client;
use PerfWatch\Laravel\Facades\PerfWatch;
use PerfWatch\Laravel\PerfWatchException;
use PHPUnit\Framework\Attributes\DataProvider;

class ClientTest extends TestCase
{
    private function error(string $code, int $status, array $headers = []): PromiseInterface
    {
        return Http::response(['error' => ['code' => $code, 'message' => "Message for {$code}."]], $status, $headers);
    }

    private function failure(callable $call): PerfWatchException
    {
        try {
            $call();
        } catch (PerfWatchException $e) {
            return $e;
        }
        $this->fail('Nothing was thrown.');
    }

    public function test_it_sends_the_token_in_the_header_only(): void
    {
        Http::fake(['*' => $this->ok(['sites' => []])]);

        $result = PerfWatch::sites('28d');

        $this->assertSame([], $result['sites']);
        $this->assertSame('2026-12-22T10:00:00+00:00', $result->generatedAt->toIso8601String());
        $this->assertFalse($result->stale);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://perfwatch.example.com/api/v1/sites?range=28d'
            && $r->method() === 'GET' && $r->hasHeader('Authorization', 'Bearer '.self::TOKEN)
            && ! str_contains($r->url(), 'pwi_') && $r->body() === '');
    }

    /** @return iterable<string, array{callable, string}> */
    public static function addresses(): iterable
    {
        yield 'status' => [fn ($c) => $c->status(), '/'];
        yield 'site' => [fn ($c) => $c->site(3, ['device' => 'mobile', 'page' => null]), '/sites/3?device=mobile'];
        yield 'metric' => [fn ($c) => $c->metric(3, 'lcp', ['by' => 'device']), '/sites/3/metrics/lcp?by=device'];
        yield 'lab' => [fn ($c) => $c->lab(3), '/sites/3/lab'];
        yield 'crux' => [fn ($c) => $c->crux(3), '/sites/3/crux'];
        yield 'uptime' => [fn ($c) => $c->uptime(3), '/sites/3/uptime'];
        yield 'accessibility' => [fn ($c) => $c->accessibility(3, ['include_review' => true]), '/sites/3/accessibility?include_review=1'];
        yield 'releases' => [fn ($c) => $c->releases(3), '/sites/3/releases'];
        yield 'notices' => [fn ($c) => $c->notices(3), '/sites/3/notices'];
        yield 'conversions' => [fn ($c) => $c->conversions(3), '/sites/3/conversions'];
        yield 'reports' => [fn ($c) => $c->reports(3), '/sites/3/reports'];
        yield 'report' => [fn ($c) => $c->report(3, '2026-11'), '/sites/3/reports/2026-11'];
        yield 'text is encoded' => [fn ($c) => $c->site(3, ['page' => '/a?b&token=x#y']), '/sites/3?page='.rawurlencode('/a?b&token=x#y')];
    }

    #[DataProvider('addresses')]
    public function test_each_method_asks_for_its_address(callable $call, string $address): void
    {
        Http::fake(['*' => $this->ok(['x' => 1])]);

        $call(PerfWatch::server());

        Http::assertSent(fn (Request $r) => rtrim($r->url(), '/') === rtrim('https://perfwatch.example.com/api/v1'.$address, '/'));
    }

    public function test_every_address_in_perfwatchs_description_has_a_method(): void
    {
        $described = array_keys(json_decode(file_get_contents(__DIR__.'/Fixtures/openapi.json'), true)['paths']);
        $methods = [
            '/' => 'status', '/sites' => 'sites', '/sites/{site}' => 'site', '/sites/{site}/metrics/{metric}' => 'metric', '/sites/{site}/lab' => 'lab',
            '/sites/{site}/crux' => 'crux', '/sites/{site}/uptime' => 'uptime', '/sites/{site}/accessibility' => 'accessibility',
            '/sites/{site}/releases' => 'releases', '/sites/{site}/notices' => 'notices', '/sites/{site}/conversions' => 'conversions',
            '/sites/{site}/reports' => 'reports', '/sites/{site}/reports/{month}' => 'report',
        ];

        $this->assertEqualsCanonicalizing(array_values(array_diff($described, ['/openapi.json'])), array_keys($methods));
        foreach ($methods as $method) {
            $this->assertTrue(method_exists(Client::class, $method));
        }
    }

    public function test_values_that_go_into_the_address_are_checked(): void
    {
        Http::fake();
        foreach ([fn () => PerfWatch::metric(1, '../../x'), fn () => PerfWatch::metric(1, "lcp\n"), fn () => PerfWatch::report(1, '2026-13'), fn () => PerfWatch::report(1, '2026-11/../..')] as $call) {
            try {
                $call();
                $this->fail('Accepted.');
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        Http::assertNothingSent();
    }

    public function test_figures_are_reused_until_they_are_old(): void
    {
        Http::fakeSequence()->pushResponse($this->ok(['n' => 1]))->pushResponse($this->ok(['n' => 2]));

        $this->assertSame(1, PerfWatch::site(1)['n']);
        $this->assertSame(1, PerfWatch::site(1)['n']);
        Http::assertSentCount(1);

        $this->age(301);
        $this->assertSame(2, PerfWatch::site(1)['n']);
    }

    public function test_the_order_of_parameters_makes_no_difference_but_their_values_do(): void
    {
        Http::fake(['*' => $this->ok(['x' => 1])]);

        PerfWatch::site(1, ['range' => '7d', 'device' => 'mobile']);
        PerfWatch::site(1, ['device' => 'mobile', 'range' => '7d']);
        Http::assertSentCount(1);
        PerfWatch::site(1, ['device' => 'desktop', 'range' => '7d']);
        PerfWatch::site(2, ['device' => 'desktop', 'range' => '7d']);
        Http::assertSentCount(3);
    }

    public function test_the_last_known_figures_stand_in_while_perfwatch_is_away(): void
    {
        Http::fakeSequence()->pushResponse($this->ok(['n' => 1]))->pushFailedConnection()->pushResponse($this->ok(['n' => 3]));

        PerfWatch::site(1);
        $this->age(301);

        $result = PerfWatch::site(1);
        $this->assertSame(1, $result['n']);
        $this->assertTrue($result->stale);

        // The pause: nothing is sent for a while, not even for other addresses.
        $this->assertTrue(PerfWatch::site(1)->stale);
        $this->assertSame('connection_failed', $this->failure(fn () => PerfWatch::site(2))->errorCode);
        Http::assertSentCount(2);

        $this->travel(31)->seconds();
        $this->age(0);
        $this->assertSame(3, PerfWatch::site(1)['n']);
    }

    public function test_old_figures_stop_standing_in_after_the_limit(): void
    {
        config(['perfwatch.cache.keep' => 600]);
        Http::fakeSequence()->pushResponse($this->ok(['n' => 1]))->pushFailedConnection();

        PerfWatch::site(1);
        $this->age(601);
        $this->assertSame('connection_failed', $this->failure(fn () => PerfWatch::site(1))->errorCode);
    }

    /** @return iterable<string, array{string, int}> */
    public static function refusals(): iterable
    {
        yield 'revoked' => ['unauthorized', 401];
        yield 'expired' => ['token_expired', 401];
        yield 'address not allowed' => ['ip_not_allowed', 403];
        yield 'site taken off the token' => ['not_found', 404];
        yield 'conversions turned off' => ['conversions_not_allowed', 403];
    }

    #[DataProvider('refusals')]
    public function test_losing_access_removes_the_figures_that_were_kept(string $code, int $status): void
    {
        Http::fakeSequence()->pushResponse($this->ok(['n' => 1]))->pushResponse($this->error($code, $status))->whenEmpty(Http::failedConnection());

        PerfWatch::site(1);
        $this->age(301);
        $e = $this->failure(fn () => PerfWatch::site(1));
        $this->assertSame([$code, $status], [$e->errorCode, $e->status]);

        // Even if PerfWatch then goes away, the old figures don't come back.
        $this->travel(61)->seconds();
        $this->assertSame('connection_failed', $this->failure(fn () => PerfWatch::site(1))->errorCode);
    }

    public function test_a_refused_token_isnt_tried_on_every_page_view(): void
    {
        Http::fake(['*' => $this->error('unauthorized', 401)]);

        foreach (range(1, 5) as $site) {
            $this->assertSame('unauthorized', $this->failure(fn () => PerfWatch::site($site))->errorCode);
        }
        Http::assertSentCount(1);
    }

    public function test_it_waits_as_long_as_perfwatch_asks_up_to_five_minutes(): void
    {
        Http::fake(['*' => $this->error('rate_limited', 429, ['Retry-After' => '90'])]);
        $this->assertSame(90, $this->failure(fn () => PerfWatch::site(1))->retryAfter);

        $this->travel(80)->seconds();
        $this->failure(fn () => PerfWatch::site(1));
        Http::assertSentCount(1);
        $this->travel(11)->seconds();
        $this->failure(fn () => PerfWatch::site(1));
        Http::assertSentCount(2);
    }

    public function test_one_failing_address_doesnt_stop_the_others(): void
    {
        Http::fake(['*/sites/1' => $this->error('server_error', 500), '*/sites/2' => $this->ok(['n' => 2])]);

        $this->assertSame('server_error', $this->failure(fn () => PerfWatch::site(1))->errorCode);
        $this->assertSame(2, PerfWatch::site(2)['n']);
    }

    /** @return iterable<string, array{mixed, int, string}> */
    public static function strangeAnswers(): iterable
    {
        yield 'a web page' => ['<html>Welcome</html>', 200, 'unexpected_response'];
        yield 'nothing' => ['', 200, 'unexpected_response'];
        yield 'json without data' => ['{"hello":1}', 200, 'unexpected_response'];
        yield 'data that is text' => ['{"data":"x"}', 200, 'unexpected_response'];
        yield 'deep json' => [str_repeat('[', 600).str_repeat(']', 600), 200, 'unexpected_response'];
        yield 'an error that is a list' => ['{"error":{"code":["x"],"message":{}}}', 400, 'unexpected_response'];
        yield 'a missing page' => ['Not found', 404, 'unexpected_response'];
        yield 'a proxy error' => ['Bad gateway', 502, 'unavailable'];
        yield 'an error page' => ['Oops', 500, 'server_error'];
        yield 'a proxy limit' => ['Slow down', 429, 'rate_limited'];
    }

    #[DataProvider('strangeAnswers')]
    public function test_answers_that_arent_from_perfwatch_are_refused(string $body, int $status, string $code): void
    {
        Http::fake(['*' => Http::response($body, $status)]);

        $this->assertSame($code, $this->failure(fn () => PerfWatch::site(1))->errorCode);
    }

    public function test_an_enormous_answer_is_refused(): void
    {
        Http::fake(['*' => Http::response('{"data":{"x":"'.str_repeat('a', 10 * 1024 * 1024).'"}}')]);

        $this->assertSame('unexpected_response', $this->failure(fn () => PerfWatch::site(1))->errorCode);
    }

    public function test_a_damaged_cache_entry_is_ignored(): void
    {
        Http::fake(['*' => $this->ok(['n' => 1])]);
        PerfWatch::site(1);
        foreach ($this->entries() as $key => $value) {
            Cache::put($key, 'not an array', 1000);
        }

        $this->assertSame(1, PerfWatch::site(1)['n']);
        Http::assertSentCount(2);
    }

    public function test_results_are_read_only(): void
    {
        Http::fake(['*' => $this->ok(['a' => ['b' => 1]])]);
        $result = PerfWatch::site(1);

        $this->assertSame(1, $result->get('a.b'));
        $this->assertNull($result['missing']);
        $this->assertSame('{"a":{"b":1}}', json_encode($result));
        $this->expectException(\LogicException::class);
        $result['a'] = 2;
    }

    public function test_an_unknown_server_is_refused(): void
    {
        $this->assertSame('not_configured', $this->failure(fn () => PerfWatch::server('nope'))->errorCode);
    }

    /** Make every kept answer older, without the cache itself dropping it. */
    private function age(int $seconds): void
    {
        foreach ($this->entries() as $key => $value) {
            if (isset($value['fetched_at'])) {
                Cache::put($key, ['fetched_at' => time() - $seconds - ($seconds === 0 ? 301 : 0)] + $value, 100000);
            }
        }
    }

    /** @return array<string, mixed> */
    private function entries(): array
    {
        $store = Cache::getStore();
        $keys = array_keys((new \ReflectionProperty($store, 'storage'))->getValue($store));

        return array_combine($keys, array_map(fn ($k) => Cache::get($k), $keys));
    }
}
