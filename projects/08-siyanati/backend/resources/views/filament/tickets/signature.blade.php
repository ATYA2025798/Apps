@if ($getState())
    <img src="{{ $getState() }}" alt="{{ __('admin.fields.signature') }}" style="max-height:90px;background:#fff;border:1px solid #E2E8F0;border-radius:8px;padding:4px">
@else
    <p class="text-sm text-gray-500">—</p>
@endif
