@if ($stale)
    <p class="pw-note" role="status">PerfWatch can't be reached right now. These are the last known figures{{ $updated ? ', from '.$updated : '' }}.</p>
@elseif ($updated)
    <p class="pw-muted">Updated {{ $updated }}</p>
@endif
