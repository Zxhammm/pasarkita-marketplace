<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Proxy pencarian lokasi, reverse geocoding (OpenStreetMap Nominatim),
 * data wilayah Indonesia (Provinsi/Kota/Kecamatan/Kelurahan),
 * dan fallback geolokasi IP saat GPS browser tidak tersedia / ditolak.
 */
class LocationController extends Controller
{
    private const USER_AGENT = 'PasarKitaMarketplace/1.0 (https://pasarkita.test)';

    private const REGION_API_BASE = 'https://emsifa.github.io/api-wilayah-indonesia/api';

    private const FALLBACK_PROVINCES = [
        ['id' => '31', 'name' => 'DKI JAKARTA'],
        ['id' => '32', 'name' => 'JAWA BARAT'],
        ['id' => '33', 'name' => 'JAWA TENGAH'],
        ['id' => '34', 'name' => 'DI YOGYAKARTA'],
        ['id' => '35', 'name' => 'JAWA TIMUR'],
        ['id' => '36', 'name' => 'BANTEN'],
        ['id' => '51', 'name' => 'BALI'],
        ['id' => '12', 'name' => 'SUMATERA UTARA'],
        ['id' => '63', 'name' => 'KALIMANTAN SELATAN'],
        ['id' => '73', 'name' => 'SULAWESI SELATAN'],
    ];

    private const PRESET_CITIES = [
        ['place_id' => 'city-jkt', 'display_name' => 'Jakarta Pusat, DKI Jakarta, Indonesia', 'lat' => '-6.175392', 'lon' => '106.827153'],
        ['place_id' => 'city-bdg', 'display_name' => 'Bandung, Jawa Barat, Indonesia', 'lat' => '-6.917464', 'lon' => '107.619123'],
        ['place_id' => 'city-dpk', 'display_name' => 'Depok, Jawa Barat, Indonesia', 'lat' => '-6.402484', 'lon' => '106.794241'],
        ['place_id' => 'city-sby', 'display_name' => 'Surabaya, Jawa Timur, Indonesia', 'lat' => '-7.257472', 'lon' => '112.752090'],
        ['place_id' => 'city-yog', 'display_name' => 'Yogyakarta, DI Yogyakarta, Indonesia', 'lat' => '-7.795580', 'lon' => '110.369490'],
        ['place_id' => 'city-smg', 'display_name' => 'Semarang, Jawa Tengah, Indonesia', 'lat' => '-6.966667', 'lon' => '110.416664'],
        ['place_id' => 'city-mdn', 'display_name' => 'Medan, Sumatera Utara, Indonesia', 'lat' => '3.595196', 'lon' => '98.672226'],
        ['place_id' => 'city-dps', 'display_name' => 'Denpasar, Bali, Indonesia', 'lat' => '-8.670458', 'lon' => '115.212629'],
        ['place_id' => 'city-mks', 'display_name' => 'Makassar, Sulawesi Selatan, Indonesia', 'lat' => '-5.147665', 'lon' => '119.432732'],
        ['place_id' => 'city-bgr', 'display_name' => 'Bogor, Jawa Barat, Indonesia', 'lat' => '-6.597147', 'lon' => '106.806039'],
        ['place_id' => 'city-tgr', 'display_name' => 'Tangerang, Banten, Indonesia', 'lat' => '-6.178306', 'lon' => '106.631889'],
        ['place_id' => 'city-bks', 'display_name' => 'Bekasi, Jawa Barat, Indonesia', 'lat' => '-6.238270', 'lon' => '106.975573'],
        ['place_id' => 'city-bjm', 'display_name' => 'Banjarmasin, Kalimantan Selatan, Indonesia', 'lat' => '-3.318607', 'lon' => '114.594378'],
        ['place_id' => 'city-mlg', 'display_name' => 'Malang, Jawa Timur, Indonesia', 'lat' => '-7.966620', 'lon' => '112.632632'],
    ];

    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        try {
            $res = Http::withHeaders([
                'User-Agent' => self::USER_AGENT,
                'Accept-Language' => 'id',
            ])->timeout(5)->get('https://nominatim.openstreetmap.org/search', [
                'format' => 'json',
                'limit' => 5,
                'countrycodes' => 'id',
                'addressdetails' => 1,
                'q' => $q,
            ]);

            if ($res->ok() && is_array($res->json()) && count($res->json()) > 0) {
                $mapped = array_map(function ($row) {
                    $row['components'] = $this->extractComponents($row['address'] ?? [], (string) ($row['display_name'] ?? ''));

                    return $row;
                }, $res->json());

                return response()->json($mapped);
            }
        } catch (\Throwable) {
            // Fallback ke daftar kota lokal jika Nominatim tidak terjangkau
        }

        $needle = mb_strtolower($q);
        $fallback = array_values(array_filter(
            self::PRESET_CITIES,
            fn ($c) => str_contains(mb_strtolower($c['display_name']), $needle)
        ));

        return response()->json($fallback);
    }

    public function reverse(Request $request): JsonResponse
    {
        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        try {
            $res = Http::withHeaders([
                'User-Agent' => self::USER_AGENT,
                'Accept-Language' => 'id',
            ])->timeout(4)->get('https://nominatim.openstreetmap.org/reverse', [
                'format' => 'json',
                'lat' => $data['lat'],
                'lon' => $data['lng'],
                'zoom' => 18,
                'addressdetails' => 1,
            ]);

            if ($res->ok() && $res->json('display_name')) {
                return response()->json([
                    'address' => $res->json('display_name'),
                    'components' => $this->extractComponents($res->json('address') ?? [], (string) $res->json('display_name')),
                ]);
            }
        } catch (\Throwable) {
            // Abaikan error jaringan pada reverse geocoding opsional
        }

        return response()->json(['address' => null, 'components' => null]);
    }

    /** Ekstrak struktur wilayah Indonesia dari objek address OpenStreetMap Nominatim. */
    private function extractComponents(array $addr, string $displayName = ''): array
    {
        $province = $addr['state'] ?? $addr['region'] ?? '';
        $city = $addr['city'] ?? $addr['county'] ?? $addr['town'] ?? $addr['municipality'] ?? '';
        $district = $addr['city_district'] ?? $addr['district'] ?? $addr['subdistrict'] ?? $addr['municipality'] ?? '';
        $village = $addr['village'] ?? $addr['suburb'] ?? $addr['neighbourhood'] ?? $addr['hamlet'] ?? '';
        $postcode = preg_replace('/\D+/', '', (string) ($addr['postcode'] ?? ''));
        if (strlen($postcode) !== 5 && preg_match('/\b([1-9][0-9]{4})\b/', $displayName, $m)) {
            $postcode = $m[1];
        }

        if ($district && mb_strtolower($district) === mb_strtolower($city)) {
            $district = $addr['suburb'] ?? '';
        }

        return [
            'province' => trim((string) $province),
            'city' => trim((string) $city),
            'district' => trim((string) $district),
            'village' => trim((string) $village),
            'postcode' => strlen($postcode) === 5 ? $postcode : '',
        ];
    }

    /** Estimasi lokasi lewat IP publik sebagai fallback bila GPS browser tidak tersedia. */
    public function ip(Request $request): JsonResponse
    {
        $clientIp = $request->ip();
        $isPrivate = ! filter_var($clientIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        $ipSegment = $isPrivate ? '' : $clientIp;

        try {
            $res = Http::timeout(4)->get("http://ip-api.com/json/{$ipSegment}", [
                'fields' => 'status,city,regionName,country,lat,lon',
            ]);
            if ($res->ok() && $res->json('status') === 'success' && $res->json('lat') && $res->json('lon')) {
                $label = trim(($res->json('city') ?? '').', '.($res->json('regionName') ?? ''), ', ');

                return response()->json([
                    'ok' => true,
                    'lat' => (float) $res->json('lat'),
                    'lon' => (float) $res->json('lon'),
                    'label' => $label ?: 'Lokasi jaringan Anda',
                    'source' => 'ip',
                ]);
            }
        } catch (\Throwable) {
            // Coba provider cadangan
        }

        try {
            $res = Http::timeout(4)->get('https://ipwho.is/'.($isPrivate ? '' : $clientIp));
            if ($res->ok() && $res->json('success') && $res->json('latitude') && $res->json('longitude')) {
                $label = trim(($res->json('city') ?? '').', '.($res->json('region') ?? ''), ', ');

                return response()->json([
                    'ok' => true,
                    'lat' => (float) $res->json('latitude'),
                    'lon' => (float) $res->json('longitude'),
                    'label' => $label ?: 'Lokasi jaringan Anda',
                    'source' => 'ip',
                ]);
            }
        } catch (\Throwable) {
            // Fallback ke default Jakarta bila offline total
        }

        return response()->json([
            'ok' => true,
            'lat' => -6.175392,
            'lon' => 106.827153,
            'label' => 'Jakarta Pusat (Default)',
            'source' => 'default',
        ]);
    }

    public function provinces(): JsonResponse
    {
        $items = $this->fetchRegions('provinces.json', 'regions:provinces', self::FALLBACK_PROVINCES);

        return response()->json($items);
    }

    public function regencies(string $provinceId): JsonResponse
    {
        if (! preg_match('/^\d{2}$/', $provinceId)) {
            return response()->json([]);
        }

        return response()->json(
            $this->fetchRegions("regencies/{$provinceId}.json", "regions:regencies:{$provinceId}")
        );
    }

    public function districts(string $regencyId): JsonResponse
    {
        if (! preg_match('/^\d{4}$/', $regencyId)) {
            return response()->json([]);
        }

        return response()->json(
            $this->fetchRegions("districts/{$regencyId}.json", "regions:districts:{$regencyId}")
        );
    }

    public function villages(string $districtId): JsonResponse
    {
        if (! preg_match('/^\d{6,7}$/', $districtId)) {
            return response()->json([]);
        }

        return response()->json(
            $this->fetchRegions("villages/{$districtId}.json", "regions:villages:{$districtId}")
        );
    }

    private function fetchRegions(string $path, string $cacheKey, array $fallback = []): array
    {
        return Cache::remember($cacheKey, now()->addHours(24), function () use ($path, $fallback) {
            try {
                $res = Http::withHeaders(['User-Agent' => self::USER_AGENT])
                    ->timeout(6)
                    ->get(self::REGION_API_BASE.'/'.$path);

                if ($res->ok() && is_array($res->json()) && count($res->json()) > 0) {
                    return array_map(fn ($row) => [
                        'id' => (string) ($row['id'] ?? ''),
                        'name' => $this->formatRegionName((string) ($row['name'] ?? '')),
                    ], $res->json());
                }
            } catch (\Throwable) {
                // Gunakan fallback lokal jika jaringan offline
            }

            return array_map(fn ($row) => [
                'id' => (string) ($row['id'] ?? ''),
                'name' => $this->formatRegionName((string) ($row['name'] ?? '')),
            ], $fallback);
        });
    }

    private function formatRegionName(string $raw): string
    {
        $title = mb_convert_case(mb_strtolower(trim($raw)), MB_CASE_TITLE, 'UTF-8');

        return preg_replace_callback('/\b(Dki|Di|Nad|Ntb|Ntt)\b/u', fn ($m) => strtoupper($m[1]), $title);
    }
}
