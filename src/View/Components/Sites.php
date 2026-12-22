<?php

namespace PerfWatch\Laravel\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use PerfWatch\Laravel\Data\Links;
use PerfWatch\Laravel\Data\Pages;

/** <x-perfwatch::sites range="28d" server="main" />: every site this user can see. */
class Sites extends Component
{
    public function __construct(private readonly Pages $pages, public ?string $range = null, public ?string $server = null) {}

    public function render(): View
    {
        return view('perfwatch::components.sites', ['page' => $this->pages->sites($this->range, Links::toRoutes(...), $this->server)]);
    }
}
