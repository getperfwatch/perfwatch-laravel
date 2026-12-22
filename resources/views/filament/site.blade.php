<x-filament-panels::page>
    @livewire('perfwatch-site', ['server' => $server, 'site' => (int) $site, 'panel' => filament()->getCurrentPanel()?->getId()])
</x-filament-panels::page>
