<?php

namespace PerfWatch\Laravel\Http;

use Illuminate\Http\Request;
use Inertia\Inertia;
use PerfWatch\Laravel\Data\Links;
use PerfWatch\Laravel\Data\Pages;
use PerfWatch\Laravel\Ui;

final class PagesController
{
    public function __construct(private readonly Pages $pages) {}

    public function sites(Request $request): mixed
    {
        $ui = Ui::resolve(config('perfwatch.ui'));
        if ($ui === 'livewire') {
            return view('perfwatch::pages.livewire-sites');
        }

        $page = $this->pages->sites($request->query('range'), Links::toRoutes(...));
        abort_if($page === null, 403);

        return $ui === 'inertia'
            ? Inertia::render('perfwatch/sites', ['page' => $page, 'theme' => Links::theme(), 'url' => route('perfwatch.sites')])
            : view('perfwatch::pages.sites', ['page' => $page]);
    }

    public function site(Request $request, string $server, string $site): mixed
    {
        $ui = Ui::resolve(config('perfwatch.ui'));
        // Livewire keeps its choices under its own names, so they can't clash with those of the page it's on.
        $prefix = $ui === 'livewire' ? 'pw_' : '';
        $page = $this->pages->site(
            $server, (int) $site,
            $request->query($prefix.'range'), $request->query($prefix.'metric'), $request->query($prefix.'device'),
        );
        abort_if($page === null, 404);

        return match ($ui) {
            // Figures already read are reused from the cache, so the component doesn't ask PerfWatch again.
            'livewire' => view('perfwatch::pages.livewire-site', ['server' => $server, 'site' => (int) $site, 'name' => $page['name']]),
            'inertia' => Inertia::render('perfwatch/site', [
                'page' => $page, 'theme' => Links::theme(),
                'url' => route('perfwatch.site', ['server' => $server, 'site' => $site]), 'sites_url' => route('perfwatch.sites'),
            ]),
            default => view('perfwatch::pages.site', ['page' => $page]),
        };
    }
}
