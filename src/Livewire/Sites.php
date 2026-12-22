<?php

namespace PerfWatch\Laravel\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use PerfWatch\Laravel\Data\Links;
use PerfWatch\Laravel\Data\Pages;
use PerfWatch\Laravel\Filament\PanelLinks;

/** <livewire:perfwatch-sites />: every site this user can see, with a choice of period. */
class Sites extends Component
{
    // Comes from the browser, so Pages checks it against the known choices.
    #[Url(as: 'pw_range')]
    public string $range = '';

    #[Locked]
    public ?string $server = null;

    #[Locked]
    public ?string $panel = null;

    public function render(Pages $pages): View
    {
        $url = $this->panel === null ? Links::toRoutes(...) : PanelLinks::site($this->panel);
        // The gate is asked on every update, not only the first time.
        $page = $pages->sites($this->range, $url, $this->server);
        $this->range = $page['range'] ?? '';

        return view('perfwatch::livewire-sites', ['page' => $page, 'theme' => $this->panel === null ? Links::theme() : 'class']);
    }
}
