{{-- $page: from Data\Pages::site(). $live: drawn by Livewire. $url: a closure from query values to an address, without Livewire. --}}
@if ($page['error'])
    @include('perfwatch::parts.error', ['error' => $page['error']])
@else
    <p>
        @include('perfwatch::parts.rating', ['rating' => $page['assessment'], 'label' => 'Core Web Vitals: '.$page['assessment_label']])
        <span class="pw-muted">{{ $page['views'] }} page views @if ($page['dashboard_url']) · <a href="{{ $page['dashboard_url'] }}" target="_blank" rel="noopener noreferrer">Open in PerfWatch</a>@endif</span>
    </p>
    @if ($page['too_few_views'])
        <p class="pw-note">There are fewer than 10 page views here, so there are no figures to show.</p>
    @endif
    <div class="pw-tiles" role="group" aria-label="Choose a metric">
        @foreach ($page['metrics'] as $metric)
            @if ($live)
                <button type="button" class="pw-tile" wire:click="$set('metric', '{{ $metric['key'] }}')" @if ($metric['key'] === $page['metric']) aria-current="true" @endif>
            @elseif ($url)
                <a class="pw-tile" href="{{ $url(['metric' => $metric['key'], 'range' => $page['range'], 'device' => $page['device']]) }}" @if ($metric['key'] === $page['metric']) aria-current="true" @endif>
            @else
                <div class="pw-tile">
            @endif
                <span class="pw-muted">{{ $metric['name'] }}</span>
                <span class="pw-value">{{ $metric['value'] }}</span>
                @include('perfwatch::parts.rating', ['rating' => $metric['rating'], 'label' => $metric['rating_label']])
                @if ($metric['change'])<span class="pw-muted">{{ $metric['change'] }}</span>@endif
            {!! $live ? '</button>' : ($url ? '</a>' : '</div>') !!}
        @endforeach
    </div>
    <section class="pw-card">
        <h2>{{ strtoupper($page['metric']) }} over time</h2>
        @if ($page['detail']['error'])
            @include('perfwatch::parts.error', ['error' => $page['detail']['error']])
        @else
            @if ($page['detail']['chart'])
                @include('perfwatch::parts.chart', ['chart' => $page['detail']['chart']])
            @else
                <p class="pw-muted">There are no figures for this period.</p>
            @endif
            @if ($page['detail']['rows'] !== [])
                <div class="pw-scroll" tabindex="0" role="region" aria-label="{{ strtoupper($page['metric']) }} by page type">
                    <table>
                        <thead><tr><th scope="col">Page type</th><th scope="col">Rating</th><th scope="col" class="pw-number">{{ strtoupper($page['metric']) }}</th><th scope="col" class="pw-number">Page views</th></tr></thead>
                        <tbody>
                            @foreach ($page['detail']['rows'] as $row)
                                <tr><td class="pw-break">{{ $row['label'] }}</td><td>@include('perfwatch::parts.rating', ['rating' => $row['rating'], 'label' => $row['rating_label']])</td><td class="pw-number">{{ $row['value'] }}</td><td class="pw-number">{{ $row['views'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if ($page['detail']['rows_left_out'])
                <p class="pw-muted">{{ $page['detail']['rows_left_out'] }} more left out, with fewer than 10 page views each.</p>
            @endif
        @endif
    </section>
    <section class="pw-card" aria-label="Checks"><h2>Checks</h2><dl class="pw-metrics">@include('perfwatch::parts.health', ['health' => $page['health']])</dl></section>
    @include('perfwatch::parts.messages', ['title' => 'Needs attention', 'items' => $page['notices']])
    @include('perfwatch::parts.messages', ['title' => 'Insights', 'items' => $page['insights']])
    @if ($page['releases']['error'] || $page['releases']['rows'] !== [])
        <section class="pw-card">
            <h2>Releases</h2>
            @if ($page['releases']['error'])
                @include('perfwatch::parts.error', ['error' => $page['releases']['error']])
            @else
                <ul class="pw-list">
                    @foreach ($page['releases']['rows'] as $release)
                        <li class="pw-break"><strong>{{ $release['name'] }}</strong> @include('perfwatch::parts.rating', ['rating' => $release['verdict'], 'label' => $release['verdict_label']])<br><span class="pw-muted">{{ $release['at'] }}</span></li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
    @if ($page['reports']['error'] || $page['reports']['rows'] !== [])
        <section class="pw-card">
            <h2>Monthly reports</h2>
            @if ($page['reports']['error'])
                @include('perfwatch::parts.error', ['error' => $page['reports']['error']])
            @else
                <p class="pw-muted">These open in PerfWatch, so you need a login there.</p>
                <ul class="pw-tiles">
                    @foreach ($page['reports']['rows'] as $report)
                        <li><a href="{{ $report['url'] }}" target="_blank" rel="noopener noreferrer">{{ $report['label'] }}</a></li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
    @include('perfwatch::parts.updated', ['stale' => $page['stale'], 'updated' => $page['updated']])
@endif
