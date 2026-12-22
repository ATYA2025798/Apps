{{-- An illustration, not live data: this page is public. --}}
<div class="ui-login" style="background: var(--ui-desk)">
    <p>{{ __('admin.stage.login') }}</p>
    <div class="ui-scene" data-scene></div>
    <script type="application/json" data-scene-state>{"level":0.7,"hot":true,"points":[[30,22],[26,9],[22,16]]}</script>
    <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
</div>
