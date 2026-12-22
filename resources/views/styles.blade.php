@once
<style @if ($pwNonce = \Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ $pwNonce }}" @endif>{!! file_get_contents(\PerfWatch\Laravel\PerfWatchServiceProvider::CSS) !!}</style>
@endonce
