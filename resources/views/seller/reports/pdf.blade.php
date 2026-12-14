<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan - {{ $store->store_name }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #1C1917; margin: 0; }
        .header { border-bottom: 2px solid #2E5A44; padding-bottom: 12px; margin-bottom: 18px; }
        .title { font-size: 18px; font-weight: bold; color: #2E5A44; margin: 0; }
        .sub { color: #57534E; margin: 4px 0 0; }
        .cards { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 18px; }
        .card { background: #F7F4EE; border: 1px solid #E9E3D8; padding: 10px 12px; border-radius: 6px; }
        .card-label { font-size: 9px; text-transform: uppercase; color: #78716C; }
        .card-val { font-size: 14px; font-weight: bold; margin-top: 4px; color: #1C1917; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.data th { background: #2E5A44; color: #FFFFFF; text-align: left; padding: 7px 8px; font-size: 10px; }
        table.data td { border-bottom: 1px solid #E9E3D8; padding: 6px 8px; }
        .right { text-align: right; }
        .footer { margin-top: 24px; font-size: 9px; color: #78716C; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">Laporan Penjualan — {{ $store->store_name }}</p>
        <p class="sub">Periode: {{ $range['label'] }} · Dicetak: {{ now()->translatedFormat('d F Y, H:i') }} WIB</p>
    </div>

    <table class="cards">
        <tr>
            <td class="card"><div class="card-label">Total Omzet</div><div class="card-val">{{ rupiah($summary['revenue']) }}</div></td>
            <td class="card"><div class="card-label">Pendapatan Selesai</div><div class="card-val">{{ rupiah($summary['completed_revenue']) }}</div></td>
            <td class="card"><div class="card-label">Jumlah Pesanan</div><div class="card-val">{{ $summary['order_count'] }}</div></td>
            <td class="card"><div class="card-label">Produk Terjual</div><div class="card-val">{{ $summary['item_count'] }} pcs</div></td>
        </tr>
    </table>

    <h3 style="margin: 12px 0 4px;">Daftar Transaksi</h3>
    <table class="data">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Kode</th>
                <th>Penerima</th>
                <th>Produk</th>
                <th>Status</th>
                <th class="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                    <td>{{ $order->orderCode() }}</td>
                    <td>{{ $order->address_snapshot['recipient_name'] ?? '-' }}</td>
                    <td>{{ $order->items->map(fn ($i) => $i->product_name_snapshot.' (×'.$i->quantity.')')->join(', ') }}</td>
                    <td>{{ $order->statusLabel() }}</td>
                    <td class="right">{{ rupiah($order->subtotal) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center;color:#78716C;">Tidak ada transaksi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($products->isNotEmpty())
        <h3 style="margin: 18px 0 4px;">Rekap per Produk</h3>
        <table class="data">
            <thead>
                <tr>
                    <th>Nama Produk</th>
                    <th class="right">Terjual</th>
                    <th class="right">Total Penjualan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($products as $p)
                    <tr>
                        <td>{{ $p['name'] }}</td>
                        <td class="right">{{ $p['quantity'] }} pcs</td>
                        <td class="right">{{ rupiah($p['revenue']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">{{ config('app.name') }} · Laporan Penjualan Penjual</div>
</body>
</html>
