<?php

namespace PerfWatch\Laravel;

use Composer\InstalledVersions;
use InvalidArgumentException;

/** Works out which frontend draws the pages. */
final class Ui
{
    public const CHOICES = ['auto', 'blade', 'livewire', 'inertia', 'filament', 'none'];

    private const PACKAGES = [
        'filament' => 'filament/filament',
        'inertia' => 'inertiajs/inertia-laravel',
        'livewire' => 'livewire/livewire',
    ];

    /** @param array<string, bool>|null $installed For tests; looked up when null */
    public static function resolve(?string $choice, ?array $installed = null): string
    {
        $choice = strtolower(trim((string) $choice)) ?: 'auto';

        if (! in_array($choice, self::CHOICES, true)) {
            throw new InvalidArgumentException('PERFWATCH_UI must be one of: '.implode(', ', self::CHOICES).'.');
        }

        $has = fn (string $ui) => $installed !== null ? ($installed[$ui] ?? false) : InstalledVersions::isInstalled(self::PACKAGES[$ui]);

        if ($choice === 'auto') {
            foreach (array_keys(self::PACKAGES) as $ui) {
                if ($has($ui)) {
                    return $ui;
                }
            }

            return 'blade';
        }

        if (isset(self::PACKAGES[$choice]) && ! $has($choice)) {
            throw new InvalidArgumentException("PERFWATCH_UI is \"{$choice}\", but ".self::PACKAGES[$choice].' is not installed.');
        }

        return $choice;
    }
}
