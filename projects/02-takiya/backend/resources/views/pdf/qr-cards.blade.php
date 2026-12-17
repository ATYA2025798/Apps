@include('pdf._style')
<style>
    @page { margin: 8mm; }
    table.cards { border-collapse: separate; border-spacing: 4mm; width: 100%; }
    td.card { width: 50%; height: 62mm; border: 1.5px dashed #C2410C; border-radius: 4mm; padding: 3mm 4mm; vertical-align: top; border-bottom: 1.5px dashed #C2410C; }
    .org { color: #C2410C; font-weight: bold; font-size: 12pt; }
    .name { font-size: 13pt; font-weight: bold; margin-top: 2mm; }
    .meta { color: #6B5B52; font-size: 9.5pt; line-height: 1.5; }
    .card-no { font-size: 15pt; font-weight: bold; color: #92400E; direction: ltr; }
    .note { font-size: 7.5pt; color: #6B5B52; }
</style>
@foreach ($pages as $page)
    @if (! $loop->first)<pagebreak />@endif
    <table class="cards">
        @foreach ($page->values()->chunk(2) as $row)
            <tr>
                @foreach ($row as $card)
                    @php($h = $card['household'])
                    <td class="card">
                        <table style="width:100%; border:0;"><tr>
                            <td style="border:0; padding:0; vertical-align:top;">
                                <div class="org">{{ $org }} — تكية</div>
                                <div class="name">{{ $h->head_name }}</div>
                                <div class="meta">
                                    رقم البطاقة: <span class="card-no">{{ $h->card_number }}</span><br>
                                    عدد الأفراد: {{ $h->members_count }}<br>
                                    نقطة التوزيع: {{ $h->defaultPoint?->name }}
                                </div>
                                <div class="note">أبرز هذه البطاقة عند الاستلام. لا تشاركها مع غيرك.</div>
                            </td>
                            <td style="border:0; padding:0; width:36mm; text-align:center; vertical-align:middle;">
                                <img src="{{ $card['qr'] }}" style="width:34mm; height:34mm;" />
                            </td>
                        </tr></table>
                    </td>
                @endforeach
                @if ($row->count() === 1)<td style="width:50%; border:0;"></td>@endif
            </tr>
        @endforeach
    </table>
@endforeach
