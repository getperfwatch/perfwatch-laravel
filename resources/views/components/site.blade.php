@if ($page === null)
    @include('perfwatch::components.denied')
@else
    @include('perfwatch::styles')
    <div {{ $attributes->class(['pw', 'pw-theme-'.\PerfWatch\Laravel\Data\Links::theme(), 'pw-stack']) }}>
        @include('perfwatch::parts.site', ['live' => false, 'url' => null])
    </div>
@endif
