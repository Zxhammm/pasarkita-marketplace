<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Transaksi Global - {{ config('app.name') }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #1C1917; margin: 0; }
        .header { border-bottom: 2px solid #1C1917; padding-bottom: 10px; margin-bottom: 14px; }
        .title { font-size: 16px; font-weight: bold; color: #2E5A44; margin: 0; }
        .sub { color: #57534E; margin: 3px 0 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #1C1917; color: #FFFFFF; text-align: left; padding: 6px 7px; font-size: 9px; }
        td { border-bottom: 1px solid #E9E3D8; padding: 5px 7px; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">Laporan Transaksi Global — {{ config('app.name') }}</p>
        <p class="sub">Filter status: {{ $status ? strtoupper($status) : 'SEMUA' }} · Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB · Total {{ $transactions->count() }} transaksi</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Invoice</th>
                <th>Pembeli</th>
                <th>Toko Terlibat</th>
                <th>Metode</th>
                <th>Status</th>
                <th class="right">Produk</th>
                <th class="right">Ongkir</th>
                <th class="right">Diskon</th>
                <th class="right">Grand Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transactions as $t)
                <tr>
                    <td>{{ $t->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $t->invoice_number }}</td>
                    <td>{{ $t->user->displayName() }}</td>
                    <td>{{ $t->orders->map(fn ($o) => $o->store->store_name)->join(', ') }}</td>
                    <td>{{ $t->paymentMethodLabel() }}</td>
                    <td>{{ $t->statusLabel() }}</td>
                    <td class="right">{{ rupiah($t->total_product_price) }}</td>
                    <td class="right">{{ rupiah($t->total_shipping_cost) }}</td>
                    <td class="right">{{ rupiah($t->discount_amount) }}</td>
                    <td class="right"><b>{{ rupiah($t->grand_total) }}</b></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background:#F7F4EE;font-weight:bold;">
                <td colspan="6">TOTAL TRANSAKSI LUNAS</td>
                <td class="right">{{ rupiah($transactions->where('payment_status', 'paid')->sum('total_product_price')) }}</td>
                <td class="right">{{ rupiah($transactions->where('payment_status', 'paid')->sum('total_shipping_cost')) }}</td>
                <td class="right">{{ rupiah($transactions->where('payment_status', 'paid')->sum('discount_amount')) }}</td>
                <td class="right">{{ rupiah($transactions->where('payment_status', 'paid')->sum('grand_total')) }}</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
