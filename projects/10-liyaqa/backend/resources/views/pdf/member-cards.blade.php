@include('pdf._style')
<style>
    @page { margin: 8mm; }
    table.cards { border-collapse: separate; border-spacing: 4mm; width: 100%; }
    td.card { width: 50%; height: 60mm; border: 1.5px solid #15803D; border-radius: 4mm; padding: 3mm 4mm; vertical-align: top; background: #F7FEE7; }
    .gym { color: #15803D; font-weight: bold; font-size: 12pt; }
    .name { font-size: 13pt; font-weight: bold; margin-top: 2mm; }
    .meta { color: #4B5563; font-size: 9.5pt; line-height: 1.5; }
    .no { font-size: 15pt; font-weight: bold; color: #111827; direction: ltr; }
    .note { font-size: 7.5pt; color: #4B5563; }
</style>
@foreach ($pages as $page)
    @if (! $loop->first)<pagebreak />@endif
    <table class="cards">
        @foreach ($page->values()->chunk(2) as $row)
            <tr>
                @foreach ($row as $card)
                    @php($m = $card['member'])
                    @php($s = $card['subscription'])
                    <td class="card">
                        <table style="width:100%; border:0;"><tr>
                            <td style="border:0; padding:0; vertical-align:top;">
                                <div class="gym">{{ $gym }}</div>
                                <div class="name">{{ $m->name }}</div>
                                <div class="meta">
                                    رقم العضوية: <span class="no">{{ $m->membership_no }}</span><br>
                                    القسم: {{ $m->section?->name }}<br>
                                    @if ($s) الاشتراك حتى: <span class="ltr">{{ $s->end_date }}</span> @endif
                                </div>
                                <div class="note">أبرز البطاقة (أو تطبيق لياقة) عند الاستقبال · {{ $phone }}</div>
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
