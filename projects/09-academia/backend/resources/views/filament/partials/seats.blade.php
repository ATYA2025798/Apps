{{-- A hall seen from above: one square per seat. kind = here (amber, attended) or taken (indigo, sold). --}}
<span class="ac-seats" data-kind="{{ $kind ?? 'here' }}" aria-hidden="true">@for ($i = 0; $i < min(60, $all); $i++)<i @if ($i < $filled) data-on @endif></i>@endfor</span>
