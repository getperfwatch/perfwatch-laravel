<?php

namespace PerfWatch\Laravel\Filament\Pages;

use Filament\Pages\Page;
use PerfWatch\Laravel\Access;

class SitesPage extends Page
{
    protected string $view = 'perfwatch::filament.sites';

    protected static ?string $slug = 'perfwatch';

    protected static ?string $title = 'Website performance';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bolt';

    public static function canAccess(): bool
    {
        return app(Access::class)->allowed();
    }
}
