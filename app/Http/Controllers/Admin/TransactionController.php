<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\XlsxExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/** FR-ADM-04: Monitoring seluruh transaksi lintas toko + Export Global PDF & Excel (.xlsx). */
class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $transactions = Transaction::with(['user', 'orders.store'])
            ->when($status, fn ($q) => $q->where('payment_status', $status))
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('invoice_number', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($u) => $u->where('username', 'like', "%{$search}%"))))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summary = Transaction::selectRaw('payment_status, COUNT(*) as total, SUM(grand_total) as amount')
            ->groupBy('payment_status')->get()->keyBy('payment_status');

        return view('admin.transactions.index', compact('transactions', 'status', 'search', 'summary'));
    }

    public function export(Request $request): Response
    {
        $status = $request->query('status');
        $search = $request->query('search');
        $format = $request->query('format', 'xlsx');

        $transactions = Transaction::with(['user', 'orders.store', 'voucher'])
            ->when($status, fn ($q) => $q->where('payment_status', $status))
            ->when($search, fn ($q) => $q->where(fn ($w) => $w
                ->where('invoice_number', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($u) => $u->where('username', 'like', "%{$search}%"))))
            ->latest('id')
            ->get();

        $filename = 'laporan-transaksi-global-'.now()->format('Ymd-His');

        if ($format === 'pdf') {
            return Pdf::loadView('admin.transactions.pdf', compact('transactions', 'status'))
                ->setPaper('a4', 'landscape')
                ->download($filename.'.pdf');
        }

        $rows = $transactions->map(fn ($t) => [
            $t->created_at->format('Y-m-d H:i'),
            $t->invoice_number,
            $t->user->displayName().' (@'.$t->user->username.')',
            $t->orders->map(fn ($o) => $o->store->store_name)->join(', '),
            $t->paymentMethodLabel(),
            $t->statusLabel(),
            (float) $t->total_product_price,
            (float) $t->total_shipping_cost,
            (float) $t->discount_amount,
            (float) $t->grand_total,
        ])->all();

        $binary = XlsxExporter::generate(
            'Transaksi Global',
            ['Tanggal', 'Invoice', 'Pembeli', 'Toko Terlibat', 'Metode', 'Status', 'Total Produk (Rp)', 'Total Ongkir (Rp)', 'Diskon (Rp)', 'Grand Total (Rp)'],
            $rows
        );

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'.xlsx"',
        ]);
    }

    public function show(Transaction $transaction): View
    {
        $transaction->load(['user', 'voucher', 'orders.items', 'orders.store']);

        return view('admin.transactions.show', ['trx' => $transaction]);
    }
}
