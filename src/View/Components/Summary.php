<?php

namespace PerfWatch\Laravel\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use PerfWatch\Laravel\Data\Links;
use PerfWatch\Laravel\Data\Pages;

/** <x-perfwatch::summary :site="3" />: one site's headline figures, as a card. */
class Summary extends Component
{
    public function __construct(private readonly Pages $pages, public int $site, public ?string $range = null, public ?string $server = null) {}

    public function render(): View
    {
        $server = $this->server ?? (string) config('perfwatch.default');

        return view('perfwatch::components.summary', ['page' => $this->pages->summary($server, $this->site, $this->range, Links::toRoutes(...))]);
    }
}
