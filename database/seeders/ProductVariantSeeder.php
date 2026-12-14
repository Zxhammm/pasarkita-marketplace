<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

/** Seeder idempoten untuk menambahkan contoh varian warna & ukuran ke produk demo yang sudah ada. */
class ProductVariantSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'Kemeja Batik Pria Lengan Panjang Motif Parang' => [
                ['Cokelat Parang', 'M', 189000, 8],
                ['Cokelat Parang', 'L', 189000, 10],
                ['Cokelat Parang', 'XL', 199000, 6],
                ['Navy Parang', 'M', 189000, 5],
                ['Navy Parang', 'L', 189000, 7],
                ['Navy Parang', 'XL', 199000, 4],
            ],
            'Smartwatch Fit S2 AMOLED' => [
                ['Forest Green', null, 459000, 12],
                ['Obsidian Black', null, 459000, 10],
                ['Sand Cream', null, 469000, 5],
            ],
            'Keyboard Mekanikal 65% RGB Hot-Swap' => [
                ['Charcoal Black', 'Red Switch', 529000, 6],
                ['Charcoal Black', 'Brown Switch', 539000, 5],
                ['Retro Cream', 'Brown Switch', 549000, 4],
            ],
            'Tumbler Stainless Vacuum 750ml' => [
                ['Matte Black', '500ml', 109000, 15],
                ['Matte Black', '750ml', 129000, 20],
                ['Sage Green', '750ml', 129000, 18],
            ],
            'Tote Bag Kanvas Natural Premium' => [
                ['Natural Cream', null, 79000, 60],
                ['Espresso Brown', null, 85000, 40],
            ],
        ];

        foreach ($catalog as $name => $rows) {
            $product = Product::where('name', $name)->first();
            if (! $product || $product->variants()->exists()) {
                continue;
            }
            foreach ($rows as [$color, $size, $price, $stock]) {
                ProductVariant::create([
                    'product_id' => $product->id,
                    'color' => $color,
                    'size' => $size,
                    'price' => $price,
                    'stock' => $stock,
                ]);
            }
            $product->syncFromVariants(true);
        }
    }
}
