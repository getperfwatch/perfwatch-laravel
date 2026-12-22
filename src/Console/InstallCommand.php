<?php

namespace PerfWatch\Laravel\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;
use PerfWatch\Laravel\Ui;

class InstallCommand extends Command
{
    protected $signature = 'perfwatch:install
        {--framework= : react or vue, when it can\'t be told from package.json}
        {--force : Replace files that are already there, losing your changes to them}';

    protected $description = 'Add the PerfWatch config file, and the page components if this app uses Inertia';

    public function handle(Filesystem $files): int
    {
        try {
            $ui = Ui::resolve(config('perfwatch.ui'));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->put($files, [__DIR__.'/../../config/perfwatch.php' => config_path('perfwatch.php')]);

        if ($ui === 'inertia' && ! $this->pages($files)) {
            return self::FAILURE;
        }

        $this->newLine();
        $this->line("Pages: <info>{$ui}</info>. To pick another, set PERFWATCH_UI in .env.");
        $this->line('Next:');
        $this->line('  1. Set PERFWATCH_URL and PERFWATCH_TOKEN in .env.');
        $this->line('  2. Define the "viewPerfWatch" gate, or nobody can see the figures.');
        if ($ui === 'inertia') {
            $this->line('  3. Build your frontend: npm run build');
        }
        if ($ui === 'filament') {
            $this->line('  3. Add ->plugin(PerfWatchPlugin::make()) to your panel.');
        }
        $this->line('Then run: php artisan perfwatch:check');

        return self::SUCCESS;
    }

    private function pages(Filesystem $files): bool
    {
        $framework = $this->option('framework') ?? $this->framework($files);
        if (! in_array($framework, ['react', 'vue'], true)) {
            $this->error('Say which this app uses: --framework=react or --framework=vue.');

            return false;
        }

        // Older starter kits use "Pages", newer ones "pages". Read the real name: macOS can't tell them apart.
        $folders = is_dir(resource_path('js')) ? array_map('basename', $files->directories(resource_path('js'))) : [];
        $to = resource_path('js/'.(in_array('Pages', $folders, true) ? 'Pages' : 'pages').'/perfwatch');

        $from = __DIR__.'/../../resources/js/'.match (true) {
            $framework === 'vue' => 'vue',
            $files->exists(base_path('tsconfig.json')) => 'react',
            default => 'react-jsx',
        };

        $copy = [__DIR__.'/../../resources/css/perfwatch.css' => $to.'/perfwatch.css'];
        foreach ($files->allFiles($from) as $file) {
            $copy[$file->getPathname()] = $to.'/'.$file->getRelativePathname();
        }
        $this->put($files, $copy);

        return true;
    }

    private function framework(Filesystem $files): ?string
    {
        if (! $files->exists(base_path('package.json'))) {
            return null;
        }
        $package = json_decode($files->get(base_path('package.json')), true);
        $has = [];
        foreach (['dependencies', 'devDependencies'] as $list) {
            $has += is_array($package[$list] ?? null) ? $package[$list] : [];
        }

        return match (true) {
            isset($has['@inertiajs/react']) && ! isset($has['@inertiajs/vue3']) => 'react',
            isset($has['@inertiajs/vue3']) && ! isset($has['@inertiajs/react']) => 'vue',
            default => null,
        };
    }

    /** @param array<string, string> $copy */
    private function put(Filesystem $files, array $copy): void
    {
        foreach ($copy as $from => $to) {
            $name = ltrim(str_replace(base_path(), '', $to), '/');
            if ($files->exists($to) && ! $this->option('force') && $files->get($from) !== $files->get($to)) {
                $this->line("Kept    {$name} (yours differs; --force replaces it)");

                continue;
            }
            $files->ensureDirectoryExists(dirname($to));
            $files->copy($from, $to);
            $this->line("Written {$name}");
        }
    }
}
