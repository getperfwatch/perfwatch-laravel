@if ($page === null)
    @include('perfwatch::components.denied')
@else
    @include('perfwatch::styles')
    <div {{ $attributes->class(['pw', 'pw-theme-'.\PerfWatch\Laravel\Data\Links::theme(), 'pw-stack']) }}>
        @if ($page['error'])
            @include('perfwatch::parts.error', ['error' => $page['error']])
        @else
            @include('perfwatch::parts.card', ['site' => $page['site']])
            @includeWhen($page['stale'], 'perfwatch::parts.updated', ['stale' => $page['stale'], 'updated' => $page['updated']])
        @endif
    </div>
@endif
