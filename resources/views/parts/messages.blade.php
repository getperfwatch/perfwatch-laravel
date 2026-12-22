@if ($items !== [])
    <section class="pw-card">
        <h2>{{ $title }}</h2>
        <ul class="pw-list">
            @foreach ($items as $item)
                <li class="pw-break"><strong>{{ $item['title'] }}</strong>@if ($item['detail'])<br>{{ $item['detail'] }}@endif @if ($item['since'])<br><span class="pw-muted">Since {{ $item['since'] }}</span>@endif</li>
            @endforeach
        </ul>
    </section>
@endif
