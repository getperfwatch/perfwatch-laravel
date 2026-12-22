<div class="pw pw-theme-{{ $theme }} pw-stack">
    @if ($page === null)
        @include('perfwatch::components.denied')
    @else
        @include('perfwatch::styles')
        <div class="pw-form">
            @include('perfwatch::parts.select', ['label' => 'Period', 'name' => 'range', 'options' => $page['ranges'], 'value' => $page['range'], 'live' => true])
            @include('perfwatch::parts.select', ['label' => 'Device', 'name' => 'device', 'options' => $page['devices'], 'value' => $page['device'], 'live' => true])
        </div>
        <div class="pw-stack" wire:loading.class="pw-busy">@include('perfwatch::parts.site', ['live' => true, 'url' => null])</div>
    @endif
</div>
