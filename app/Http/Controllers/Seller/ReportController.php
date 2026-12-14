<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Services\SalesReportService;
use App\Services\XlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** FR-SEL-04: Laporan penjualan harian / bulanan / tahunan / rentang tanggal + export PDF & Excel. */
class ReportController extends Controller
{
    public function __construct(private SalesReportService $reports) {}

    private function build(Request $request): array
    {
        $request->validate([
            'period' => ['nullable', 'in:daily,monthly,yearly,custom'],
            'date' => ['nullable', 'date'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $period = $request->query('period', 'monthly');
        $range = $this->reports->range($period, $request->query('date'), $request->query('start_date'), $request->query('end_date'));
        $store = $request->user()->store;

        return array_merge($this->reports->report($store, $range), compact('period', 'range', 'store'));
    }

    public function index(Request $request): View
    {
        return view('seller.reports.index', $this->build($request));
    }

    public function export(Request $request): Response
    {
        $data = $this->build($request);
        $format = $request->query('format', 'pdf');
        $filename = 'laporan-penjualan-'.$data['range']['start']->format('Ymd').'-'.$data['range']['end']->format('Ymd');

        if ($format === 'xlsx' || $format === 'excel') {
            $rows = $data['orders']->map(fn ($o) => [
                $o->created_at->format('Y-m-d H:i'),
                $o->orderCode(),
                $o->address_snapshot['recipient_name'] ?? '-',
                $o->items->map(fn ($i) => $i->product_name_snapshot.' (x'.$i->quantity.')')->join('; '),
                (int) $o->items->sum('quantity'),
                $o->statusLabel(),
                (float) $o->subtotal,
                (float) $o->shipping_cost,
            ])->all();
            $rows[] = ['TOTAL', $data['summary']['order_count'].' pesanan', '', '', (int) $data['summary']['item_count'], '', (float) $data['summary']['revenue'], (float) $data['summary']['shipping']];

            $binary = XlsxExporter::generate(
                'Laporan Penjualan',
                ['Tanggal', 'Kode Pesanan', 'Penerima', 'Daftar Produk', 'Total Item', 'Status', 'Subtotal (Rp)', 'Ongkir (Rp)'],
                $rows
            );

            return response($binary, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$filename.'.xlsx"',
            ]);
        }

        return Pdf::loadView('seller.reports.pdf', $data)->setPaper('a4', 'portrait')->download($filename.'.pdf');
    }
}
