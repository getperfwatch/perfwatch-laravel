<?php

namespace PerfWatch\Laravel;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Livewire\Livewire as LivewireFacade;
use PerfWatch\Laravel\Http\PagesController;
use PerfWatch\Laravel\Http\PrivatePage;

class PerfWatchServiceProvider extends ServiceProvider
{
    public const CSS = __DIR__.'/../resources/css/perfwatch.css';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/perfwatch.php', 'perfwatch');
        $this->app->singleton(PerfWatchManager::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'perfwatch');
        Blade::componentNamespace('PerfWatch\\Laravel\\View\\Components', 'perfwatch');

        if (class_exists(LivewireFacade::class)) {
            LivewireFacade::component('perfwatch-sites', Livewire\Sites::class);
            LivewireFacade::component('perfwatch-site', Livewire\Site::class);
        }

        $this->registerRoutes();

        if ($this->app->runningInConsole()) {
            $this->commands([Console\InstallCommand::class, Console\CheckCommand::class]);
            $this->publishes([__DIR__.'/../config/perfwatch.php' => config_path('perfwatch.php')], 'perfwatch-config');
            $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/perfwatch')], 'perfwatch-views');
        }
    }

    private function registerRoutes(): void
    {
        try {
            $ui = Ui::resolve(config('perfwatch.ui'));
        } catch (InvalidArgumentException $e) {
            // A wrong setting costs these pages, not the whole app. `perfwatch:check` says what's wrong too.
            report($e);

            return;
        }

        // Filament has its own pages, inside the panel.
        if (in_array($ui, ['none', 'filament'], true)) {
            return;
        }

        Route::group([
            'prefix' => config('perfwatch.path', 'perfwatch'),
            'domain' => config('perfwatch.domain'),
            // PrivatePage checks the gate, so emptying "middleware" can't open the pages.
            'middleware' => [...(array) config('perfwatch.middleware', ['web', 'auth']), PrivatePage::class],
        ], function () {
            Route::get('/', [PagesController::class, 'sites'])->name('perfwatch.sites');
            Route::get('/{server}/{site}', [PagesController::class, 'site'])
                ->where('site', '[1-9][0-9]{0,17}')->name('perfwatch.site');
        });
    }
}
