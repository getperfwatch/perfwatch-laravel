<?php

namespace PerfWatch\Laravel\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use PerfWatch\Laravel\Facades\PerfWatch;
use PerfWatch\Laravel\PerfWatchException;

/** The examples in README.md and docs/ do what they say. */
class DocsTest extends TestCase
{
    private const ROOT = __DIR__.'/../';

    public function test_every_link_between_the_guides_works(): void
    {
        foreach (self::guides() as $file) {
            preg_match_all('/\]\((?!https?:)([^)#]*)(?:#([^)]+))?\)/', (string) file_get_contents($file), $links, PREG_SET_ORDER);
            foreach ($links as $link) {
                $target = $link[1] === '' ? $file : dirname($file).'/'.$link[1];
                $this->assertFileExists($target, basename($file).': '.$link[0]);
                if (isset($link[2])) {
                    preg_match_all('/^#+ (.+)$/m', (string) file_get_contents($target), $headings);
                    $anchors = array_map(fn ($h) => str_replace(' ', '-', (string) preg_replace('/[^\w\- ]/', '', strtolower($h))), $headings[1]);
                    $this->assertContains($link[2], $anchors, basename($file).': '.$link[0]);
                }
            }
        }
    }

    public function test_every_setting_in_the_guides_exists(): void
    {
        $config = (string) file_get_contents(self::ROOT.'config/perfwatch.php');
        foreach (self::guides() as $file) {
            preg_match_all('/(?<!GLOBEX_)\bPERFWATCH_[A-Z_]+/', (string) file_get_contents($file), $names);
            foreach ($names[0] as $name) {
                $this->assertStringContainsString("'{$name}'", $config, basename($file));
            }
        }
    }

    public function test_the_client_site_example_lets_a_client_see_one_site(): void
    {
        PerfWatch::fake();
        $this->allowed();
        Gate::define('viewPerfWatchSite', fn ($user, int $site, string $server) => $user->is_staff || $user->client?->perfwatch_site_id === $site);

        $client = $this->user();
        $client->setRelation('client', (object) ['perfwatch_site_id' => 1]);
        $this->actingAs($client)->get('/perfwatch/main/1')->assertOk();
        $this->actingAs($client)->get('/perfwatch/main/2')->assertNotFound();
    }

    public function test_the_component_examples_draw(): void
    {
        PerfWatch::fake();
        $this->allowed();
        $this->assertStringContainsString('Globex', Blade::render('<x-perfwatch::sites />'));
        $this->assertStringContainsString('Globex', Blade::render('<x-perfwatch::summary :site="2" />'));
        $this->assertStringContainsString('LCP over time', Blade::render('<x-perfwatch::site :site="2" metric="lcp" range="7d" device="mobile" />'));
        $this->assertStringContainsString('Globex', Blade::render('<livewire:perfwatch-sites />'));
        $this->assertStringContainsString('LCP over time', Blade::render('<livewire:perfwatch-site :site="2" range="7d" metric="lcp" device="mobile" />'));
    }

    public function test_the_client_examples_read_figures(): void
    {
        $fake = PerfWatch::fake();
        $site = PerfWatch::site(2, ['range' => '28d', 'device' => 'mobile']);
        $this->assertSame(4620, $site->get('metrics.lcp.lcp_p75_ms'));
        $this->assertSame('poor', $site->get('metrics.lcp.rating'));
        $this->assertSame('lcp', PerfWatch::metric(2, 'lcp', ['range' => '28d', 'by' => 'page_type'])['metric']);

        $this->assertSame('https://perfwatch.example.com/sites/2-globex-store/report?month=2026-11', PerfWatch::reports(2)->get('months.0.dashboard_url'));

        $fake->assertRequested('/sites/2', fn (array $query, string $server) => $query['range'] === '28d');
        $fake->assertNotRequested('/sites/*/conversions');
    }

    public function test_the_fake_examples_work(): void
    {
        PerfWatch::fake([
            '/sites/3' => ['site' => ['id' => 3, 'name' => 'Globex'], 'metrics' => []],
            '/sites/*/lab' => fn (string $path, array $query, string $server) => ['pages' => []],
        ]);
        $this->allowed()->get('/perfwatch/main/3')->assertOk()->assertSee('Globex');
        $this->assertSame([], PerfWatch::lab(1)['pages']);

        PerfWatch::fake(['*' => new PerfWatchException('connection_failed', "PerfWatch couldn't be reached.")]);
        $this->get('/perfwatch')->assertOk();
        $this->expectException(PerfWatchException::class);
        PerfWatch::sites('28d');
    }

    /** @return list<string> */
    private static function guides(): array
    {
        return [self::ROOT.'README.md', ...(glob(self::ROOT.'docs/*.md') ?: [])];
    }
}
