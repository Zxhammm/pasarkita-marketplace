<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Admin\CategoryController as WebCategoryController;
use App\Http\Controllers\Admin\SellerController as WebSellerController;
use App\Http\Controllers\Admin\VoucherController as WebVoucherController;
use App\Http\Controllers\Admin\WithdrawalController as WebWithdrawalController;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\Voucher;
use App\Models\Withdrawal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function sellers(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $stores = Store::with('user:id,username,name,email,phone,role')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15);

        return response()->json($stores);
    }

    public function reviewSeller(Request $request, Store $store): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected']]);
        if ($store->status !== 'pending') {
            return response()->json(['message' => 'Pengajuan toko sudah diproses.'], 422);
        }

        WebSellerController::review($store, $data['status']);

        return response()->json(['message' => 'Status toko diperbarui.', 'data' => $store->fresh('user')]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $category = Category::create(WebCategoryController::validated($request));

        return response()->json(['message' => 'Kategori dibuat.', 'data' => $category], 201);
    }

    public function updateCategory(Request $request, Category $category): JsonResponse
    {
        $category->update(WebCategoryController::validated($request, $category));

        return response()->json(['message' => 'Kategori diperbarui.', 'data' => $category]);
    }

    public function destroyCategory(Category $category): JsonResponse
    {
        if ($category->products()->exists()) {
            return response()->json(['message' => 'Kategori masih digunakan oleh produk.'], 422);
        }
        $category->delete();

        return response()->json(['message' => 'Kategori dihapus.']);
    }

    public function vouchers(): JsonResponse
    {
        return response()->json(['data' => Voucher::latest()->get()]);
    }

    public function storeVoucher(Request $request): JsonResponse
    {
        $voucher = Voucher::create(WebVoucherController::validated($request));

        return response()->json(['message' => 'Voucher dibuat.', 'data' => $voucher], 201);
    }

    public function updateVoucher(Request $request, Voucher $voucher): JsonResponse
    {
        $voucher->update(WebVoucherController::validated($request, $voucher));

        return response()->json(['message' => 'Voucher diperbarui.', 'data' => $voucher]);
    }

    public function destroyVoucher(Voucher $voucher): JsonResponse
    {
        $voucher->delete();

        return response()->json(['message' => 'Voucher dihapus.']);
    }

    public function transactions(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $transactions = Transaction::with(['user:id,username,name', 'orders.store:id,store_name'])
            ->when($status, fn ($q) => $q->where('payment_status', $status))
            ->latest('id')
            ->paginate(15);

        return response()->json($transactions);
    }

    public function updateWithdrawal(Request $request, Withdrawal $withdrawal): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ]);

        if (! WebWithdrawalController::process($withdrawal, $data['status'], $data['admin_note'] ?? null)) {
            return response()->json(['message' => 'Permintaan penarikan sudah diproses.'], 422);
        }

        return response()->json(['message' => 'Status pencairan dana diperbarui.', 'data' => $withdrawal->fresh()]);
    }
}
