<?php

namespace PerfWatch\Laravel\Tests;

use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PerfWatch\Laravel\Facades\PerfWatch;
use PerfWatch\Laravel\Testing\FakeFigures;

class LivewireTest extends TestCase
{
    protected string $ui = 'livewire';

    public function test_the_pages_work(): void
    {
        PerfWatch::fake();
        $this->allowed();
        $this->get('/perfwatch')->assertOk()->assertSee('Acme Shop')->assertSeeLivewire('perfwatch-sites');
        $this->get('/perfwatch/main/2?pw_range=7d&pw_metric=inp')->assertOk()->assertSee('INP over time')->assertSeeLivewire('perfwatch-site');
        $this->get('/perfwatch/main/99')->assertNotFound();
    }

    public function test_choices_change_the_figures(): void
    {
        $fake = PerfWatch::fake();
        $this->allowed();
        Livewire::test('perfwatch-site', ['site' => 1])->assertSee('LCP over time')->assertSet('range', '28d')
            ->set('range', '7d')->set('device', 'mobile')->set('metric', 'ttfb')->assertSee('TTFB over time');
        $fake->assertRequested('/sites/1/metrics/ttfb', fn ($q) => $q === ['by' => 'page_type', 'device' => 'mobile', 'range' => '7d']);

        Livewire::test('perfwatch-sites')->set('range', '90d')->assertSee('Acme Shop');
        $fake->assertRequested('/sites', fn ($q) => $q === ['range' => '90d']);
    }

    public function test_strange_choices_fall_back(): void
    {
        PerfWatch::fake();
        $this->allowed();
        Livewire::test('perfwatch-site', ['site' => 1])->set('range', '../../x')->assertSet('range', '28d')
            ->set('metric', "'<script>")->assertSet('metric', 'lcp')->set('device', 'fridge')->assertSet('device', '');
    }

    public function test_the_browser_cant_switch_site_server_or_panel(): void
    {
        PerfWatch::fake();
        $this->allowed();
        foreach (['site' => 2, 'server' => 'second', 'panel' => 'admin'] as $property => $value) {
            try {
                Livewire::test('perfwatch-site', ['site' => 1])->set($property, $value);
                $this->fail("{$property} could be changed.");
            } catch (CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test('perfwatch-sites', ['server' => 'main'])->set('server', 'second');
    }

    public function test_losing_access_stops_an_open_page(): void
    {
        PerfWatch::fake();
        $open = true;
        Gate::define('viewPerfWatch', function ($user) use (&$open) {
            return $open;
        });
        $this->actingAs($this->user());
        $sites = Livewire::test('perfwatch-sites')->assertSee('Acme Shop');
        $site = Livewire::test('perfwatch-site', ['site' => 1])->assertSee('LCP over time');

        $open = false;
        $sites->set('range', '7d')->assertDontSee('Acme Shop');
        $site->set('range', '7d')->assertDontSee('LCP over time');
    }

    public function test_the_site_gate_is_asked(): void
    {
        $fake = PerfWatch::fake();
        $this->allowed();
        Gate::define('viewPerfWatchSite', fn ($user, $site) => $site === 1);
        Livewire::test('perfwatch-site', ['site' => 2])->assertDontSee('Globex');
        Livewire::test('perfwatch-sites')->assertSee('Acme')->assertDontSee('Globex');
        $fake->assertNotRequested('/sites/2*');
    }

    public function test_hostile_text_and_the_token_stay_out(): void
    {
        $answers = [];
        foreach (['/sites', '/sites/2', '/sites/2/metrics/lcp', '/sites/2/releases', '/sites/2/reports'] as $path) {
            $answers[$path] = self::poison(FakeFigures::for($path, ['by' => 'page_type']));
        }
        PerfWatch::fake($answers);
        $this->allowed();
        foreach ([Livewire::test('perfwatch-sites'), Livewire::test('perfwatch-site', ['site' => 2])] as $component) {
            $this->assertHarmless($component->html());
            $this->assertStringNotContainsString('pwi_', $component->html().json_encode($component->snapshot));
        }
    }
}
