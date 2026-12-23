# PerfWatch for Laravel

Show your [PerfWatch](https://github.com/getperfwatch/perfwatch) figures inside another Laravel app, such as an agency dashboard that lists every client's site. You get ready-made pages for Blade, Livewire, Inertia (React or Vue) and Filament, and a PHP client for building your own.

- [What you need](#what-you-need)
- [Install](#install)
- [Say who can see it](#say-who-can-see-it)
- [Pick a frontend](#pick-a-frontend)
- [Put figures on your own pages](#put-figures-on-your-own-pages)
- [Read figures in PHP](#read-figures-in-php)
- [Settings](#settings)
- [When something is wrong](#when-something-is-wrong)

More: [frontends](docs/frontends.md) · [PHP client](docs/client.md) · [security](docs/security.md) · [testing your app](docs/testing.md)

## What you need

- PerfWatch 1.9.0 or later. Links to monthly reports need 1.9.1. In a monthly report's figures from the client, `cwv_assessment` and `device` need 1.9.2.
- PHP 8.2 or newer, and Laravel 11.35, 12 or 13.
- For ready-made pages in something other than Blade, one of: Livewire 3.6.4 or 4, Inertia 2 or 3 with React or Vue, Filament 4.1 or 5. The package doesn't install these for you.

Use Laravel 12 or 13 if you can. Every Laravel 11 release has published security problems, so Composer refuses to install it unless you override that.

## Install

1. In PerfWatch, open **API access** as an admin and create a token. Pick only the sites this app should show, and list this app's server under "Allowed addresses".

2. Add the package:

   ```bash
   composer require getperfwatch/laravel
   ```

3. Put the address and token in `.env`:

   ```ini
   PERFWATCH_URL=https://perfwatch.example.com
   PERFWATCH_TOKEN=pwi_your_token
   ```

4. Add the config file, and the page components if you use Inertia:

   ```bash
   php artisan perfwatch:install
   ```

5. [Say who can see it](#say-who-can-see-it). Until you do, nobody can.

6. Check that it all works:

   ```bash
   php artisan perfwatch:check
   ```

The pages are now at `/perfwatch`. With Filament they're in your panel instead, after [one more step](docs/frontends.md#filament).

## Say who can see it

Define the `viewPerfWatch` gate in `AppServiceProvider`:

```php
use App\Models\User;
use Illuminate\Support\Facades\Gate;

public function boot(): void
{
    Gate::define('viewPerfWatch', fn (User $user) => $user->is_staff);
}
```

If clients sign in too, decide site by site as well. Someone needs to pass both gates to see a site:

```php
Gate::define('viewPerfWatch', fn (User $user) => true);

// $site is the site's number in PerfWatch. $server is its name in config/perfwatch.php.
Gate::define('viewPerfWatchSite', fn (User $user, int $site, string $server) =>
    $user->is_staff || $user->client?->perfwatch_site_id === $site);
```

Both gates cover the pages, the components and the Filament widget. A site someone may not see looks the same as one that doesn't exist. They **don't** cover figures you read [in PHP](#read-figures-in-php): there, access is up to your code.

## Pick a frontend

`PERFWATCH_UI` in `.env` decides what draws the pages:

| Value | What you get |
| --- | --- |
| `auto` (the default) | The first of these that's installed: Filament, Inertia, Livewire, Blade |
| `blade` | Plain pages, no JavaScript |
| `livewire` | Pages that update without reloading |
| `inertia` | React or Vue components, copied into your app so you can change them |
| `filament` | Pages, and a dashboard widget if you want one, in your Filament panel |
| `none` | No pages. The components and the PHP client still work |

They all show the same figures: every site with its Core Web Vitals, lab score, uptime and accessibility grade, and for each site a chart, a table by page type, checks, insights, releases and links to its monthly reports. The report links open in PerfWatch, so they need a login there. [Set up each one](docs/frontends.md).

## Put figures on your own pages

Blade components work with any `PERFWATCH_UI`:

```blade
<x-perfwatch::sites />
<x-perfwatch::summary :site="3" />
<x-perfwatch::site :site="3" metric="lcp" range="7d" device="mobile" />
```

So do the Livewire ones, if you have Livewire:

```blade
<livewire:perfwatch-sites />
<livewire:perfwatch-site :site="3" />
```

Someone who isn't allowed to see the figures sees nothing there.

## Read figures in PHP

```php
use PerfWatch\Laravel\Facades\PerfWatch;
use PerfWatch\Laravel\PerfWatchException;

try {
    $site = PerfWatch::site(3, ['range' => '28d', 'device' => 'mobile']);

    $site->get('metrics.lcp.lcp_p75_ms'); // 2660
    $site->get('metrics.lcp.rating');     // "needs_improvement"
} catch (PerfWatchException $e) {
    // $e->errorCode says what went wrong, such as "connection_failed"
}
```

[Every method, caching and errors](docs/client.md).

## Settings

The ones you're likely to need go in `.env`:

| Setting | Default | |
| --- | --- | --- |
| `PERFWATCH_URL` | | Where PerfWatch is. Must be `https://`, except on your own machine |
| `PERFWATCH_TOKEN` | | A token from API access. Starts with `pwi_` |
| `PERFWATCH_UI` | `auto` | [Which frontend](#pick-a-frontend) |
| `PERFWATCH_LABEL` | `PerfWatch` | The install's name on the page, if you show more than one |
| `PERFWATCH_CACHE_STORE` | Your default | A store from `config/cache.php` |
| `PERFWATCH_ALLOW_HTTP` | `false` | Allow plain `http://`. Only for a private network: the token is sent unencrypted |

The rest are explained in `config/perfwatch.php`:

| Setting | Default | |
| --- | --- | --- |
| `path`, `domain` | `perfwatch`, none | Where the pages are |
| `middleware` | `web`, `auth` | What requests to the pages go through first |
| `range` | `28d` | The period shown first: `24h`, `7d`, `28d` or `90d` |
| `layout` | `perfwatch::layout` | The layout of Blade and Livewire pages |
| `theme` | `auto` | `auto` follows the visitor's system, `class` follows a `dark` class, or `light` or `dark` |
| `cache.ttl` | `300` | Seconds before asking PerfWatch again |
| `cache.keep` | `86400` | Seconds the last known figures can stand in while PerfWatch can't be reached |
| `cache.retry_after` | `30` | Seconds to leave PerfWatch alone after it couldn't be reached |
| `timeout`, `connect_timeout` | `10`, `3` | Seconds to wait for an answer, and for a connection |

### More than one PerfWatch

Add each to `servers` in `config/perfwatch.php`. The overview shows them all on one page.

```php
'servers' => [
    'main' => [
        'label' => 'Our clients',
        'url' => env('PERFWATCH_URL'),
        'token' => env('PERFWATCH_TOKEN'),
    ],
    'globex' => [
        'label' => 'Globex',
        'url' => env('GLOBEX_PERFWATCH_URL'),
        'token' => env('GLOBEX_PERFWATCH_TOKEN'),
    ],
],
```

In components add `server="globex"`, and in PHP use `PerfWatch::server('globex')->sites()`.

## When something is wrong

Run `php artisan perfwatch:check` first. It tests the connection and says what's missing. It fails with an error code, so you can use it after a deploy.

| You see | Do this |
| --- | --- |
| "403" on every page | [Define the gate](#say-who-can-see-it), or check that it allows this user |
| The pages give "404" | Run `perfwatch:check`: `PERFWATCH_UI` may be wrong, `none` or `filament`. If you cache routes, run `php artisan route:cache` again |
| "That address redirects somewhere else" | Use PerfWatch's final address, with `https://` and the right `www` |
| "ip_not_allowed" | Add this server's address to the token in PerfWatch |
| "These are the last known figures" or old figures | PerfWatch can't be reached right now. The app's log says why |
| A setting has no effect | Run `php artisan config:cache` again if you cache your config |
| Inertia can't find `perfwatch/sites` | Run `perfwatch:install`, then `npm run build` |

## Contributing

```bash
composer install && npm install
composer test && composer lint && composer analyse
npm run types && npm run check:jsx
```

The plain JavaScript React files are made from the TypeScript ones. After changing those, run `npm run build:jsx`.

MIT licence. See [LICENSE.md](LICENSE.md).
