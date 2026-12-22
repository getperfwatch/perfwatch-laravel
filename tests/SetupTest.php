<?php

namespace PerfWatch\Laravel\Tests;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use PerfWatch\Laravel\Facades\PerfWatch;
use PerfWatch\Laravel\Testing\FakeFigures;
use PerfWatch\Laravel\Ui;
use PHPUnit\Framework\Attributes\DataProvider;

class SetupTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        parent::setUp();
        // A folder of our own: Testbench's skeleton app is shared.
        $this->base = sys_get_temp_dir().'/perfwatch-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->base.'/config');
        $this->app->setBasePath($this->base);
        $this->app->useConfigPath($this->base.'/config');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->base);
        parent::tearDown();
    }

    /** @return iterable<int, array{?string, list<string>, string}> */
    public static function choices(): iterable
    {
        yield ['auto', ['filament', 'inertia', 'livewire'], 'filament'];
        yield ['auto', ['inertia', 'livewire'], 'inertia'];
        yield ['auto', ['livewire'], 'livewire'];
        yield ['auto', [], 'blade'];
        yield [null, [], 'blade'];
        yield [' Livewire ', ['filament', 'livewire'], 'livewire'];
        yield ['blade', ['filament'], 'blade'];
        yield ['none', ['filament'], 'none'];
    }

    #[DataProvider('choices')]
    public function test_the_frontend_is_worked_out(?string $choice, array $installed, string $expected): void
    {
        $this->assertSame($expected, Ui::resolve($choice, array_fill_keys($installed, true)));
    }

    public function test_impossible_frontends_are_refused(): void
    {
        foreach (['svelte', 'inertia'] as $choice) {
            try {
                Ui::resolve($choice, []);
                $this->fail();
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('PERFWATCH_UI', $e->getMessage());
            }
        }
    }

    public function test_the_check_says_what_is_wrong(): void
    {
        PerfWatch::fake();
        $this->artisan('perfwatch:check')->expectsOutputToContain('connected, 2 site(s)')->expectsOutputToContain('Nobody can see the figures yet')->assertSuccessful();
        Gate::define('viewPerfWatch', fn () => true);
        $this->artisan('perfwatch:check')->doesntExpectOutputToContain('Nobody')->assertSuccessful();

        config(['perfwatch.ui' => 'svelte']);
        $this->artisan('perfwatch:check')->expectsOutputToContain('PERFWATCH_UI must be one of')->assertFailed();
    }

    public function test_the_check_warns_before_the_token_expires(): void
    {
        $status = FakeFigures::for('/', []);
        $status['token']['expires_at'] = gmdate('c', time() + 86400 * 5);
        PerfWatch::fake(['/' => $status]);
        $this->artisan('perfwatch:check')->expectsOutputToContain('The token expires on')->assertSuccessful();
    }

    /** @return iterable<string, array{array<string, mixed>, bool, bool, string, string}> */
    public static function inertiaApps(): iterable
    {
        yield 'react, typescript' => [['dependencies' => ['@inertiajs/react' => '^3']], true, false, 'pages', 'tsx'];
        yield 'react, javascript, older folder' => [['devDependencies' => ['@inertiajs/react' => '^2']], false, true, 'Pages', 'jsx'];
        yield 'vue' => [['dependencies' => ['@inertiajs/vue3' => '^3']], true, false, 'pages', 'vue'];
    }

    #[DataProvider('inertiaApps')]
    public function test_install_writes_the_right_page_components(array $package, bool $typescript, bool $capital, string $folder, string $extension): void
    {
        config(['perfwatch.ui' => 'inertia']);
        File::ensureDirectoryExists("{$this->base}/resources/js/".($capital ? 'Pages' : 'pages'));
        File::put("{$this->base}/package.json", json_encode($package));
        if ($typescript) {
            File::put("{$this->base}/tsconfig.json", '{}');
        }

        $this->artisan('perfwatch:install')->assertSuccessful();

        $to = "{$this->base}/resources/js/{$folder}/perfwatch";
        $this->assertSame([$folder], array_map('basename', File::directories("{$this->base}/resources/js")));
        foreach (["sites.{$extension}", "site.{$extension}", 'perfwatch.css'] as $file) {
            $this->assertFileExists("{$to}/{$file}");
        }
        $this->assertFileExists("{$this->base}/config/perfwatch.php");

        // Running it again keeps your changes, unless told otherwise.
        File::put("{$to}/sites.{$extension}", 'mine');
        $this->artisan('perfwatch:install')->expectsOutputToContain('yours differs')->assertSuccessful();
        $this->assertSame('mine', File::get("{$to}/sites.{$extension}"));
        $this->artisan('perfwatch:install', ['--force' => true])->assertSuccessful();
        $this->assertNotSame('mine', File::get("{$to}/sites.{$extension}"));
    }

    public function test_install_asks_when_it_cant_tell(): void
    {
        config(['perfwatch.ui' => 'inertia']);
        $this->artisan('perfwatch:install')->expectsOutputToContain('--framework=react or --framework=vue')->assertFailed();
        $this->artisan('perfwatch:install', ['--framework' => 'vue'])->assertSuccessful();
    }

    public function test_the_config_file_has_no_secrets_and_can_be_cached(): void
    {
        $config = require __DIR__.'/../config/perfwatch.php';
        $this->assertNull($config['servers']['main']['token']);
        $this->assertSame($config, eval('return '.var_export($config, true).';'));
    }
}
