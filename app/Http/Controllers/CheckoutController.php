<?php

namespace App\Http\Controllers;

use App\Models\Voucher;
use App\Services\CheckoutService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** FR-BUY-04 & FR-TRX-01: Checkout, ongkir per toko, voucher, metode bayar. */
class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $checkout, private PaymentService $payment) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $items = $this->checkout->selectedItems($user);

        if ($items->isEmpty()) {
            return redirect()->route('cart')->with('error', 'Pilih minimal satu produk di keranjang untuk checkout.');
        }

        $addresses = $user->addresses()->get();
        $address = $addresses->firstWhere('is_default', true) ?? $addresses->first();
        $summary = $this->checkout->preview($user, $items, $address);

        $vouchers = Voucher::where('is_active', true)
            ->where('valid_until', '>', now())
            ->whereColumn('used_count', '<', 'quota')
            ->orderBy('min_purchase')
            ->get();

        return view('checkout.index', [
            'items' => $items,
            'addresses' => $addresses,
            'address' => $address,
            'summary' => $summary,
            'methods' => collect($this->payment->methods())->groupBy('group'),
            'vouchers' => $vouchers,
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'address_id' => ['nullable', 'integer'],
            'voucher_code' => ['nullable', 'string', 'max:30'],
            'shipping_services' => ['nullable', 'array'],
            'shipping_services.*' => ['nullable', 'string', 'in:hemat,reguler,express'],
        ]);
        $user = $request->user();
        $address = isset($data['address_id']) ? $user->addresses()->whereKey($data['address_id'])->first() : null;

        $summary = $this->checkout->preview(
            $user,
            $this->checkout->selectedItems($user),
            $address,
            $data['voucher_code'] ?? null,
            $data['shipping_services'] ?? []
        );

        return response()->json($summary);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'address_id' => ['required', 'integer'],
            'payment_method' => ['required', 'string'],
            'voucher_code' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:500'],
            'shipping_services' => ['nullable', 'array'],
            'shipping_services.*' => ['nullable', 'string', 'in:hemat,reguler,express'],
        ], ['address_id.required' => 'Pilih alamat pengiriman terlebih dahulu.', 'payment_method.required' => 'Pilih metode pembayaran.']);

        $user = $request->user();
        $address = $user->addresses()->whereKey($data['address_id'])->firstOrFail();
        $items = $this->checkout->selectedItems($user);

        if ($items->isEmpty()) {
            return redirect()->route('cart')->with('error', 'Keranjang checkout kosong.');
        }

        $trx = $this->checkout->checkout(
            $user,
            $items->pluck('id')->all(),
            $address,
            $data['payment_method'],
            $data['voucher_code'] ?? null,
            $data['notes'] ?? [],
            $data['shipping_services'] ?? []
        );

        return redirect()->route('payment.show', $trx->invoiceSlug())
            ->with('success', 'Pesanan berhasil dibuat! Selesaikan pembayaran sebelum batas waktu.');
    }
}
