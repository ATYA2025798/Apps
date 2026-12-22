{{-- An illustration, not live data: this page is public. --}}
<div class="ui-login" style="background: var(--ui-desk)">
    <p>{{ __('admin.stage.login') }}</p>
    <div class="ui-scene" data-scene></div>
    <script type="application/json" data-scene-state>{"bays":[{"id":1,"label":"","kind":"carton","total":26,"low":1},{"id":2,"label":"","kind":"can","total":30,"low":0},{"id":3,"label":"","kind":"fruit","total":9,"low":1},{"id":4,"label":"","kind":"oil","total":24,"low":2},{"id":5,"label":"","kind":"drink","total":28,"low":0},{"id":6,"label":"","kind":"jug","total":22,"low":1}]}</script>
    <script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
</div>
