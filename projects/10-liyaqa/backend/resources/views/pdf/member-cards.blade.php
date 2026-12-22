@include('pdf._style')
<style>
    @page { margin: 8mm; }
    .cards { border-collapse: separate; border-spacing: 4mm; }
    .card { width: 50%; height: 62mm; border: .3mm solid #1B2A21; }
    .gym { background: #1B2A21; color: #FFFFFF; font-size: 12pt; font-weight: bold; padding: 2.6mm 4mm; }
    .no { font-size: 19pt; font-weight: bold; line-height: 1.75; }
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
                        <table>
                            <tr><td class="gym" colspan="2">{{ $gym }}</td></tr>
                            {{-- One plate of lime under the name: the card opens the door. --}}
                            <tr><td colspan="2" style="background:#A3E635; font-size:1pt; line-height:1.4mm; height:1.4mm">&nbsp;</td></tr>
                            <tr>
                                <td style="padding:3mm 4mm 0 0; line-height:1.75">
                                    <span style="font-size:13pt; font-weight:bold">{{ $m->name }}</span><br>
                                    <span class="no">{{ $m->membership_no }}</span><br>
                                    <span style="font-size:10pt; line-height:1.7">{{ $m->section?->name }}</span>
                                    @if ($s)<br><span class="mute" style="font-size:9pt; line-height:1.9">الاشتراك حتى &#8234;{{ $s->end_date }}&#8236;</span>@endif
                                    <br><span class="mute" style="font-size:7.5pt">أبرز البطاقة أو تطبيق لياقة عند الاستقبال<br>&#8234;{{ $phone }}&#8236;</span>
                                </td>
                                <td style="width:40mm; padding:4mm 0 0 4mm; text-align:left"><img src="{{ $card['qr'] }}" style="width:36mm; height:36mm" /></td>
                            </tr>
                        </table>
                    </td>
                @endforeach
                @if ($row->count() === 1)<td style="width:50%"></td>@endif
            </tr>
        @endforeach
    </table>
@endforeach