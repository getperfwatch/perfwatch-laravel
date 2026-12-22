@extends(config('perfwatch.layout'))
@section('title', 'Website performance')
@section('content')
    @include('perfwatch::styles')
    <div class="pw pw-theme-{{ \PerfWatch\Laravel\Data\Links::theme() }} pw-stack">
        <h1>Website performance</h1>
        @livewire('perfwatch-sites')
    </div>
@endsection
