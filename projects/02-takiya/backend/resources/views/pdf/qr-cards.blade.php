@include('pdf._style')
<style>
    @page { margin: 8mm; }
    table.cards { border-collapse: separate; border-spacing: 4mm; width: 100%; }
    td.card { width: 50%; height: 62mm; border: 1px dashed #A59A96; padding: 3mm 4mm; vertical-align: top; border-bottom: 1px dashed #A59A96; }
    .org { color: #C2410C; font-weight: bold; font-size: 10pt; }
    .name { font-size: 15pt; font-weight: bold; margin-top: 2mm; }
    .meta { color: #6B605D; font-size: 9.5pt; line-height: 1.5; }
    .card-no { font-size: 15pt; font-weight: bold; color: #1D1715; direction: ltr; }
    .note { font-size: 7.5pt; color: #6B605D; }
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
                                <div class="org">{{ $org }}</div>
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
