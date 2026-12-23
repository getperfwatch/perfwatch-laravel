# PHP client

For your own pages, reports, commands or alerts. The `PerfWatch` facade reads the default server; `PerfWatch::server('name')` reads another.

**The gates don't apply here.** These methods return whatever the token can read, whoever is signed in. Check access yourself before you show the result:

```php
Gate::authorize('viewPerfWatch');
```

## Methods

| Method | What you get |
| --- | --- |
| `sites(?string $range)` | Every site with its headline figures. One request however many sites there are |
| `site($site, $params)` | One site: all five metrics, targets, insights and notices |
| `metric($site, 'lcp', $params)` | One metric over time. Add `by` to split it, such as `['by' => 'page_type']` |
| `lab($site, $params)` | The latest lab test of each page |
| `crux($site, $params)` | Google's own figures, including competitors |
| `uptime($site)` | Availability, outages and certificate |
| `accessibility($site, $params)` | The latest accessibility scan |
| `releases($site, $params)` | Releases, and whether each made the site faster or slower |
| `notices($site)` | What needs attention now |
| `conversions($site, $params)` | Conversion rate and value. The token needs "Can read conversions" |
| `reports($site)` | The months that have a report, newest first, [with a link to each](#link-to-a-monthly-report) |
| `report($site, '2026-11')` | One month's figures |
| `status()` | What the token can read, and until when |

`$site` is the site's number from `sites()`. `$params` are the ones in [PerfWatch's API guide](https://github.com/getperfwatch/perfwatch/blob/main/docs/api.md), which also explains every figure. Without a `range` you get the last 7 days.

## Link to a monthly report

Each month has a `dashboard_url`, which opens that report in PerfWatch:

```blade
@foreach (PerfWatch::reports(3)['months'] as $month)
    @isset($month['dashboard_url'])
        <a href="{{ $month['dashboard_url'] }}">{{ $month['label'] }}</a>
    @endisset
@endforeach
```

The links need PerfWatch 1.9.1 or later. They only work for people with a PerfWatch login, so they suit your staff. For clients without one, show the figures from `report()` on your own page.

## Results

A result reads like an array, and can't be changed:

```php
$result = PerfWatch::metric(3, 'lcp', ['range' => '28d', 'by' => 'page_type']);

$result['metric'];             // a field
$result->get('some.field', 0); // a nested field, with a fallback
$result->toArray();
$result->generatedAt;          // when PerfWatch worked the figures out (CarbonImmutable)
$result->stale;                // true if these are the last known figures
```

`null` means there's no figure. It never means zero.

Show the text in results with `{{ }}`, never `{!! !!}`. Page addresses and names can come from visitors' browsers, and PerfWatch doesn't make them safe for HTML.

## Errors

Everything that goes wrong throws a `PerfWatchException`. It never contains the token or the request, so it's safe to log.

```php
try {
    $sites = PerfWatch::sites('28d');
} catch (PerfWatchException $e) {
    $e->errorCode;     // for your code to check
    $e->getMessage();  // for a person to read
    $e->isTemporary(); // worth trying again later
    $e->retryAfter;    // seconds to wait, if PerfWatch said
    $e->fields;        // what's wrong with each parameter, for "invalid_parameters"
}
```

| `errorCode` | Meaning |
| --- | --- |
| `not_configured` | The address or token is missing or doesn't look right |
| `connection_failed` | PerfWatch can't be reached |
| `redirected` | The address points somewhere else, so the token wasn't sent on |
| `unexpected_response` | Something other than PerfWatch answered |

Any other code comes [from PerfWatch](https://github.com/getperfwatch/perfwatch/blob/main/docs/api.md#errors), such as `token_expired`, `not_found` or `rate_limited`.

A misspelt metric or month throws an `InvalidArgumentException` before anything is sent.

## Caching

- Answers are kept for 5 minutes (`cache.ttl`).
- If PerfWatch is down, busy or being updated, you get the last known figures for up to a day (`cache.keep`), with `stale` set to true. With none to fall back on, you get the exception.
- After a failed connection, PerfWatch is left alone for 30 seconds (`cache.retry_after`), so a slow server doesn't slow every page of your app.
- If the token is revoked or loses a site, the kept figures for it are dropped as soon as PerfWatch says so: within 5 minutes, or whatever `cache.ttl` is.

To warm the cache, ask for the figures from a [scheduled task](https://laravel.com/docs/scheduling):

```php
Schedule::call(fn () => PerfWatch::sites('28d'))->everyFiveMinutes();
```
