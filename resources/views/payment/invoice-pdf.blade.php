<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $trx->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1C1917; margin: 24px; }
        .header { border-bottom: 2px solid #2E5A44; padding-bottom: 14px; margin-bottom: 18px; }
        .brand { font-size: 20px; font-weight: bold; color: #2E5A44; }
        .muted { color: #666; font-size: 11px; }
        .badge { display: inline-block; background: #2E5A44; color: #fff; padding: 3px 10px; border-radius: 4px; font-size: 10px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border-bottom: 1px solid #E7E5E4; padding: 8px 6px; text-align: left; }
        th { background: #F7F4EE; font-size: 11px; text-transform: uppercase; color: #57534E; }
        .right { text-align: right; }
        .box { background: #F7F4EE; padding: 10px 12px; border-radius: 6px; margin-bottom: 14px; }
        .store-title { margin-top: 14px; font-weight: bold; color: #2E5A44; font-size: 13px; }
        .totals td { border-bottom: none; padding: 4px 6px; }
        .grand { font-size: 15px; font-weight: bold; border-top: 2px solid #1C1917 !important; padding-top: 8px !important; }
    </style>
</head>
<body>
    <div class="header">
        <table style="margin:0;">
            <tr>
                <td style="border:none; padding:0;">
                    <div class="brand">PasarKita</div>
                    <div class="muted">Bukti Pembayaran &amp; Invoice Resmi</div>
                </td>
                <td class="right" style="border:none; padding:0;">
                    <span class="badge">LUNAS</span>
                    <div style="font-weight:bold; margin-top:4px;">{{ $trx->invoice_number }}</div>
                    <div class="muted">{{ $trx->paid_at?->translatedFormat('d F Y, H:i') }} WIB</div>
                </td>
            </tr>
        </table>
    </div>

    @php $addr = $trx->orders->first()?->address_snapshot ?? []; @endphp
    <div class="box">
        <strong>Pembeli &amp; Tujuan Pengiriman</strong><br>
        {{ $addr['recipient_name'] ?? $trx->user->displayName() }} ({{ $addr['phone'] ?? $trx->user->phone ?? '-' }})<br>
        {{ $addr['full_address'] ?? '-' }}<br>
        <span class="muted">Metode Pembayaran: {{ $trx->paymentMethodLabel() }} · Ref: {{ $trx->payment_reference ?: '-' }}</span>
    </div>

    @foreach ($trx->orders as $order)
        <div class="store-title">
            {{ $order->store->store_name }}
            <span class="muted" style="font-weight:normal;">· {{ $order->orderCode() }}
                @if (! empty($order->address_snapshot['shipping_service_label']))
                    · {{ $order->address_snapshot['shipping_service_label'] }}
                @endif
            </span>
        </div>
        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th class="right">Harga</th>
                    <th class="right">Qty</th>
                    <th class="right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>
                            {{ $item->product_name_snapshot }}
                            @if ($item->variant_snapshot)
                                <div class="muted">{{ $item->variant_snapshot }}</div>
                            @endif
                        </td>
                        <td class="right">{{ rupiah($item->price_snapshot) }}</td>
                        <td class="right">{{ $item->quantity }}</td>
                        <td class="right">{{ rupiah($item->lineTotal()) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="3" class="muted">Ongkos Kirim ({{ $order->distance_km }} km · {{ max(1, ceil($order->totalWeight() / 1000)) }} kg)</td>
                    <td class="right">{{ rupiah($order->shipping_cost) }}</td>
                </tr>
            </tbody>
        </table>
    @endforeach

    <table class="totals" style="margin-top:16px; width:55%; margin-left:auto;">
        <tr>
            <td class="muted">Total Harga Produk</td>
            <td class="right">{{ rupiah($trx->total_product_price) }}</td>
        </tr>
        <tr>
            <td class="muted">Total Ongkos Kirim</td>
            <td class="right">{{ rupiah($trx->total_shipping_cost) }}</td>
        </tr>
        @if ($trx->discount_amount > 0)
            <tr style="color:#8B5E3C;">
                <td>Diskon Voucher {{ $trx->voucher_code_snapshot ? '('.$trx->voucher_code_snapshot.')' : '' }}</td>
                <td class="right">- {{ rupiah($trx->discount_amount) }}</td>
            </tr>
        @endif
        <tr>
            <td class="grand">Grand Total</td>
            <td class="right grand">{{ rupiah($trx->grand_total) }}</td>
        </tr>
    </table>

    <p class="muted" style="margin-top:24px; text-align:center;">
        Dokumen ini diterbitkan secara otomatis oleh PasarKita dan sah sebagai bukti pembayaran.
    </p>
</body>
</html>
