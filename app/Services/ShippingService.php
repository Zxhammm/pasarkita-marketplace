<?php

namespace App\Services;

/**
 * Kalkulasi ongkir murni di backend (tanpa API ekspedisi):
 * Ongkir per Toko = Jarak Haversine (km) x Tarif Dasar x ceil(Total Berat (gram) / 1000)
 */
class ShippingService
{
    private const EARTH_RADIUS_KM = 6371;

    public function distanceKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round(self::EARTH_RADIUS_KM * $c, 2);
    }

    /** Pembulatan berat ke atas per kg, minimal 1 kg. */
    public function billableKg(int $totalWeightGram): int
    {
        return max(1, (int) ceil($totalWeightGram / 1000));
    }

    public function normalizeService(?string $service): string
    {
        $services = config('marketplace.shipping_services', []);
        $key = strtolower(trim((string) $service));

        return array_key_exists($key, $services) ? $key : 'reguler';
    }

    public function cost(float $distanceKm, int $totalWeightGram, string $service = 'reguler'): float
    {
        $rate = config('marketplace.shipping_base_rate');
        $serviceKey = $this->normalizeService($service);
        $multiplier = (float) config("marketplace.shipping_services.{$serviceKey}.multiplier", 1.0);
        $raw = $distanceKm * $rate * $this->billableKg($totalWeightGram) * $multiplier;

        // dibulatkan ke atas kelipatan Rp100 & minimal biaya pengiriman
        $rounded = ceil($raw / 100) * 100;

        return (float) max($rounded, config('marketplace.shipping_min_cost'));
    }

    /** Daftar pilihan layanan pengiriman (Hemat / Reguler / Express) beserta estimasi biaya. */
    public function options(float $distanceKm, int $totalWeightGram): array
    {
        $list = [];
        foreach (config('marketplace.shipping_services', []) as $code => $meta) {
            $list[] = [
                'code' => $code,
                'label' => $meta['label'],
                'etd' => $meta['etd'],
                'cost' => $this->cost($distanceKm, $totalWeightGram, $code),
            ];
        }

        return $list;
    }
}
