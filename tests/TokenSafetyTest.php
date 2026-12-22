<?php

namespace PerfWatch\Laravel\Tests;

use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use PerfWatch\Laravel\Facades\PerfWatch;
use PerfWatch\Laravel\Http\HttpTransport;
use PerfWatch\Laravel\PerfWatchException;
use PerfWatch\Laravel\PerfWatchManager;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\AbstractLogger;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;

/** The token can read every site it was made for, so it must never leave the server or be written down. */
class TokenSafetyTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function unsafeAddresses(): iterable
    {
        yield 'plain http' => ['http://perfwatch.example.com'];
        yield 'http in capitals' => ['HTTP://perfwatch.example.com'];
        yield 'looks local' => ['http://localhost.example.com'];
        yield 'local name as a login' => ['http://localhost@example.com'];
        yield 'login in the address' => ['https://user:pass@example.com'];
        yield 'login without a password' => ['https://user@example.com'];
        yield 'query' => ['https://example.com/?a=1'];
        yield 'fragment' => ['https://example.com/#a'];
        yield 'another scheme' => ['file:///etc/passwd'];
        yield 'gopher' => ['gopher://example.com'];
        yield 'no scheme' => ['perfwatch.example.com'];
        yield 'backslash' => ['https://example.com\\@evil.example'];
        yield 'line break' => ["https://example.com\r\nX-A: 1"];
        yield 'empty' => [''];
        yield 'not an address' => ['https://'];
    }

    #[DataProvider('unsafeAddresses')]
    public function test_unsafe_addresses_are_refused_before_anything_is_sent(string $url): void
    {
        Http::fake();
        config(['perfwatch.servers.main.url' => $url]);

        try {
            PerfWatch::sites();
            $this->fail('Accepted.');
        } catch (PerfWatchException $e) {
            $this->assertSame('not_configured', $e->errorCode);
        }
        Http::assertNothingSent();
    }

    public function test_http_works_for_this_computer_or_when_turned_on(): void
    {
        foreach (['http://localhost:8090', 'http://127.0.0.1', 'http://[::1]:8090', 'http://perfwatch.test', 'https://example.com/perfwatch/'] as $url) {
            $this->assertInstanceOf(HttpTransport::class, new HttpTransport(new Factory, $url, self::TOKEN));
        }
        $this->assertInstanceOf(HttpTransport::class, new HttpTransport(new Factory, 'http://10.0.0.5', self::TOKEN, allowHttp: true));
    }

    public function test_the_word_false_in_env_doesnt_turn_http_on(): void
    {
        config(['perfwatch.servers.main.url' => 'http://perfwatch.example.com', 'perfwatch.servers.main.allow_http' => 'false']);
        $this->expectException(PerfWatchException::class);
        PerfWatch::sites();
    }

    /** @return iterable<string, array{mixed}> */
    public static function badTokens(): iterable
    {
        yield 'missing' => [null];
        yield 'empty' => [''];
        yield 'another system' => ['sk_live_OtherSecret123'];
        yield 'line break' => ["pwi_abc\r\nX-Evil: 1"];
        yield 'trailing line break' => ["pwi_abc\n"];
    }

    #[DataProvider('badTokens')]
    public function test_bad_tokens_are_refused_without_repeating_them(mixed $token): void
    {
        Http::fake();
        config(['perfwatch.servers.main.token' => $token]);

        try {
            PerfWatch::sites();
            $this->fail('Accepted.');
        } catch (PerfWatchException $e) {
            $this->assertSame('not_configured', $e->errorCode);
            $this->assertStringNotContainsString('OtherSecret', $e->getMessage());
        }
        Http::assertNothingSent();
    }

    public function test_a_redirect_isnt_followed(): void
    {
        Http::fake(['perfwatch.example.com/*' => Http::response('', 302, ['Location' => 'https://evil.example/']), 'evil.example/*' => $this->ok([])]);

        try {
            PerfWatch::sites();
            $this->fail('Followed.');
        } catch (PerfWatchException $e) {
            $this->assertSame('redirected', $e->errorCode);
        }
        Http::assertSentCount(1);
    }

    public function test_a_real_redirect_isnt_followed_either(): void
    {
        // Http::fake() doesn't follow redirects by itself, so check what the real client is told.
        $options = null;
        Http::fake(function ($request, $given) use (&$options) {
            $options = $given;

            return $this->ok(['sites' => []]);
        });
        PerfWatch::sites();

        $this->assertFalse($options['allow_redirects']);
        $this->assertNotFalse($options['verify'] ?? true);
        $this->assertSame([10, 3], [$options['timeout'], $options['connect_timeout']]);
    }

    public function test_the_token_isnt_in_errors_logs_cache_or_dumps(): void
    {
        $log = new class extends AbstractLogger
        {
            public string $text = '';

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->text .= $message.print_r($context, true);
            }
        };
        $this->app->instance('log', $log);

        $seen = '';
        foreach ([Http::failedConnection('Failed with '.self::TOKEN), Http::response(['error' => ['code' => 'server_error', 'message' => 'No']], 500), Http::response('x', 302)] as $answer) {
            Cache::flush();
            $this->app->forgetInstance(PerfWatchManager::class);
            PerfWatch::clearResolvedInstances();
            Http::swap(new Factory);
            Http::fake(['*' => $answer]);
            try {
                PerfWatch::sites();
                $this->fail('No error.');
            } catch (PerfWatchException $e) {
                $this->assertNull($e->getPrevious());
                $seen .= $e->getMessage().print_r($e->fields, true);
            }
        }

        Cache::flush();
        $this->app->forgetInstance(PerfWatchManager::class);
        PerfWatch::clearResolvedInstances();
        Http::swap(new Factory);
        Http::fake(['*' => $this->ok(['sites' => []])]);
        PerfWatch::sites();
        $store = Cache::getStore();
        $seen .= print_r((new \ReflectionProperty($store, 'storage'))->getValue($store), true);

        $transport = new HttpTransport(new Factory, 'https://perfwatch.example.com', self::TOKEN);
        $seen .= print_r($transport->__debugInfo(), true);
        ob_start();
        var_dump($transport);
        $seen .= ob_get_clean();

        $this->assertNotSame('', $log->text);
        $this->assertStringNotContainsString('SecretPart', $seen.$log->text);
        $this->assertStringContainsString('perfwatch:', $seen);
    }

    public function test_the_token_is_hidden_from_stack_traces(): void
    {
        $token = (new \ReflectionClass(HttpTransport::class))->getConstructor()->getParameters()[2];

        $this->assertSame('token', $token->getName());
        $this->assertNotEmpty($token->getAttributes(\SensitiveParameter::class));
    }

    public function test_dd_hides_the_token(): void
    {
        // A fresh HTTP client: a faked one keeps the requests it was sent, which only happens in tests.
        $transport = new HttpTransport(new Factory, 'https://perfwatch.example.com', self::TOKEN);

        $out = (new CliDumper)->dump((new VarCloner)->cloneVar($transport), true);
        $this->assertStringContainsString('(hidden)', $out);
        $this->assertStringNotContainsString('SecretPart', $out);
    }

    public function test_a_new_token_doesnt_see_figures_kept_for_the_old_one(): void
    {
        Http::fakeSequence()->pushResponse($this->ok(['n' => 'old']))->pushResponse($this->ok(['n' => 'new']));
        $this->assertSame('old', PerfWatch::site(1)['n']);

        config(['perfwatch.servers.main.token' => 'pwi_another']);
        $this->app->forgetInstance(PerfWatchManager::class);
        PerfWatch::clearResolvedInstances();
        $this->assertSame('new', PerfWatch::site(1)['n']);
    }

    public function test_the_check_command_doesnt_print_the_token_or_terminal_codes(): void
    {
        Http::fake(['*' => Http::response(['error' => ['code' => 'unauthorized', 'message' => "No <fg=red>x</> \e[31mred"]], 401)]);

        $this->assertSame(1, Artisan::call('perfwatch:check'));
        $out = Artisan::output();
        $this->assertStringContainsString('No <fg=red>x</>', $out);
        $this->assertStringNotContainsString("\e[31m", $out);
        $this->assertStringNotContainsString('SecretPart', $out);
    }
}
