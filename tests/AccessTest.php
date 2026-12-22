<?php

namespace PerfWatch\Laravel\Tests;

use Illuminate\Support\Facades\Gate;
use PerfWatch\Laravel\Facades\PerfWatch;

class AccessTest extends TestCase
{
    public function test_guests_go_to_the_login_page(): void
    {
        $fake = PerfWatch::fake();
        $this->get('/perfwatch')->assertRedirect('/login');
        $this->get('/perfwatch/main/1')->assertRedirect('/login');
        $fake->assertNothingRequested();
    }

    public function test_the_pages_are_closed_until_the_gate_is_defined(): void
    {
        $fake = PerfWatch::fake();
        $this->actingAs($this->user())->get('/perfwatch')->assertForbidden();
        $this->get('/perfwatch/main/1')->assertForbidden();
        $fake->assertNothingRequested();
    }

    public function test_the_gate_decides(): void
    {
        PerfWatch::fake();
        Gate::define('viewPerfWatch', fn ($user) => $user->id === 1);

        $this->actingAs($this->user(1))->get('/perfwatch')->assertOk()->assertSee('Acme Shop')
            ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->actingAs($this->user(2))->get('/perfwatch')->assertForbidden();
        $this->get('/perfwatch/main/1')->assertForbidden();
    }

    public function test_the_site_gate_hides_other_sites_as_if_they_dont_exist(): void
    {
        $fake = PerfWatch::fake();
        $this->allowed();
        Gate::define('viewPerfWatchSite', fn ($user, int $site, string $server) => $server === 'main' && $site === 1);

        $this->get('/perfwatch')->assertSee('Acme Shop')->assertDontSee('Globex');
        $this->get('/perfwatch/main/1')->assertOk();

        $hidden = $this->get('/perfwatch/main/2');
        $missing = $this->get('/perfwatch/main/999');
        $hidden->assertNotFound()->assertDontSee('Globex');
        $missing->assertNotFound();
        $this->assertSame($missing->getContent(), $hidden->getContent());
        $fake->assertNotRequested('/sites/2*')->assertNotRequested('/sites/999*');
    }

    public function test_strange_addresses_are_not_found(): void
    {
        PerfWatch::fake();
        $this->allowed();
        foreach (['main/0', 'main/-1', 'main/1e3', 'main/abc', 'main/1%0a', 'nope/1', 'main/99999999999999999999', '..%2f..%2f/1'] as $path) {
            $this->get("/perfwatch/{$path}")->assertNotFound();
        }
    }

    public function test_only_reading_is_possible(): void
    {
        PerfWatch::fake();
        $this->allowed();
        foreach (['post', 'put', 'patch', 'delete'] as $method) {
            $this->{$method}('/perfwatch')->assertMethodNotAllowed();
        }
    }

    public function test_strange_choices_fall_back_to_the_defaults(): void
    {
        $fake = PerfWatch::fake();
        $this->allowed()->get('/perfwatch/main/1?range[]=x&metric=../../x&device=<script>')->assertOk();

        $fake->assertRequested('/sites/1', fn ($query) => $query === ['range' => '28d']);
        $fake->assertRequested('/sites/1/metrics/lcp');
    }

    public function test_components_show_nothing_without_the_gate(): void
    {
        $fake = PerfWatch::fake();
        foreach (['<x-perfwatch::sites />', '<x-perfwatch::site :site="1" />', '<x-perfwatch::summary :site="1" />'] as $component) {
            $this->assertSame('', trim((string) $this->blade($component)));
        }
        $fake->assertNothingRequested();
    }
}
