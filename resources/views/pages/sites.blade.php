@extends(config('perfwatch.layout'))
@section('title', 'Website performance')
@section('content')
    @include('perfwatch::styles')
    <div class="pw pw-theme-{{ \PerfWatch\Laravel\Data\Links::theme() }} pw-stack">
        <div class="pw-head">
            <h1>Website performance</h1>
            <form class="pw-form" method="get" action="{{ route('perfwatch.sites') }}">
                @include('perfwatch::parts.select', ['label' => 'Period', 'name' => 'range', 'options' => $page['ranges'], 'value' => $page['range'], 'live' => false])
                <button class="pw-button" type="submit">Show</button>
            </form>
        </div>
        @include('perfwatch::parts.sites', ['live' => false])
    </div>
@endsection
