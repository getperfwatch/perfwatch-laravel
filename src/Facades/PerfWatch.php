<?php

namespace PerfWatch\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use PerfWatch\Laravel\Client;
use PerfWatch\Laravel\PerfWatchManager;
use PerfWatch\Laravel\Result;
use PerfWatch\Laravel\Testing\PerfWatchFake;

/**
 * @method static Client server(?string $name = null)
 * @method static list<string> serverNames()
 * @method static Result status()
 * @method static Result sites(?string $range = null)
 * @method static Result site(int $site, array<string, scalar|null> $params = [])
 * @method static Result metric(int $site, string $metric, array<string, scalar|null> $params = [])
 * @method static Result lab(int $site, array<string, scalar|null> $params = [])
 * @method static Result crux(int $site, array<string, scalar|null> $params = [])
 * @method static Result uptime(int $site)
 * @method static Result accessibility(int $site, array<string, scalar|null> $params = [])
 * @method static Result releases(int $site, array<string, scalar|null> $params = [])
 * @method static Result notices(int $site)
 * @method static Result conversions(int $site, array<string, scalar|null> $params = [])
 * @method static Result reports(int $site)
 * @method static Result report(int $site, string $month)
 * @method static PerfWatchFake fake(array<string, mixed> $answers = [])
 *
 * @see PerfWatchManager
 */
final class PerfWatch extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PerfWatchManager::class;
    }
}
