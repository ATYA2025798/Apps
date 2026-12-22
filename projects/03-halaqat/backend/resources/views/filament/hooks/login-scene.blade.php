{{-- An illustration, not live data: this page is public. --}}
<div class="ui-login" style="background: var(--ui-desk)">
    <p>{{ __('admin.stage.login') }}</p>
    <div class="ui-scene" data-scene></div>
    <script type="application/json" data-scene-state>{"juz":[[0.18,0],[0.1,0],[0.06,0],[0.05,0],[0.05,0],[0.04,0],[0.06,0],[0.05,0],[0.08,0],[0.1,0],[0.12,0.03],[0.16,0.04],[0.2,0],[0.24,0.05],[0.3,0.08],[0.34,0],[0.4,0.1],[0.46,0.06],[0.5,0],[0.56,0.12],[0.6,0.1],[0.68,0],[0.74,0.16],[0.78,0.08],[0.84,0],[0.88,0.2],[0.92,0.12],[0.95,0],[0.98,0.24],[1,0.14]]}</script>
    <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
</div>
