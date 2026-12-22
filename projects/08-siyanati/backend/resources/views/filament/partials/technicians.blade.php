{{-- One small phone per open ticket: the load is visible before the number is read. --}}
<div class="sy-scroll">
    <table class="sy-table">
        <thead><tr>
            <th>{{ __('admin.fields.technician') }}</th><th>{{ __('admin.widgets.open_tickets') }}</th><th>{{ __('admin.widgets.repaired') }}</th><th>{{ __('admin.widgets.avg_hours') }}</th>
        </tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td>{{ $r['name'] }}</td>
                <td><span class="sy-load">{{ $r['open'] }}<span aria-hidden="true">@for ($i = 0; $i < min(24, $r['open']); $i++)<i></i>@endfor</span></span></td>
                <td>{{ $r['repaired'] }}</td>
                <td>{{ $r['avg_hours'] ?? __('admin.widgets.no_repairs') }}</td>
            </tr>
        @empty
            <tr><td colspan="4">{{ __('admin.widgets.no_technicians') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
