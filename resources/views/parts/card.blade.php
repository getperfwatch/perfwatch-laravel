<div class="pw-card">
    <div class="pw-top">
        <div class="pw-break">
            <h3>@if ($site['url'])<a href="{{ $site['url'] }}">{{ $site['name'] }}</a>@else{{ $site['name'] }}@endif</h3>
            <p class="pw-muted">{{ $site['origin'] }}</p>
        </div>
        @include('perfwatch::parts.rating', ['rating' => $site['assessment'], 'label' => $site['assessment_label']])
    </div>
    <dl class="pw-metrics">
        @foreach ($site['metrics'] as $metric)
            <div>
                <dt><abbr title="{{ $metric['name'] }}">{{ $metric['short'] }}</abbr></dt>
                <dd><span class="pw-value">{{ $metric['value'] }}</span><br>@include('perfwatch::parts.rating', ['rating' => $metric['rating'], 'label' => $metric['rating_label']])</dd>
            </div>
        @endforeach
    </dl>
    <dl class="pw-metrics">@include('perfwatch::parts.health', ['health' => $site['health']])</dl>
    <p class="pw-muted">{{ $site['views'] }} page views @if ($site['notices']) · {{ $site['notices'] }} {{ $site['notices'] === 1 ? 'notice' : 'notices' }} @endif</p>
</div>
