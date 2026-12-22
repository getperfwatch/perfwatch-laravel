# Testing your app

`PerfWatch::fake()` stands in for the real server, so your tests need no token and no network. It covers the pages, the components and the PHP client, until the end of the test.

```php
use PerfWatch\Laravel\Facades\PerfWatch;

public function test_staff_see_the_figures(): void
{
    PerfWatch::fake();

    $this->actingAs($this->staff())->get('/perfwatch')->assertOk();
}
```

You get made-up but realistic answers in the same shape as PerfWatch's own.

## Choose the answers

Give an answer for an address, or a pattern with `*`. The rest stay made up:

```php
PerfWatch::fake([
    '/sites/3' => ['site' => ['id' => 3, 'name' => 'Globex'], 'metrics' => []],
    '/sites/*/lab' => fn (string $path, array $query, string $server) => ['pages' => []],
]);
```

Test what happens when PerfWatch is down by giving an exception:

```php
use PerfWatch\Laravel\PerfWatchException;

PerfWatch::fake([
    '*' => new PerfWatchException('connection_failed', "PerfWatch couldn't be reached."),
]);
```

## Check what was asked for

```php
$fake = PerfWatch::fake();

// ... your code ...

$fake->assertRequested('/sites/3', fn (array $query, string $server) => $query['range'] === '28d');
$fake->assertNotRequested('/sites/*/conversions');
$fake->assertNothingRequested();
$fake->requests(); // all of them
```

## Test who can see what

This is the test most worth having, above all if clients can sign in:

```php
public function test_a_client_only_sees_their_own_site(): void
{
    PerfWatch::fake();

    $client = User::factory()->create(['perfwatch_site_id' => 1]);

    $this->actingAs($client)->get('/perfwatch/main/1')->assertOk();
    $this->actingAs($client)->get('/perfwatch/main/2')->assertNotFound();
}
```
