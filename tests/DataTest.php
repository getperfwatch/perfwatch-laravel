<?php

namespace PerfWatch\Laravel\Tests;

use PerfWatch\Laravel\Data\Chart;
use PerfWatch\Laravel\Data\Format;
use PerfWatch\Laravel\Facades\PerfWatch;
use PerfWatch\Laravel\PerfWatchException;
use PerfWatch\Laravel\Testing\FakeFigures;
use PHPUnit\Framework\Attributes\DataProvider;

class DataTest extends TestCase
{
    public function test_figures_become_words(): void
    {
        $this->assertSame(['999 ms', '1.00 s', '2.46 s', '0.10', '0 ms', '–', '–'], [
            Format::metric('lcp', 999), Format::metric('lcp', 1000), Format::metric('lcp', 2456), Format::metric('cls', 0.1),
            Format::metric('inp', 0), Format::metric('lcp', null), Format::metric('lcp', '5'),
        ]);
        $this->assertSame(['100%', '99.98%', '3.5%', '0%', '–'], array_map(Format::percent(...), [100, 99.98, 3.5, 0, null]));
        $this->assertSame('no_data', Format::rating('good" onclick="x'));
        $this->assertSame('not_enough_data', Format::assessment(['x']));
        $this->assertNull(Format::time('rubbish time'));
    }

    /** @return iterable<int, array{mixed}> */
    public static function badLinks(): iterable
    {
        foreach (['javascript:alert(1)', 'JaVaScRiPt:alert(1)', 'data:text/html,x', '//evil.example', '/x', "https://a.example/\n", 'https://a.example/"x', "https://a.example/'x", ' https://a.example', 'https:\\\\a.example', '', null, ['https://a.example']] as $link) {
            yield [$link];
        }
    }

    #[DataProvider('badLinks')]
    public function test_only_web_addresses_become_links(mixed $link): void
    {
        $this->assertNull(Format::link($link));
        $this->assertSame('https://a.example/x?y=1&z=2', Format::link('https://a.example/x?y=1&z=2'));
    }

    public function test_a_chart_keeps_gaps_and_marks_lone_points(): void
    {
        $row = fn (?int $v) => ['at' => '2026-12-01T00:00:00+00:00', 'lcp_p75_ms' => $v];
        $chart = Chart::make('lcp', [$row(1000), $row(2000), $row(null), $row(3000), $row(null), $row(1500), $row(1600)]);

        $this->assertSame(3, substr_count($chart['path'], 'M'));
        $this->assertCount(1, $chart['dots']);
        $this->assertMatchesRegularExpression('/\A[ML0-9. ]+\z/', $chart['path']);
        $this->assertStringContainsString('Lowest 1.00 s, highest 3.00 s, latest 1.60 s', $chart['summary']);
        $this->assertNull($chart['poor_y']);
        $this->assertNull(Chart::make('lcp', [$row(null)]));
        $this->assertNull(Chart::make('lcp', []));
        $this->assertCount(1, Chart::make('cls', [['cls_p75' => 0]])['dots']);
    }

    public function test_change_is_said_in_words(): void
    {
        PerfWatch::fake();
        $this->allowed();
        $this->assertSame('4.2% better than before', $this->pages()->site('main', 1)['metrics'][0]['change']);
        $this->assertSame('12.5% worse than before', $this->pages()->site('main', 2)['metrics'][0]['change']);
    }

    public function test_one_failing_part_leaves_the_rest(): void
    {
        PerfWatch::fake(['/sites/1/metrics/*' => new PerfWatchException('server_error', 'Secret detail'), '/sites/1/releases' => new PerfWatchException('server_error', 'x')]);
        $this->allowed();
        $page = $this->pages()->site('main', 1);

        $this->assertSame('Acme Shop', $page['name']);
        $this->assertSame('server_error', $page['detail']['error']['code']);
        $this->assertStringNotContainsString('Secret detail', json_encode($page));
    }

    public function test_reports_without_a_safe_link_are_left_out(): void
    {
        $this->allowed();
        $month = fn (array $more = []) => ['month' => '2026-11', 'label' => 'November 2026'] + $more;

        // PerfWatch 1.9.0 has the months but no links.
        PerfWatch::fake(['/sites/1/reports' => ['months' => [$month(), $month(['dashboard_url' => 'javascript:alert(1)'])]]]);
        $this->assertSame(['error' => null, 'rows' => []], $this->pages()->site('main', 1)['reports']);
        $this->get('/perfwatch/main/1')->assertOk()->assertDontSee('Monthly reports');

        PerfWatch::fake(['/sites/1/reports' => ['months' => array_fill(0, 24, $month(['dashboard_url' => 'https://a.example/r']))]]);
        $this->assertCount(12, $this->pages()->site('main', 1)['reports']['rows']);
    }

    public function test_reports_that_cant_be_read_leave_the_rest(): void
    {
        PerfWatch::fake(['/sites/1/reports' => new PerfWatchException('server_error', 'Secret detail')]);
        $this->allowed()->get('/perfwatch/main/1')->assertOk()
            ->assertSee('Acme Shop')->assertSee('2.3.0')->assertSee('Monthly reports')->assertDontSee('Secret detail');
    }

    public function test_several_servers_fail_separately(): void
    {
        config(['perfwatch.servers.second' => ['label' => 'Second', 'url' => null, 'token' => null]]);
        PerfWatch::fake(['/sites' => fn ($path, $query, $server) => $server === 'second' ? new PerfWatchException('unauthorized', 'No', 401) : null]);
        $this->allowed();
        $page = $this->pages()->sites('28d', fn () => null);

        $this->assertCount(2, $page['servers'][0]['sites']);
        $this->assertNull($page['servers'][0]['error']);
        $this->assertSame([], $page['servers'][1]['sites']);
        $this->assertSame('unauthorized', $page['servers'][1]['error']['code']);
        $this->allowed()->get('/perfwatch')->assertOk()->assertSee('Second')->assertSee('Acme Shop');
    }

    /** @return iterable<string, array{mixed}> */
    public static function rubbish(): iterable
    {
        foreach (['null' => null, 'text' => 'x', 'number' => 5, 'empty' => [], 'list of text' => ['a', 'b'], 'nested' => [['a' => [['b' => 1]]]], 'true' => true] as $name => $value) {
            yield $name => [$value];
        }
    }

    #[DataProvider('rubbish')]
    public function test_any_field_can_be_wrong_without_breaking_the_page(mixed $value): void
    {
        $this->allowed();
        $answers = [];
        foreach (['/sites', '/sites/1', '/sites/1/metrics/lcp', '/sites/1/releases', '/sites/1/reports'] as $path) {
            $answers[$path] = FakeFigures::for($path, ['by' => 'page_type', 'range' => '28d']);
        }
        foreach ($answers as $path => $answer) {
            foreach (array_keys($answer) as $field) {
                PerfWatch::fake([$path => [$field => $value] + $answer] + $answers);
                $this->assertIsArray($this->pages()->sites('28d', fn () => null));
                $this->get('/perfwatch')->assertOk();
                $this->get('/perfwatch/main/1')->assertOk();
            }
        }
    }
}
