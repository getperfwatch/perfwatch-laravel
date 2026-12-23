<?php

namespace PerfWatch\Laravel\Tests;

use Illuminate\Support\Facades\Gate;
use PerfWatch\Laravel\Facades\PerfWatch;
use PerfWatch\Laravel\Testing\FakeFigures;

class InertiaTest extends TestCase
{
    protected string $ui = 'inertia';

    protected function setUp(): void
    {
        parent::setUp();
        $this->app['view']->addLocation(__DIR__.'/Fixtures/views');
    }

    private function props(string $address): array
    {
        return $this->get($address, ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertHeader('X-Inertia', 'true')->json();
    }

    public function test_the_pages_get_their_figures(): void
    {
        PerfWatch::fake();
        $this->allowed();
        $sites = $this->props('/perfwatch?range=7d');
        $this->assertSame('perfwatch/sites', $sites['component']);
        $this->assertSame('7d', $sites['props']['page']['range']);
        $this->assertSame('Acme Shop', $sites['props']['page']['servers'][0]['sites'][0]['name']);

        $site = $this->props('/perfwatch/main/2?metric=inp');
        $this->assertSame('perfwatch/site', $site['component']);
        $this->assertSame('inp', $site['props']['page']['metric']);
        $this->assertNotEmpty($site['props']['page']['detail']['chart']['path']);
        $this->assertSame(['label' => 'November 2026', 'url' => 'https://perfwatch.example.com/sites/2-globex-store/report?month=2026-11'], $site['props']['page']['reports']['rows'][0]);
    }

    public function test_the_first_visit_carries_hostile_text_safely(): void
    {
        PerfWatch::fake(['/sites' => self::poison(FakeFigures::for('/sites', []))]);
        $html = $this->allowed()->get('/perfwatch')->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
    }

    public function test_the_token_and_other_sites_arent_in_the_props(): void
    {
        PerfWatch::fake();
        $this->allowed();
        Gate::define('viewPerfWatchSite', fn ($user, $site) => $site === 1);
        $all = json_encode([$this->props('/perfwatch'), $this->props('/perfwatch/main/1')]);
        $this->assertStringNotContainsString('pwi_', $all);
        $this->assertStringNotContainsString('Globex', $all);
        $this->get('/perfwatch/main/2', ['X-Inertia' => 'true'])->assertNotFound();
    }

    public function test_the_gate_holds_for_inertia_requests(): void
    {
        PerfWatch::fake();
        $this->actingAs($this->user())->get('/perfwatch', ['X-Inertia' => 'true'])->assertForbidden();
    }
}
