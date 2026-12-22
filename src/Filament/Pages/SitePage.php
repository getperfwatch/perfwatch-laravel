<?php

namespace PerfWatch\Laravel\Filament\Pages;

use Filament\Pages\Page;
use Livewire\Attributes\Locked;
use PerfWatch\Laravel\Access;
use PerfWatch\Laravel\Data\Pages;

class SitePage extends Page
{
    protected string $view = 'perfwatch::filament.site';

    protected static ?string $slug = 'perfwatch/{server}/{site}';

    protected static bool $shouldRegisterNavigation = false;

    #[Locked]
    public string $server = '';

    // Text, because Livewire fills it from the address before mount() has checked it.
    #[Locked]
    public string $site = '';

    #[Locked]
    public string $name = '';

    public static function canAccess(): bool
    {
        return app(Access::class)->allowed();
    }

    public function mount(string $server, string $site): void
    {
        abort_unless(preg_match('/\A[1-9][0-9]{0,17}\z/', $site) === 1, 404);

        $page = app(Pages::class)->site($server, (int) $site, request()->query('pw_range'), request()->query('pw_metric'), request()->query('pw_device'));
        abort_if($page === null, 404);

        $this->server = $server;
        $this->site = $site;
        $this->name = (string) $page['name'];
    }

    public function getTitle(): string
    {
        return $this->name ?: 'Website performance';
    }

    /** @return array<string, string> */
    public function getBreadcrumbs(): array
    {
        return [SitesPage::getUrl() => 'Website performance', '' => $this->getTitle()];
    }
}
