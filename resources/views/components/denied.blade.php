{{-- Nothing for visitors. While developing, say why. --}}
@if (config('app.debug') && app()->environment('local'))
    <p>PerfWatch: nothing to show. There is no such site, or the "viewPerfWatch" gate doesn't allow this user.</p>
@endif
