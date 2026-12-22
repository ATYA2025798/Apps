{{-- An illustration, not live data: this page is public. --}}
<div class="ui-login" style="background: var(--ui-desk)">
    <p>{{ __('admin.stage.login') }}</p>
    <div class="ui-scene" data-scene></div>
    <script type="application/json" data-scene-state>{"doctors":[{"id":1,"number":12,"status":"serving","waiting":[13,15,14,16,17,18]},{"id":2,"number":8,"status":"called","waiting":[9,10,11,12]}]}</script>
    <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
</div>
