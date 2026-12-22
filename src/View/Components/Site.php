<?php

namespace PerfWatch\Laravel\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use PerfWatch\Laravel\Data\Pages;

/** <x-perfwatch::site :site="3" metric="lcp" device="mobile" />: one site in full, without controls. */
class Site extends Component
{
    public function __construct(
        private readonly Pages $pages,
        public int $site,
        public ?string $range = null,
        public ?string $metric = null,
        public ?string $device = null,
        public ?string $server = null,
    ) {}

    public function render(): View
    {
        $server = $this->server ?? (string) config('perfwatch.default');

        return view('perfwatch::components.site', ['page' => $this->pages->site($server, $this->site, $this->range, $this->metric, $this->device)]);
    }
}
