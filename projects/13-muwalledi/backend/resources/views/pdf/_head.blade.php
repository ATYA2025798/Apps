<div class="head">
    <table><tr>
        <td style="border:0"><span class="brand">{{ $business }}</span><br><span class="muted">{{ $title }}</span></td>
        <td style="border:0; text-align:left" class="muted">{{ now()->setTimezone(config('muwalledi.display_timezone'))->format('Y-m-d H:i') }}</td>
    </tr></table>
</div>
