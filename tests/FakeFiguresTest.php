<?php

namespace PerfWatch\Laravel\Tests;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use PerfWatch\Laravel\Facades\PerfWatch;
use PerfWatch\Laravel\PerfWatchException;
use PerfWatch\Laravel\Testing\FakeFigures;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\DataProvider;

/** The made-up figures must look like PerfWatch's, or tests against them prove nothing. */
class FakeFiguresTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function answers(): iterable
    {
        yield ['/', 'Index'];
        yield ['/sites', 'Sites'];
        foreach ([1, 2] as $site) {
            yield ["/sites/{$site}", 'SiteOverview'];
            foreach (['lcp', 'inp', 'cls', 'fcp', 'ttfb'] as $metric) {
                yield ["/sites/{$site}/metrics/{$metric}", 'MetricDetail'];
            }
            foreach (['lab' => 'Lab', 'crux' => 'Crux', 'uptime' => 'Uptime', 'accessibility' => 'Accessibility', 'releases' => 'Releases', 'notices' => 'Notices', 'conversions' => 'Conversions', 'reports' => 'ReportMonths', 'reports/2026-11' => 'Report'] as $path => $schema) {
                yield ["/sites/{$site}/{$path}", $schema];
            }
        }
    }

    #[DataProvider('answers')]
    public function test_they_match_perfwatchs_description(string $path, string $schema): void
    {
        $data = json_decode(json_encode(FakeFigures::for($path, ['range' => '28d', 'by' => 'page_type'])));
        $openapi = json_decode(file_get_contents(__DIR__.'/Fixtures/openapi.json'));

        $validator = new Validator;
        $validator->resolver()->registerRaw((object) ['$id' => 'https://perfwatch.example/openapi.json', 'components' => $openapi->components], 'https://perfwatch.example/openapi.json');
        $result = $validator->validate($data, (object) ['$ref' => "https://perfwatch.example/openapi.json#/components/schemas/{$schema}"]);

        $this->assertTrue($result->isValid(), $result->isValid() ? '' : json_encode((new ErrorFormatter)->format($result->error())));
        $known = $this->fields($openapi->components->schemas->{$schema}, $openapi);
        $this->assertSame([], array_diff(array_keys((array) $data), $known), 'Fields PerfWatch does not have');
    }

    /** @return list<string> */
    private function fields(object $schema, object $openapi): array
    {
        if (isset($schema->{'$ref'})) {
            return $this->fields($openapi->components->schemas->{basename($schema->{'$ref'})}, $openapi);
        }
        $fields = array_keys((array) ($schema->properties ?? []));
        foreach ($schema->allOf ?? [] as $part) {
            array_push($fields, ...$this->fields($part, $openapi));
        }

        return $fields;
    }

    public function test_answers_can_be_replaced(): void
    {
        $fake = PerfWatch::fake([
            '/sites/1' => ['views' => 7],
            '/sites/*/lab' => fn (string $path, array $query, string $server) => ['path' => $path, 'server' => $server],
            '/sites/2' => new PerfWatchException('connection_failed', 'Away.'),
        ]);

        $this->assertSame(7, PerfWatch::site(1)['views']);
        $this->assertSame(['path' => '/sites/5/lab', 'server' => 'main'], PerfWatch::lab(5)->data);
        try {
            PerfWatch::site(2);
            $this->fail();
        } catch (PerfWatchException $e) {
            $this->assertSame('connection_failed', $e->errorCode);
        }
        $fake->assertRequested('/sites/1')->assertNotRequested('/sites/3');
        $this->assertCount(3, $fake->requests());
    }

    public function test_assertions_can_fail(): void
    {
        $fake = PerfWatch::fake();
        PerfWatch::sites();
        foreach ([fn () => $fake->assertRequested('/x'), fn () => $fake->assertNotRequested('/sites'), fn () => $fake->assertNothingRequested(), fn () => $fake->assertRequested('/sites', fn () => false)] as $check) {
            try {
                $check();
            } catch (AssertionFailedError) {
                $this->addToAssertionCount(1);

                continue;
            }
            $this->fail('An assertion passed that should fail.');
        }
    }
}
