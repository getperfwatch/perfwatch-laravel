<?php

namespace PerfWatch\Laravel\Filament;

use Filament\Widgets\Widget;
use PerfWatch\Laravel\Access;

class SitesWidget extends Widget
{
    /** @phpstan-ignore property.defaultValue (Larastan can't see a package's own views) */
    protected string $view = 'perfwatch::filament.widget';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return app(Access::class)->allowed();
    }
}
