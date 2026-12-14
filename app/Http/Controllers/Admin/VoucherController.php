<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** FR-ADM-03: Master voucher diskon. */
class VoucherController extends Controller
{
    public function index(): View
    {
        $vouchers = Voucher::latest()->get();

        return view('admin.vouchers', compact('vouchers'));
    }

    public static function validated(Request $request, ?Voucher $voucher = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code' => ['required', 'alpha_num', 'max:30', Rule::unique('vouchers')->ignore($voucher?->id)],
            'discount_type' => ['required', 'in:fixed,percent'],
            'discount_value' => ['required', 'numeric', 'min:1', Rule::when($request->input('discount_type') === 'percent', ['max:100'])],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'min_purchase' => ['required', 'numeric', 'min:0'],
            'quota' => ['required', 'integer', 'min:1'],
            'valid_until' => ['required', 'date'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active', true);
        if ($data['discount_type'] === 'fixed') {
            $data['max_discount'] = null;
        }

        return $data;
    }

    public function store(Request $request): RedirectResponse
    {
        Voucher::create(self::validated($request));

        return back()->with('success', 'Voucher berhasil dibuat.');
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        $voucher->update(self::validated($request, $voucher));

        return back()->with('success', 'Voucher berhasil diperbarui.');
    }

    public function toggle(Voucher $voucher): RedirectResponse
    {
        $voucher->update(['is_active' => ! $voucher->is_active]);

        return back()->with('success', 'Voucher '.$voucher->code.($voucher->is_active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        $voucher->delete();

        return back()->with('success', 'Voucher berhasil dihapus.');
    }
}
