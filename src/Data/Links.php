<?php

namespace PerfWatch\Laravel\Data;

use Illuminate\Support\Facades\Route;

/** @internal */
final class Links
{
    /** The address of a site's page, or null when the package's own pages are turned off. */
    public static function toRoutes(string $server, int $site): ?string
    {
        return Route::has('perfwatch.site') ? route('perfwatch.site', ['server' => $server, 'site' => $site]) : null;
    }

    public static function theme(): string
    {
        $theme = config('perfwatch.theme');

        return in_array($theme, ['auto', 'class', 'light', 'dark'], true) ? $theme : 'auto';
    }
}
