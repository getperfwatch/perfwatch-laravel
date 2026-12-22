<?php

namespace PerfWatch\Laravel\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use PerfWatch\Laravel\Data\Links;
use PerfWatch\Laravel\Data\Pages;

/** <livewire:perfwatch-site :site="3" />: one site in full, with a choice of period, device and metric. */
class Site extends Component
{
    // Locked, so the browser can't switch to another site. The gate is asked again on every update as well.
    #[Locked]
    public int $site;

    #[Locked]
    public ?string $server = null;

    #[Locked]
    public ?string $panel = null;

    #[Url(as: 'pw_range')]
    public string $range = '';

    #[Url(as: 'pw_metric')]
    public string $metric = '';

    #[Url(as: 'pw_device')]
    public string $device = '';

    public function render(Pages $pages): View
    {
        $page = $pages->site($this->server ?? (string) config('perfwatch.default'), $this->site, $this->range, $this->metric, $this->device);
        $this->range = $page['range'] ?? '';
        $this->metric = $page['metric'] ?? '';
        $this->device = $page['device'] ?? '';

        return view('perfwatch::livewire-site', ['page' => $page, 'theme' => $this->panel === null ? Links::theme() : 'class']);
    }
}
