<?php

namespace PerfWatch\Laravel\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Auth\User;
use Illuminate\Foundation\Testing\Concerns\InteractsWithViews;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Inertia\ServiceProvider;
use Livewire\LivewireServiceProvider;
use PerfWatch\Laravel\Access;
use PerfWatch\Laravel\Data\Pages;
use PerfWatch\Laravel\PerfWatchManager;
use PerfWatch\Laravel\PerfWatchServiceProvider;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;

abstract class TestCase extends \Orchestra\Testbench\TestCase
{
    use InteractsWithViews;

    /** Not a real token. */
    protected const TOKEN = 'pwi_test_AbCdEf0123456789SecretPart';

    /** What a hostile website could get into a page type, a release name or a notice. */
    protected const HOSTILE = '<script>alert(1)</script><img src=x onerror=alert(2)>"\'{{ 7*7 }}{!! 8*8 !!}';

    protected string $ui = 'blade';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Route::get('/login', fn () => 'login')->name('login');
    }

    protected function getPackageProviders($app): array
    {
        return array_values(array_filter([
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            TablesServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentServiceProvider::class,
            ServiceProvider::class,
            LivewireServiceProvider::class,
            PerfWatchServiceProvider::class,
        ], 'class_exists'));
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('perfwatch.ui', $this->ui);
        $app['config']->set('perfwatch.servers', [
            'main' => ['label' => 'Main', 'url' => 'https://perfwatch.example.com', 'token' => self::TOKEN],
        ]);
    }

    protected function user(int $id = 1): User
    {
        $user = new User;
        $user->id = $id;

        return $user;
    }

    /** Sign in someone who can see PerfWatch. */
    protected function allowed(): static
    {
        Gate::define('viewPerfWatch', fn ($user) => true);

        return $this->actingAs($this->user());
    }

    protected function manager(): PerfWatchManager
    {
        return $this->app->make(PerfWatchManager::class);
    }

    protected function pages(): Pages
    {
        return new Pages($this->manager(), $this->app->make(Access::class));
    }

    /** @param array<string, mixed> $data */
    protected function ok(array $data): PromiseInterface
    {
        return Http::response(['data' => $data, 'meta' => ['generated_at' => '2026-12-22T10:00:00+00:00']]);
    }

    /** Every text field in an answer, swapped for hostile text. */
    protected static function poison(mixed $value, string $text = self::HOSTILE): mixed
    {
        return match (true) {
            is_object($value) => $value,
            is_array($value) => array_map(fn ($v) => self::poison($v, $text), $value),
            is_string($value) => $text,
            default => $value,
        };
    }

    protected function assertHarmless(string $html): void
    {
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringContainsString('{{ 7*7 }}', html_entity_decode($html, ENT_QUOTES), 'The text should show as it is, not run as Blade');
    }
}
