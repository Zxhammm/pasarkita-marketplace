<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Voucher;
use App\Models\Wishlist;
use App\Services\ShippingService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- Kategori Global ----------
        $categories = collect([
            ['Elektronik', 'elektronik'],
            ['Fashion', 'fashion'],
            ['Makanan & Minuman', 'makanan-minuman'],
            ['Kesehatan & Kecantikan', 'kesehatan-kecantikan'],
            ['Hobi & Olahraga', 'hobi-olahraga'],
        ])->mapWithKeys(fn ($c) => [$c[1] => Category::create(['name' => $c[0], 'slug' => $c[1]])]);

        // ---------- Super Admin ----------
        User::create([
            'username' => 'admin', 'name' => 'Super Admin', 'email' => 'admin@pasarkita.test',
            'phone' => '081100000000', 'password' => 'password', 'role' => 'admin', 'is_verified' => true,
        ]);

        // ---------- Penjual 1 ----------
        $seller1 = User::create([
            'username' => 'tokojaya', 'name' => 'Andi Pratama', 'email' => 'seller1@pasarkita.test',
            'phone' => '081211111111', 'password' => 'password', 'role' => 'seller', 'is_verified' => true,
        ]);
        $store1 = Store::create([
            'user_id' => $seller1->id, 'store_name' => 'Toko Elektronik Jaya',
            'description' => 'Pusat gadget & aksesoris original bergaransi resmi. Pengiriman cepat dari Jakarta.',
            'address' => 'Jl. Gajah Mada No. 10, Gambir, Jakarta Pusat',
            'latitude' => -6.16000000, 'longitude' => 106.81700000,
            'bank_name' => 'BCA', 'bank_account' => '1234567890 a.n. Andi Pratama', 'status' => 'approved',
        ]);

        // ---------- Penjual 2 ----------
        $seller2 = User::create([
            'username' => 'batiknusantara', 'name' => 'Dewi Lestari', 'email' => 'seller2@pasarkita.test',
            'phone' => '081322222222', 'password' => 'password', 'role' => 'seller', 'is_verified' => true,
        ]);
        $store2 = Store::create([
            'user_id' => $seller2->id, 'store_name' => 'Rumah Batik & Kopi Nusantara',
            'description' => 'Produk lokal pilihan: batik tulis, kopi single origin, dan perlengkapan gaya hidup sehat.',
            'address' => 'Jl. Braga No. 25, Sumur Bandung, Bandung',
            'latitude' => -6.91750000, 'longitude' => 107.60910000,
            'bank_name' => 'Mandiri', 'bank_account' => '1300012345678 a.n. Dewi Lestari', 'status' => 'approved',
        ]);

        // ---------- Pembeli ----------
        $buyer = User::create([
            'username' => 'budi', 'name' => 'Budi Santoso', 'email' => 'buyer@pasarkita.test',
            'phone' => '081544444444', 'password' => 'password', 'role' => 'buyer', 'is_verified' => true,
        ]);
        $address = UserAddress::create([
            'user_id' => $buyer->id, 'label' => 'Rumah', 'recipient_name' => 'Budi Santoso', 'phone' => '081544444444',
            'full_address' => 'Jl. Margonda Raya No. 100, Pondok Cina, Beji, Depok, Jawa Barat 16424',
            'latitude' => -6.36830000, 'longitude' => 106.83200000, 'is_default' => true,
        ]);
        UserAddress::create([
            'user_id' => $buyer->id, 'label' => 'Kantor', 'recipient_name' => 'Budi Santoso', 'phone' => '081544444444',
            'full_address' => 'Jl. Jend. Sudirman Kav. 52-53, Senayan, Jakarta Selatan 12190',
            'latitude' => -6.22530000, 'longitude' => 106.80820000, 'is_default' => false,
        ]);

        // ---------- Calon penjual (pengajuan pending, untuk demo verifikasi admin) ----------
        $applicant = User::create([
            'username' => 'siti', 'name' => 'Siti Aminah', 'email' => 'siti@pasarkita.test',
            'phone' => '081655555555', 'password' => 'password', 'role' => 'buyer', 'is_verified' => true,
        ]);
        Store::create([
            'user_id' => $applicant->id, 'store_name' => 'Dapur Siti Homemade',
            'description' => 'Kue kering & sambal rumahan tanpa pengawet.',
            'address' => 'Jl. Malioboro No. 5, Gedong Tengen, Yogyakarta',
            'latitude' => -7.79280000, 'longitude' => 110.36580000,
            'bank_name' => 'BRI', 'bank_account' => '0021010012345 a.n. Siti Aminah', 'status' => 'pending',
        ]);

        // ---------- Produk ----------
        $products = [
            [$store1, 'elektronik', 'Earphone Bluetooth TWS Pro ANC', 249000, 85, 80, 'earphone-tws',
                "Earphone true wireless dengan Active Noise Cancelling, Bluetooth 5.3, dan baterai hingga 30 jam bersama charging case.\n\n- Latensi rendah untuk gaming\n- Tahan cipratan air (IPX5)\n- Garansi resmi 1 tahun"],
            [$store1, 'elektronik', 'Power Bank 20000mAh Fast Charging 22.5W', 289000, 40, 450, 'power-bank',
                "Power bank slim berkapasitas 20000mAh dengan dukungan fast charging 22.5W dan Power Delivery.\n\n- 2 output USB-A + 1 USB-C\n- Indikator LED sisa daya\n- Proteksi suhu & arus berlebih"],
            [$store1, 'elektronik', 'Smartwatch Fit S2 AMOLED', 459000, 25, 120, 'smartwatch',
                "Smartwatch layar AMOLED 1.43\" dengan pemantau detak jantung, SpO2, tidur, dan 100+ mode olahraga.\n\nBaterai tahan hingga 10 hari. Strap silikon hijau tua yang nyaman dipakai seharian."],
            [$store1, 'elektronik', 'Keyboard Mekanikal 65% RGB Hot-Swap', 529000, 15, 1100, 'keyboard-mekanikal',
                "Keyboard mekanikal layout 65% dengan switch hot-swappable, keycaps PBT double-shot, dan lampu RGB.\n\nKoneksi kabel USB-C, Bluetooth, dan 2.4GHz wireless."],
            [$store1, 'hobi-olahraga', 'Tumbler Stainless Vacuum 750ml', 129000, 60, 400, 'tumbler',
                "Tumbler stainless steel 304 dengan dinding ganda vakum. Menjaga minuman dingin 24 jam dan panas 12 jam.\n\nTutup anti tumpah, cocok untuk kerja dan olahraga."],
            [$store2, 'fashion', 'Kemeja Batik Pria Lengan Panjang Motif Parang', 189000, 30, 300, 'kemeja-batik',
                "Kemeja batik cap motif parang klasik berbahan katun primisima yang adem dan tidak mudah kusut.\n\nTersedia pilihan warna dan ukuran M, L, XL."],
            [$store2, 'fashion', 'Tote Bag Kanvas Natural Premium', 79000, 100, 200, 'tote-bag',
                "Tote bag kanvas tebal 16oz warna natural dengan jahitan kuat dan kantong dalam.\n\nUkuran 38 x 42 cm, muat laptop 14 inci."],
            [$store2, 'makanan-minuman', 'Kopi Arabika Gayo Single Origin 250g', 95000, 50, 300, 'kopi-arabika',
                "Biji kopi Arabika Gayo pilihan dengan roasting medium. Notes: cokelat, karamel, dan sedikit rempah.\n\nTersedia dalam bentuk biji utuh (whole bean). Disangrai setiap minggu agar selalu segar."],
            [$store2, 'kesehatan-kecantikan', 'Serum Wajah Niacinamide 10% 30ml', 89000, 70, 100, 'serum-wajah',
                "Serum niacinamide 10% + zinc untuk membantu mencerahkan kulit, menyamarkan noda, dan mengontrol minyak.\n\nSudah BPOM, cocok untuk semua jenis kulit."],
            [$store2, 'hobi-olahraga', 'Matras Yoga TPE 6mm Anti Slip', 159000, 35, 1200, 'matras-yoga',
                "Matras yoga bahan TPE ramah lingkungan, tebal 6mm, dua sisi anti slip.\n\nUkuran 183 x 61 cm, sudah termasuk tali pengikat."],
        ];

        $created = [];
        foreach ($products as [$store, $cat, $name, $price, $stock, $weight, $img, $desc]) {
            $created[$img] = Product::create([
                'store_id' => $store->id, 'category_id' => $categories[$cat]->id, 'name' => $name,
                'description' => $desc, 'price' => $price, 'stock' => $stock, 'weight_gram' => $weight,
                'image_url' => '/images/products/'.$img.'.jpg', 'is_active' => true,
            ]);
        }

        // ---------- Varian Warna & Ukuran ----------
        $variantSeed = [
            'kemeja-batik' => [
                ['Cokelat Parang', 'M', 189000, 8],
                ['Cokelat Parang', 'L', 189000, 10],
                ['Cokelat Parang', 'XL', 199000, 6],
                ['Navy Parang', 'M', 189000, 5],
                ['Navy Parang', 'L', 189000, 7],
                ['Navy Parang', 'XL', 199000, 4],
            ],
            'smartwatch' => [
                ['Forest Green', null, 459000, 12],
                ['Obsidian Black', null, 459000, 10],
                ['Sand Cream', null, 469000, 5],
            ],
            'keyboard-mekanikal' => [
                ['Charcoal Black', 'Red Switch', 529000, 6],
                ['Charcoal Black', 'Brown Switch', 539000, 5],
                ['Retro Cream', 'Brown Switch', 549000, 4],
            ],
            'tumbler' => [
                ['Matte Black', '500ml', 109000, 15],
                ['Matte Black', '750ml', 129000, 20],
                ['Sage Green', '750ml', 129000, 18],
            ],
            'tote-bag' => [
                ['Natural Cream', null, 79000, 60],
                ['Espresso Brown', null, 85000, 40],
            ],
        ];
        foreach ($variantSeed as $slug => $rows) {
            if (! isset($created[$slug])) {
                continue;
            }
            foreach ($rows as [$color, $size, $vPrice, $vStock]) {
                ProductVariant::create([
                    'product_id' => $created[$slug]->id,
                    'color' => $color,
                    'size' => $size,
                    'price' => $vPrice,
                    'stock' => $vStock,
                ]);
            }
            $created[$slug]->syncFromVariants(true);
        }

        // ---------- Voucher Aktif ----------
        Voucher::create([
            'code' => 'HEMAT20K', 'discount_type' => 'fixed', 'discount_value' => 20000,
            'min_purchase' => 150000, 'quota' => 100, 'valid_until' => now()->addMonths(3), 'is_active' => true,
        ]);
        Voucher::create([
            'code' => 'DISKON10', 'discount_type' => 'percent', 'discount_value' => 10, 'max_discount' => 50000,
            'min_purchase' => 100000, 'quota' => 50, 'valid_until' => now()->addMonths(1), 'is_active' => true,
        ]);

        // ---------- Riwayat transaksi selesai (untuk demo laporan & saldo) ----------
        $shipping = app(ShippingService::class);
        $history = [
            [25, [[$created['earphone-tws'], 1], [$created['tumbler'], 2]], [[$created['kopi-arabika'], 2]]],
            [12, [[$created['power-bank'], 1]], [[$created['kemeja-batik'], 1], [$created['tote-bag'], 1]]],
            [5, [[$created['smartwatch'], 1]], [[$created['serum-wajah'], 2]]],
            [1, [[$created['earphone-tws'], 2]], []],
        ];

        foreach ($history as [$daysAgo, $itemsStore1, $itemsStore2]) {
            $date = now()->subDays($daysAgo)->setTime(rand(8, 20), rand(0, 59));
            $groups = array_filter([[$store1, $itemsStore1], [$store2, $itemsStore2]], fn ($g) => count($g[1]) > 0);

            $totalProduct = 0;
            $totalShipping = 0;
            $orderData = [];
            foreach ($groups as [$store, $items]) {
                $subtotal = collect($items)->sum(fn ($i) => (float) $i[0]->price * $i[1]);
                $weight = collect($items)->sum(fn ($i) => $i[0]->weight_gram * $i[1]);
                $distance = $shipping->distanceKm($store->latitude, $store->longitude, $address->latitude, $address->longitude);
                $cost = $shipping->cost($distance, $weight);
                $totalProduct += $subtotal;
                $totalShipping += $cost;
                $orderData[] = compact('store', 'items', 'subtotal', 'distance', 'cost');
            }

            $trx = Transaction::create([
                'invoice_number' => 'INV/'.$date->format('Ymd').'/'.strtoupper(substr(md5((string) $daysAgo), 0, 8)),
                'user_id' => $buyer->id, 'total_product_price' => $totalProduct, 'total_shipping_cost' => $totalShipping,
                'discount_amount' => 0, 'grand_total' => $totalProduct + $totalShipping, 'payment_method' => 'va_bca',
                'payment_status' => 'paid', 'payment_reference' => 'SIM-'.strtoupper(substr(md5((string) $daysAgo), 8, 10)),
                'payment_details' => ['va_number' => '8808'.rand(10000000, 99999999), 'bank' => 'bca', 'mode' => 'simulation'],
                'expires_at' => $date->copy()->addDay(), 'paid_at' => $date->copy()->addMinutes(10),
                'created_at' => $date, 'updated_at' => $date,
            ]);

            foreach ($orderData as $o) {
                $isDone = $daysAgo > 3;
                $order = Order::create([
                    'transaction_id' => $trx->id, 'store_id' => $o['store']->id, 'address_snapshot' => $address->snapshot(),
                    'shipping_cost' => $o['cost'], 'distance_km' => $o['distance'], 'subtotal' => $o['subtotal'],
                    'tracking_number' => $isDone ? 'JNE'.rand(1000000000, 9999999999) : null,
                    'courier' => $isDone ? 'JNE' : null,
                    'order_status' => $isDone ? 'completed' : 'processed',
                    'shipped_at' => $isDone ? $date->copy()->addDay() : null,
                    'completed_at' => $isDone ? $date->copy()->addDays(3) : null,
                    'created_at' => $date, 'updated_at' => $date,
                ]);
                foreach ($o['items'] as [$product, $qty]) {
                    $order->items()->create([
                        'product_id' => $product->id, 'product_name_snapshot' => $product->name,
                        'image_snapshot' => $product->image_url, 'price_snapshot' => $product->price,
                        'quantity' => $qty, 'weight_snapshot' => $product->weight_gram,
                    ]);
                }
                if ($isDone) {
                    $o['store']->increment('balance', $o['subtotal']);
                }
            }
        }

        // ---------- Contoh Ulasan, Wishlist & Chat Demo ----------
        $completedItems = \App\Models\OrderItem::whereHas('order', fn ($q) => $q->where('order_status', 'completed'))
            ->with('product')->take(3)->get();
        $sampleComments = [
            'Barang original, suara jernih, pengiriman cepat dan packing rapi!',
            'Kualitas bagus sesuai deskripsi, penjual ramah dan responsif.',
            'Aroma kopinya mantap, roasting fresh. Pasti beli lagi!',
        ];
        foreach ($completedItems as $idx => $item) {
            if ($item->product_id) {
                Review::create([
                    'user_id' => $buyer->id,
                    'product_id' => $item->product_id,
                    'order_item_id' => $item->id,
                    'rating' => 5,
                    'comment' => $sampleComments[$idx] ?? 'Sangat memuaskan!',
                ]);
            }
        }

        Wishlist::create(['user_id' => $buyer->id, 'product_id' => $created['keyboard-mekanikal']->id]);
        Wishlist::create(['user_id' => $buyer->id, 'product_id' => $created['matras-yoga']->id]);

        $conv = Conversation::create(['buyer_id' => $buyer->id, 'store_id' => $store1->id, 'last_message_at' => now()->subHours(2)]);
        $conv->messages()->create([
            'sender_id' => $buyer->id,
            'product_id' => $created['keyboard-mekanikal']->id,
            'body' => 'Halo kak, apakah Keyboard Mekanikal 65% switch-nya ready yang brown switch?',
            'read_at' => now()->subHour(),
            'created_at' => now()->subHours(3),
        ]);
        $conv->messages()->create([
            'sender_id' => $seller1->id,
            'body' => 'Halo kak Budi! Ready stok ya, bisa langsung diorder dan tulis "Brown Switch" di catatan checkout.',
            'created_at' => now()->subHours(2),
        ]);
    }
}
