@props(['status'])
<span {{ $attributes->class('wz-word') }} @if ($status->isActive()) data-moving @elseif ($status->value === 'failed') data-failed @elseif ($status->value === 'delivered') data-done @endif>{{ $status->label() }}</span>
