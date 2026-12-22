{{-- The case of thirty volumes. Everything it shows is also in the list for screen readers. --}}
<div class="ui-floor" wire:ignore>
    <div class="ui-scene" data-scene></div>
    <div class="hq-tip" data-scene-tip aria-hidden="true"></div>
</div>
<script type="application/json" data-scene-state>@json($scene)</script>
<ul class="fi-sr-only">@foreach ($scene['notes'] as $note)<li>{{ $note }}</li>@endforeach</ul>
<script type="module" src="{{ asset('ui/scene.js') }}?v={{ filemtime(public_path('ui/scene.js')) }}"></script>
