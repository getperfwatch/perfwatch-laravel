<?php

namespace PerfWatch\Laravel\Filament;

use Closure;
use PerfWatch\Laravel\Filament\Pages\SitePage;

/** @internal */
final class PanelLinks
{
    /** @return Closure(string, int): string */
    public static function site(string $panel): Closure
    {
        return fn (string $server, int $site) => SitePage::getUrl(['server' => $server, 'site' => $site], panel: $panel);
    }
}
