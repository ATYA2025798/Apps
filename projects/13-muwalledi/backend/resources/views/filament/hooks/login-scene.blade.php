{{-- An illustration, not live data: this page is public. --}}
<div class="mw-login">
    <p>{{ __('admin.network.login') }}</p>
    <div class="mw-scene" data-mw-scene></div>
    <script type="application/json" data-mw-scene-state>{"sources":[{"id":1,"type":"diesel","on":true,"lines":[{"id":1,"houses":8},{"id":2,"houses":7}]},{"id":2,"type":"solar","on":true,"lines":[{"id":3,"houses":8}]}]}</script>
    <script type="module" src="{{ asset('mw/network-scene.js') }}?v={{ filemtime(public_path('mw/network-scene.js')) }}"></script>
</div>
