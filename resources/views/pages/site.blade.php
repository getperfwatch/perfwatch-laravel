@extends(config('perfwatch.layout'))
@section('title', $page['name'] ?: 'Website performance')
@section('content')
    @include('perfwatch::styles')
    <div class="pw pw-theme-{{ \PerfWatch\Laravel\Data\Links::theme() }} pw-stack">
        <p><a href="{{ route('perfwatch.sites', ['range' => $page['range']]) }}">All sites</a></p>
        <div class="pw-head">
            <div class="pw-break"><h1>{{ $page['name'] ?: 'Website performance' }}</h1><p class="pw-muted">{{ $page['origin'] }}</p></div>
            <form class="pw-form" method="get" action="{{ route('perfwatch.site', ['server' => $page['server'], 'site' => $page['id']]) }}">
                <input type="hidden" name="metric" value="{{ $page['metric'] }}">
                @include('perfwatch::parts.select', ['label' => 'Period', 'name' => 'range', 'options' => $page['ranges'], 'value' => $page['range'], 'live' => false])
                @include('perfwatch::parts.select', ['label' => 'Device', 'name' => 'device', 'options' => $page['devices'], 'value' => $page['device'], 'live' => false])
                <button class="pw-button" type="submit">Show</button>
            </form>
        </div>
        @include('perfwatch::parts.site', ['live' => false, 'url' => fn (array $query) => route('perfwatch.site', ['server' => $page['server'], 'site' => $page['id']] + array_filter($query))])
    </div>
@endsection
