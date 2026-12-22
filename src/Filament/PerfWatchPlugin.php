<?php

namespace PerfWatch\Laravel\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use PerfWatch\Laravel\Filament\Pages\SitePage;
use PerfWatch\Laravel\Filament\Pages\SitesPage;

/** Add to a panel with ->plugin(PerfWatchPlugin::make()). */
final class PerfWatchPlugin implements Plugin
{
    private bool $widget = false;

    public static function make(): self
    {
        return new self;
    }

    public function getId(): string
    {
        return 'perfwatch';
    }

    /** Show the sites on the panel's dashboard too. */
    public function widget(bool $show = true): self
    {
        $this->widget = $show;

        return $this;
    }

    public function register(Panel $panel): void
    {
        $panel->pages([SitesPage::class, SitePage::class]);

        if ($this->widget) {
            $panel->widgets([SitesWidget::class]);
        }
    }

    public function boot(Panel $panel): void {}
}
