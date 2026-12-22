{{-- An illustration, not live data: this page is public. --}}
<div class="ui-login" style="background: var(--ui-desk)">
    <p>{{ __('admin.stage.login') }}</p>
    <div class="ui-scene" data-scene></div>
    <script type="application/json" data-scene-state>{"bags":[{"id":1,"label":"O-","level":0.35,"critical":true},{"id":2,"label":"A+","level":1,"critical":false},{"id":3,"label":"B+","level":0.7,"critical":false},{"id":4,"label":"O+","level":1,"critical":false},{"id":5,"label":"AB-","level":0,"critical":false},{"id":6,"label":"B-","level":0.55,"critical":false}]}</script>
    <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
</div>
