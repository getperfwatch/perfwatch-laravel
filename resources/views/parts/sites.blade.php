{{-- $page: from Data\Pages::sites(). $live: drawn by Livewire. $action: where the form goes without Livewire, or null for no form. --}}
@foreach ($page['servers'] as $server)
    <section class="pw-stack" aria-label="{{ $server['label'] }}">
        @if (count($page['servers']) > 1)<h2>{{ $server['label'] }}</h2>@endif
        @if ($server['error'])
            @include('perfwatch::parts.error', ['error' => $server['error']])
        @elseif ($server['sites'] === [])
            <p class="pw-muted">There are no sites to show.</p>
        @else
            <ul class="pw-grid">
                @foreach ($server['sites'] as $site)
                    <li @if ($live) wire:key="{{ $server['name'] }}-{{ $site['id'] }}" @endif>@include('perfwatch::parts.card')</li>
                @endforeach
            </ul>
        @endif
        @include('perfwatch::parts.updated', ['stale' => $server['stale'], 'updated' => $server['updated']])
    </section>
@endforeach
