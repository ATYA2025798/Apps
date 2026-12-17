<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Queries\SalesReport;
use App\Services\Pdf\PdfRenderer;
use App\Support\Qty;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/** Daily / monthly sales & profit report as PDF (mPDF, Arabic) or Excel (.xlsx). Owner only (route gate). */
class ReportExportController extends Controller
{
    /** @return array{0: string, 1: string} */
    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $today = now('Asia/Gaza')->toDateString();

        return [$data['from'] ?? $today, $data['to'] ?? ($data['from'] ?? $today)];
    }

    /** @return array<string, mixed> */
    public static function data(int $shopId, string $from, string $to): array
    {
        $r = app(SalesReport::class);

        return [
            'from' => $from,
            'to' => $to,
            'summary' => $r->summary($shopId, $from, $to),
            'days' => $r->byDay($shopId, $from, $to),
            'top' => $r->topProducts($shopId, $from, $to, 20),
            'outstanding' => $r->outstandingDebtMinor($shopId),
        ];
    }

    public function pdf(Request $request, PdfRenderer $pdf): Response
    {
        [$from, $to] = $this->range($request);
        $user = $request->user();
        $bytes = $pdf->render('pdf.report', self::data($user->shop_id, $from, $to) + ['shop' => $user->shop]);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="dukkani-report-'.$from.'_'.$to.'.pdf"',
        ]);
    }

    public function xlsx(Request $request): BinaryFileResponse
    {
        [$from, $to] = $this->range($request);
        $d = self::data($request->user()->shop_id, $from, $to);
        $s = $d['summary'];
        $m = fn (int $minor) => round($minor / 100, 2);
        $path = tempnam(sys_get_temp_dir(), 'dk').'.xlsx';
        (new SimpleXlsx)
            ->sheet(__('admin.report.summary'), [
                [__('admin.report.period'), $from.' → '.$to],
                [__('admin.report.sales_count'), $s['sales_count']],
                [__('admin.report.revenue'), $m($s['revenue_minor'])],
                [__('admin.report.cost'), $m($s['cost_minor'])],
                [__('admin.report.profit'), $m($s['profit_minor'])],
                [__('admin.report.discount'), $m($s['discount_minor'])],
                [__('admin.report.cash'), $m($s['cash_minor'])],
                [__('admin.report.app'), $m($s['app_minor'])],
                [__('admin.report.debt'), $m($s['debt_minor'])],
                [__('admin.report.collected'), $m($s['debt_collected_minor'])],
                [__('admin.report.outstanding'), $m($d['outstanding'])],
            ])
            ->sheet(__('admin.report.by_day'), array_merge(
                [[__('admin.report.date'), __('admin.report.sales_count'), __('admin.report.revenue'), __('admin.report.profit')]],
                array_map(fn ($r) => [$r['date'], $r['sales_count'], $m($r['revenue_minor']), $m($r['profit_minor'])], $d['days']),
            ))
            ->sheet(__('admin.report.top_products'), array_merge(
                [[__('admin.report.product'), __('admin.report.qty'), __('admin.report.revenue'), __('admin.report.profit')]],
                array_map(fn ($r) => [$r['name'], (float) Qty::display(Qty::fromMilli($r['qty_milli'])), $m($r['revenue_minor']), $m($r['profit_minor'])], $d['top']),
            ))
            ->save($path);

        return response()->download($path, 'dukkani-report-'.$from.'_'.$to.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }
}
