<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\PaymentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** FR-TRX-02 & FR-TRX-03: Instruksi bayar, simulasi sandbox, dan bukti transaksi. */
class PaymentController extends Controller
{
    public function __construct(private PaymentService $payment) {}

    private function findOwned(Request $request, string $invoice): Transaction
    {
        $trx = Transaction::findBySlug($invoice);
        abort_unless($trx && $trx->user_id === $request->user()->id, 404);

        return $trx;
    }

    public function show(Request $request, string $invoice): View
    {
        $trx = $this->findOwned($request, $invoice);

        // Tandai expired otomatis bila sudah lewat batas waktu saat dibuka
        if ($trx->payment_status === 'pending' && $trx->expires_at->isPast()) {
            $this->payment->markFailed($trx, 'expired');
            $trx->refresh();
        }

        $trx->load(['orders.items', 'orders.store', 'voucher', 'user']);

        return view('payment.show', [
            'trx' => $trx,
            'midtrans' => $this->payment->isMidtransEnabled(),
            'canSimulate' => $this->payment->simulationAllowed(),
        ]);
    }

    public function invoicePdf(Request $request, string $invoice): Response
    {
        $trx = $this->findOwned($request, $invoice);
        abort_unless($trx->payment_status === 'paid', 403, 'Invoice PDF hanya tersedia untuk transaksi yang sudah lunas.');
        $trx->load(['orders.items', 'orders.store', 'voucher', 'user']);

        $pdf = Pdf::loadView('payment.invoice-pdf', ['trx' => $trx])->setPaper('a4', 'portrait');

        return $pdf->download('invoice-'.$trx->invoiceSlug().'.pdf');
    }

    public function checkStatus(Request $request, string $invoice): RedirectResponse
    {
        $trx = $this->findOwned($request, $invoice);
        $res = $this->payment->syncStatus($trx);

        return back()->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function simulate(Request $request, string $invoice): RedirectResponse
    {
        abort_unless($this->payment->simulationAllowed(), 403, 'Simulasi pembayaran tidak tersedia di mode produksi.');

        $trx = $this->findOwned($request, $invoice);
        $data = $request->validate(['action' => ['required', 'in:paid,expired,failed']]);

        if (! $this->payment->simulate($trx, $data['action'])) {
            return back()->with('error', 'Status pembayaran sudah tidak dapat diubah.');
        }

        $messages = [
            'paid' => 'Pembayaran berhasil! Pesanan diteruskan ke penjual.',
            'expired' => 'Simulasi: pembayaran kadaluarsa. Stok produk telah dikembalikan.',
            'failed' => 'Simulasi: pembayaran gagal. Stok produk telah dikembalikan.',
        ];

        return back()->with($data['action'] === 'paid' ? 'success' : 'error', $messages[$data['action']]);
    }
}
