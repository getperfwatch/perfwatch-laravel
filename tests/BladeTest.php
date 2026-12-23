<?php

namespace PerfWatch\Laravel\Tests;

use Illuminate\Support\Facades\Vite;
use PerfWatch\Laravel\Facades\PerfWatch;
use PerfWatch\Laravel\PerfWatchException;
use PerfWatch\Laravel\Testing\FakeFigures;

class BladeTest extends TestCase
{
    public function test_the_list_shows_each_site(): void
    {
        PerfWatch::fake();
        $this->allowed()->get('/perfwatch?range=7d')->assertOk()
            ->assertSeeInOrder(['Acme Shop', 'Passed', '1.84 s', 'Globex Store', 'Failed', '4.62 s', 'Poor'])
            ->assertSee('/perfwatch/main/2')->assertSee('1 notice')->assertSee('99.98%')->assertSee('Grade B')
            ->assertSee('<option value="7d" selected', false);
    }

    public function test_the_site_page_shows_everything(): void
    {
        $fake = PerfWatch::fake();
        $this->allowed()->get('/perfwatch/main/2?metric=cls&range=7d&device=mobile')->assertOk()
            ->assertSee('Globex Store')->assertSee('CLS over time')->assertSee('Product page')->assertSee('12.5% worse than before')
            ->assertSee('The basket page is over its lab budget')->assertSee('Product pages load slowly on mobile')
            ->assertSee('2.3.0')->assertSee('Slower')->assertSee('1 more left out')->assertSee('role="img"', false)
            ->assertSeeInOrder(['Monthly reports', 'href="https://perfwatch.example.com/sites/2-globex-store/report?month=2026-11" target="_blank" rel="noopener noreferrer">November 2026<', 'October 2026'], false)
            ->assertSee('metric=lcp&amp;range=7d&amp;device=mobile', false)
            ->assertSee('href="https://perfwatch.example.com/sites/2" target="_blank" rel="noopener noreferrer"', false);
        $fake->assertRequested('/sites/2/metrics/cls', fn ($q) => $q === ['by' => 'page_type', 'device' => 'mobile', 'range' => '7d']);
    }

    public function test_hostile_text_is_shown_as_text(): void
    {
        $answers = [];
        foreach (['/sites', '/sites/2', '/sites/2/metrics/lcp', '/sites/2/releases', '/sites/2/reports'] as $path) {
            $answers[$path] = self::poison(FakeFigures::for($path, ['by' => 'page_type']));
        }
        PerfWatch::fake($answers);
        $this->allowed();

        $this->assertHarmless($this->get('/perfwatch')->assertOk()->getContent());
        $this->assertHarmless($this->get('/perfwatch/main/2')->assertOk()->getContent());
        foreach (['<x-perfwatch::sites />', '<x-perfwatch::site :site="2" />', '<x-perfwatch::summary :site="2" />'] as $component) {
            $this->assertHarmless((string) $this->blade($component));
        }
    }

    public function test_hostile_links_are_dropped(): void
    {
        $answers = [];
        foreach (['/sites', '/sites/2', '/sites/2/metrics/lcp', '/sites/2/releases', '/sites/2/reports'] as $path) {
            $answers[$path] = self::poison(FakeFigures::for($path, ['by' => 'page_type']), 'javascript:alert(1)');
        }
        PerfWatch::fake($answers);
        $this->allowed();

        foreach (['/perfwatch', '/perfwatch/main/2'] as $path) {
            $this->assertDoesNotMatchRegularExpression('/(href|src|action)\s*=\s*["\']?\s*javascript/i', $this->get($path)->assertOk()->getContent());
        }
    }

    public function test_errors_are_plain_and_keep_details_out(): void
    {
        $this->allowed();
        foreach (['not_configured' => 0, 'connection_failed' => 0, 'unauthorized' => 401, 'ip_not_allowed' => 403, 'unexpected_response' => 200] as $code => $status) {
            PerfWatch::fake(['*' => new PerfWatchException($code, 'Internal: https://10.0.0.5', $status)]);
            foreach (['/perfwatch', '/perfwatch/main/1'] as $path) {
                $this->get($path)->assertOk()->assertSee('PerfWatch')->assertDontSee('10.0.0.5');
            }
        }
    }

    public function test_the_token_and_server_address_never_reach_the_page(): void
    {
        PerfWatch::fake();
        $this->allowed();
        foreach (['/perfwatch', '/perfwatch/main/1'] as $path) {
            $this->assertStringNotContainsString('pwi_', $this->get($path)->getContent());
        }
    }

    public function test_it_works_with_a_strict_content_security_policy(): void
    {
        PerfWatch::fake();
        Vite::useCspNonce('abc123');
        $this->allowed();
        foreach (['/perfwatch', '/perfwatch/main/2'] as $path) {
            $html = $this->get($path)->getContent();
            $this->assertSame(1, preg_match_all('/<style\s+nonce="abc123"\s*>/', $html));
            $this->assertDoesNotMatchRegularExpression('/<script|\sstyle=|\son[a-z]+=/', $html);
        }
    }

    public function test_components_need_only_the_requests_they_use(): void
    {
        $fake = PerfWatch::fake();
        $this->allowed();
        $html = (string) $this->blade('<x-perfwatch::summary :site="1" class="mine" /><x-perfwatch::summary :site="2" range="7d" /><x-perfwatch::summary :site="99" />');

        $this->assertStringContainsString('mine', $html);
        $this->assertStringContainsString('Globex Store', $html);
        $this->assertSame(1, substr_count($html, '<style'));
        $this->assertSame(['/sites', '/sites'], array_column($fake->requests(), 'path'));
    }

    public function test_the_app_can_use_its_own_layout(): void
    {
        PerfWatch::fake();
        $this->app['view']->addLocation(__DIR__.'/Fixtures/views');
        config(['perfwatch.layout' => 'mine']);
        $this->allowed()->get('/perfwatch')->assertOk()->assertSee('My own header')->assertSee('Acme Shop');
    }

    public function test_the_theme_is_one_of_the_known_ones(): void
    {
        PerfWatch::fake();
        $this->allowed();
        config(['perfwatch.theme' => 'dark']);
        $this->get('/perfwatch')->assertSee('pw-theme-dark pw-stack', false);
        config(['perfwatch.theme' => '"><x']);
        $this->get('/perfwatch')->assertSee('pw-theme-auto pw-stack', false);
    }
}
