@extends(config('perfwatch.layout'))
@section('title', $name ?: 'Website performance')
@section('content')
    @include('perfwatch::styles')
    <div class="pw pw-theme-{{ \PerfWatch\Laravel\Data\Links::theme() }} pw-stack">
        <p><a href="{{ route('perfwatch.sites') }}">All sites</a></p>
        <h1 class="pw-break">{{ $name ?: 'Website performance' }}</h1>
        @livewire('perfwatch-site', ['server' => $server, 'site' => $site])
    </div>
@endsection
