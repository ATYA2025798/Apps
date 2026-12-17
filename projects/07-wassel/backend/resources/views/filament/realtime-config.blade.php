{{-- Reverb connection for the dashboard (dispatch board, live map). Absent → pages keep polling. --}}
@if (config('broadcasting.default') === 'reverb' && auth()->user()?->isStaff())
    @php
        $c = config('broadcasting.connections.reverb', []);
        $rt = [
            'key' => $c['key'] ?? null,
            'host' => $c['client']['host'] ?? $c['options']['host'] ?? null,
            'port' => (int) ($c['client']['port'] ?? $c['options']['port'] ?? 8080),
            'scheme' => $c['client']['scheme'] ?? $c['options']['scheme'] ?? 'http',
            'authUrl' => url('/broadcasting/auth'),
            'csrf' => csrf_token(),
        ];
    @endphp
    <script>window.WASSEL_RT = @json($rt);</script>
    <script src="{{ asset('js/wassel-realtime.js') }}" defer></script>
@endif
