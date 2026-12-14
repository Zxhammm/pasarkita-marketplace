<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payment) {}

    public function methods(): JsonResponse
    {
        return response()->json(['data' => $this->payment->methods()]);
    }

    /** Callback resmi Midtrans dengan verifikasi SHA-512 signature_key. */
    public function webhook(Request $request): JsonResponse
    {
        $res = $this->payment->handleNotification($request->all());

        return response()->json($res, $res['ok'] ? 200 : 403);
    }

    /** Cek / sinkronisasi status pembayaran langsung ke Midtrans. */
    public function status(Request $request, string $invoice): JsonResponse
    {
        $trx = Transaction::findBySlug($invoice) ?? Transaction::where('invoice_number', $invoice)->first();
        if (! $trx || ($trx->user_id !== $request->user()->id && ! $request->user()->isAdmin())) {
            return response()->json(['message' => 'Transaksi tidak ditemukan.'], 404);
        }

        return response()->json($this->payment->syncStatus($trx));
    }

    /** Simulasi pembayaran lokal/sandbox: action = paid | expired | failed (diblokir di production). */
    public function simulate(Request $request): JsonResponse
    {
        if (! $this->payment->simulationAllowed()) {
            return response()->json(['message' => 'Simulasi pembayaran tidak tersedia di mode produksi.'], 403);
        }

        $data = $request->validate([
            'invoice_number' => ['required', 'string'],
            'action' => ['required', 'in:paid,expired,failed'],
        ]);

        $trx = Transaction::where('invoice_number', $data['invoice_number'])->first()
            ?? Transaction::findBySlug($data['invoice_number']);

        if (! $trx || ($trx->user_id !== $request->user()->id && ! $request->user()->isAdmin())) {
            return response()->json(['message' => 'Transaksi tidak ditemukan.'], 404);
        }

        if (! $this->payment->simulate($trx, $data['action'])) {
            return response()->json(['message' => 'Transaksi sudah tidak berstatus pending.'], 422);
        }

        return response()->json([
            'message' => 'Simulasi pembayaran berhasil diterapkan.',
            'data' => $trx->fresh(['orders']),
        ]);
    }
}
