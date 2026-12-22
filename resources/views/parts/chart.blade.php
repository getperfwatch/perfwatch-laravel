<svg class="pw-chart" viewBox="0 0 {{ $chart['width'] }} {{ $chart['height'] }}" role="img" aria-label="{{ $chart['summary'] }}">
    <line class="pw-line-good" x1="0" x2="{{ $chart['width'] }}" y1="{{ $chart['good_y'] }}" y2="{{ $chart['good_y'] }}" />
    @if ($chart['poor_y'] !== null)
        <line class="pw-line-poor" x1="0" x2="{{ $chart['width'] }}" y1="{{ $chart['poor_y'] }}" y2="{{ $chart['poor_y'] }}" />
    @endif
    <path d="{{ $chart['path'] }}" />
    @foreach ($chart['dots'] as $dot)
        <circle cx="{{ $dot['x'] }}" cy="{{ $dot['y'] }}" r="3" />
    @endforeach
</svg>
<div class="pw-axis"><span>{{ $chart['from'] }}</span><span>{{ $chart['good_label'] }}</span><span>{{ $chart['to'] }}</span></div>
