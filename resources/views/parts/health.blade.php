@if ($health['lab'])
    <div><dt>Lab score</dt><dd>{{ $health['lab']['mobile'] }} mobile, {{ $health['lab']['desktop'] }} desktop</dd></div>
@endif
@if ($health['uptime'])
    <div><dt>Uptime, 30 days</dt><dd>{{ $health['uptime']['availability'] }} @include('perfwatch::parts.rating', ['rating' => $health['uptime']['state'], 'label' => $health['uptime']['label']])</dd></div>
@endif
@if ($health['accessibility'])
    <div><dt>Accessibility</dt><dd>Grade {{ $health['accessibility']['grade'] }}, {{ $health['accessibility']['standard'] }}</dd></div>
@endif
