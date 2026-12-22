<?php

namespace PerfWatch\Laravel\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Auth\Access\Gate;
use InvalidArgumentException;
use PerfWatch\Laravel\PerfWatchException;
use PerfWatch\Laravel\PerfWatchManager;
use PerfWatch\Laravel\Ui;
use Symfony\Component\Console\Formatter\OutputFormatter;

class CheckCommand extends Command
{
    protected $signature = 'perfwatch:check';

    protected $description = 'Check the connection to PerfWatch, and that the pages are set up';

    public function handle(PerfWatchManager $perfwatch, Gate $gate): int
    {
        $ok = true;

        foreach ($perfwatch->serverNames() as $name) {
            try {
                $status = $perfwatch->server($name)->status();
                $this->line("<info>{$name}</info>: connected, ".(int) $status->get('token.sites').' site(s)'.($status->stale ? ' (from the cache: PerfWatch can\'t be reached right now)' : '').'.');
                $ok = $ok && ! $status->stale;

                $expires = $status->get('token.expires_at');
                if (is_string($expires) && ($time = strtotime($expires)) !== false && $time < time() + 86400 * 14) {
                    $this->warn('  The token expires on '.gmdate('j M Y', $time).'. Create a new one in PerfWatch.');
                }
            } catch (PerfWatchException $e) {
                $ok = false;
                // Printed as plain text: the message may come from another server.
                $this->line("{$name}: ".OutputFormatter::escape((string) preg_replace('/[\x00-\x1f\x7f]/', ' ', $e->getMessage()))." ({$e->errorCode})", 'error');
            }
        }

        try {
            $ui = Ui::resolve(config('perfwatch.ui'));
            $this->line("Pages: <info>{$ui}</info>".match ($ui) {
                'none' => ', so none are added.',
                'filament' => ', in each panel with ->plugin(PerfWatchPlugin::make()).',
                default => ', at '.url((string) config('perfwatch.path')).'.',
            });
        } catch (InvalidArgumentException $e) {
            $ok = false;
            $this->error($e->getMessage());
        }

        if (! $gate->has('viewPerfWatch')) {
            $this->warn('Nobody can see the figures yet: define the "viewPerfWatch" gate. See "Say who can see it" in the README.');
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
