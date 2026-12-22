<?php

namespace PerfWatch\Laravel\Tests;

use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Auth\User;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PerfWatch\Laravel\Facades\PerfWatch;
use PerfWatch\Laravel\Filament\Pages\SitePage;
use PerfWatch\Laravel\Filament\Pages\SitesPage;
use PerfWatch\Laravel\Filament\PerfWatchPlugin;
use PerfWatch\Laravel\Filament\SitesWidget;

class AdminPanel extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('admin')->path('admin')->login()->pages([Dashboard::class])
            ->middleware([EncryptCookies::class, StartSession::class, ShareErrorsFromSession::class, DisableBladeIconComponents::class, DispatchServingFilamentEvent::class])
            ->authMiddleware([Authenticate::class])
            ->plugin(PerfWatchPlugin::make()->widget());
    }
}

class PanelUser extends User implements FilamentUser
{
    protected $attributes = ['name' => 'Someone'];

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }
}

class FilamentTest extends TestCase
{
    protected string $ui = 'filament';

    protected function getPackageProviders($app): array
    {
        return [...parent::getPackageProviders($app), AdminPanel::class];
    }

    protected function user(int $id = 1): User
    {
        $user = new PanelUser;
        $user->id = $id;

        return $user;
    }

    public function test_there_are_no_pages_outside_the_panel(): void
    {
        PerfWatch::fake();
        $this->allowed()->get('/perfwatch')->assertNotFound();
        $this->get('/perfwatch/main/1')->assertNotFound();
    }

    public function test_guests_and_people_without_the_gate_are_kept_out(): void
    {
        $fake = PerfWatch::fake();
        $this->get('/admin/perfwatch')->assertRedirect('/admin/login');
        $this->actingAs($this->user());
        $this->get('/admin/perfwatch')->assertForbidden();
        $this->assertContains($this->get('/admin/perfwatch/main/1')->assertDontSee('Acme')->getStatusCode(), [403, 404]);
        $this->get('/admin')->assertOk()->assertDontSee('Website performance')->assertDontSee('Acme');
        $this->assertFalse(SitesWidget::canView());
        $fake->assertNothingRequested();
    }

    public function test_the_pages_and_widget_work(): void
    {
        PerfWatch::fake();
        $this->allowed();
        $this->get('/admin/perfwatch')->assertOk()->assertSee('Acme Shop')->assertSee('/admin/perfwatch/main/1')->assertSee('pw-theme-class');
        $this->get('/admin/perfwatch/main/2')->assertOk()->assertSee('Globex Store')->assertSee('LCP over time');
        $this->get('/admin')->assertOk()->assertSee('Website performance');
        $this->assertTrue(SitesWidget::canView());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::test(SitesWidget::class)->assertSee('Acme Shop');
    }

    public function test_hidden_and_missing_sites_look_the_same(): void
    {
        PerfWatch::fake();
        $this->allowed();
        Gate::define('viewPerfWatchSite', fn ($user, $site) => $site === 1);
        $this->get('/admin/perfwatch')->assertSee('Acme')->assertDontSee('Globex');
        foreach (['main/2', 'main/99', 'nope/1', 'main/abc', 'main/0'] as $path) {
            $this->get("/admin/perfwatch/{$path}")->assertNotFound();
        }
    }

    public function test_the_browser_cant_switch_site(): void
    {
        PerfWatch::fake();
        $this->allowed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(SitePage::class, ['server' => 'main', 'site' => '1'])->set('site', 2);
    }

    public function test_only_the_list_is_in_the_menu(): void
    {
        $this->assertTrue(SitesPage::shouldRegisterNavigation());
        $this->assertFalse(SitePage::shouldRegisterNavigation());
    }
}
