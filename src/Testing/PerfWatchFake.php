<?php

namespace PerfWatch\Laravel\Testing;

use Closure;
use Illuminate\Support\Str;
use PerfWatch\Laravel\Http\Response;
use PerfWatch\Laravel\Http\Transport;
use PerfWatch\Laravel\PerfWatchException;
use PHPUnit\Framework\Assert;

/** Stands in for PerfWatch in your tests. Made by PerfWatch::fake(). */
final class PerfWatchFake
{
    /** @var list<array{server: string, path: string, query: array<string, scalar>}> */
    private array $requests = [];

    /** @param array<string, mixed> $answers */
    public function __construct(private readonly array $answers = []) {}

    /** @internal */
    public function for(string $server): Transport
    {
        return new class($server, $this->answer(...)) implements Transport
        {
            public function __construct(private readonly string $server, private readonly Closure $answer) {}

            public function get(string $path, array $query): Response
            {
                return ($this->answer)($this->server, $path, $query);
            }

            public function identity(): string
            {
                return 'fake|'.$this->server;
            }
        };
    }

    /** @return list<array{server: string, path: string, query: array<string, scalar>}> */
    public function requests(): array
    {
        return $this->requests;
    }

    /** @param (Closure(array<string, scalar>, string): bool)|null $check Given the query and the server's name */
    public function assertRequested(string $path, ?Closure $check = null): self
    {
        $found = array_filter($this->requests, fn ($r) => Str::is($path, $r['path']) && ($check === null || $check($r['query'], $r['server'])));
        Assert::assertNotEmpty($found, "PerfWatch wasn't asked for {$path}.");

        return $this;
    }

    public function assertNotRequested(string $path): self
    {
        $found = array_filter($this->requests, fn ($r) => Str::is($path, $r['path']));
        Assert::assertEmpty($found, "PerfWatch was asked for {$path}.");

        return $this;
    }

    public function assertNothingRequested(): self
    {
        Assert::assertSame([], $this->requests, 'PerfWatch was asked for figures.');

        return $this;
    }

    /** @param array<string, scalar> $query */
    private function answer(string $server, string $path, array $query): Response
    {
        $this->requests[] = ['server' => $server, 'path' => $path, 'query' => $query];

        // An exact path wins over a pattern.
        $answer = $this->answers[$path] ?? null;
        foreach ($answer === null ? $this->answers : [] as $pattern => $value) {
            if (Str::is($pattern, $path)) {
                $answer = $value;
                break;
            }
        }
        if ($answer instanceof Closure) {
            $answer = $answer($path, $query, $server);
        }
        if ($answer instanceof PerfWatchException) {
            throw $answer;
        }
        $answer ??= FakeFigures::for($path, $query);

        if ($answer === null) {
            return new Response(404, ['error' => ['code' => 'not_found', 'message' => 'No such address.']]);
        }

        return new Response(200, ['data' => $answer, 'meta' => ['generated_at' => gmdate('c')]]);
    }
}
