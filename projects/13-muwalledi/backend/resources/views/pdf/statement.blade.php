<html><head><meta charset="utf-8">@include('pdf._style')</head><body>
@include('pdf._head', ['title' => __('muwalledi.receipt.statement_title').' — '.$subscriber->name.' ('.$subscriber->account_no.')'])
<table>
    <tr><td class="k">{{ __('admin.fields.line') }}</td><td>{{ $subscriber->line?->name }} — {{ $subscriber->line?->powerSource?->name }}</td></tr>
    <tr><td class="k">{{ __('admin.fields.billing_type') }}</td><td>{{ $subscriber->billing_type->label() }} · {{ $subscriber->category->label() }}</td></tr>
    <tr><td class="k">{{ __('admin.fields.balance') }}</td><td class="total {{ $balance > 0 ? 'debt' : 'paid' }}">{{ $currency->format($balance) }}</td></tr>
</table>
<h2>{{ __('admin.fields.entries') }}</h2>
<table>
    <tr><th>{{ __('admin.fields.date') }}</th><th>{{ __('admin.fields.description') }}</th><th>{{ __('admin.fields.debit') }}</th><th>{{ __('admin.fields.credit') }}</th><th>{{ __('admin.fields.balance') }}</th></tr>
    @forelse($lines as $l)
        <tr>
            <td class="ltr">{{ $l['date']->setTimezone(config('muwalledi.display_timezone'))->format('Y-m-d') }}</td>
            <td>{{ $l['type']->label() }} — {{ $l['description'] }}</td>
            <td class="debt">{{ $l['debit'] ? $currency->format($l['debit']) : '' }}</td>
            <td class="paid">{{ $l['credit'] ? $currency->format($l['credit']) : '' }}</td>
            <td>{{ $currency->format($l['balance']) }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">—</td></tr>
    @endforelse
</table>
</body></html>
