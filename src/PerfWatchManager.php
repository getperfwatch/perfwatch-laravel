<?php

namespace PerfWatch\Laravel;

use Closure;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory;
use PerfWatch\Laravel\Http\HttpTransport;
use PerfWatch\Laravel\Testing\PerfWatchFake;

/** @mixin Client */
final class PerfWatchManager
{
    /** @var array<string, Client> */
    private array $clients = [];

    private ?PerfWatchFake $fake = null;

    public function __construct(private readonly Application $app) {}

    /** The client for a server in config/perfwatch.php, or for the default one. */
    public function server(?string $name = null): Client
    {
        $name ??= (string) $this->config('default', 'main');

        if (! $this->hasServer($name)) {
            throw new PerfWatchException('not_configured', 'There is no PerfWatch server with that name in config/perfwatch.php.');
        }

        return $this->clients[$name] ??= $this->make($name);
    }

    public function hasServer(string $name): bool
    {
        return in_array($name, $this->serverNames(), true);
    }

    /** @return list<string> */
    public function serverNames(): array
    {
        return array_map('strval', array_keys((array) $this->config('servers', [])));
    }

    public function serverLabel(string $name): string
    {
        $label = ((array) $this->config('servers', []))[$name]['label'] ?? null;

        return is_string($label) && $label !== '' ? $label : $name;
    }

    /**
     * Answer from made-up figures instead of a real server, for the rest of the test.
     *
     * @param  array<string, mixed>  $answers  Keyed by path, such as '/sites/1' or '/sites/*'; each an array, a PerfWatchException or a closure given the path and query
     */
    public function fake(array $answers = []): PerfWatchFake
    {
        $this->clients = [];

        return $this->fake = new PerfWatchFake($answers);
    }

    /** @param array<int, mixed> $arguments */
    public function __call(string $method, array $arguments): mixed
    {
        return $this->server()->{$method}(...$arguments);
    }

    private function make(string $name): Client
    {
        $fake = $this->fake;
        $transport = $fake !== null ? static fn () => $fake->for($name) : $this->transport($name);

        return new Client(
            $name,
            $transport,
            $fake !== null
                ? new Repository(new ArrayStore)
                : $this->app->make('cache')->store($this->config('cache.store')),
            $this->app->make('log'),
            (int) $this->config('cache.ttl', 300),
            (int) $this->config('cache.keep', 86400),
            (int) $this->config('cache.retry_after', 30),
        );
    }

    private function transport(string $name): Closure
    {
        return function () use ($name) {
            $server = ((array) $this->config('servers', []))[$name];

            return new HttpTransport(
                $this->app->make(Factory::class),
                $server['url'] ?? null,
                $server['token'] ?? null,
                filter_var($server['allow_http'] ?? false, FILTER_VALIDATE_BOOLEAN),
                (int) $this->config('timeout', 10),
                (int) $this->config('connect_timeout', 3),
            );
        };
    }

    private function config(string $key, mixed $default = null): mixed
    {
        return $this->app->make('config')->get("perfwatch.{$key}", $default);
    }
}
