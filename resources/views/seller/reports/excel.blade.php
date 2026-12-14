<html xmlns:x="urn:schemas-microsoft-com:office:excel">
<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8" /></head>
<body>
    <table border="1">
        <tr><th colspan="7" style="background:#2E5A44;color:#FFFFFF;font-size:14px;">Laporan Penjualan - {{ $store->store_name }} ({{ $range['label'] }})</th></tr>
        <tr>
            <th>Tanggal</th>
            <th>Kode Pesanan</th>
            <th>Penerima</th>
            <th>Produk</th>
            <th>Jumlah Item</th>
            <th>Status</th>
            <th>Subtotal (Rp)</th>
        </tr>
        @foreach ($orders as $order)
            <tr>
                <td>{{ $order->created_at->format('Y-m-d H:i') }}</td>
                <td>{{ $order->orderCode() }}</td>
                <td>{{ $order->address_snapshot['recipient_name'] ?? '-' }}</td>
                <td>{{ $order->items->map(fn ($i) => $i->product_name_snapshot.' (x'.$i->quantity.')')->join('; ') }}</td>
                <td>{{ $order->items->sum('quantity') }}</td>
                <td>{{ $order->statusLabel() }}</td>
                <td>{{ (int) $order->subtotal }}</td>
            </tr>
        @endforeach
        <tr>
            <th colspan="4">TOTAL</th>
            <th>{{ $summary['item_count'] }}</th>
            <th>{{ $summary['order_count'] }} pesanan</th>
            <th>{{ (int) $summary['revenue'] }}</th>
        </tr>
    </table>
</body>
</html>
