<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Postcode lookup.
 *
 * 1. postcodes.io (free, always on): validates the postcode and returns
 *    town / county so the booking form can auto-fill them.
 * 2. Optional address list: if an Ideal Postcodes API key is saved in
 *    Admin > Settings > General, the full list of UK Royal Mail PAF
 *    addresses for the postcode is returned so the customer can pick one.
 *    postcodes.io itself does not publish house-level addresses.
 */
class PostcodeLookupController extends Controller
{
    public function lookup(Request $request): JsonResponse
    {
        $postcode = strtoupper(preg_replace('/\s+/', '', (string) $request->input('postcode', '')));
        if (!preg_match('/^[A-Z]{1,2}\d[A-Z\d]?\d[A-Z]{2}$/', $postcode)) {
            return response()->json(['success' => false, 'message' => 'Enter a valid UK postcode.'], 422);
        }

        $area = $this->postcodesIo($postcode);
        if (!$area) {
            return response()->json([
                'success' => false,
                'message' => 'Postcode not found. Please check it or enter your address manually.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => array_merge($area, ['addresses' => $this->addressList($postcode, $area)]),
        ]);
    }

    private function postcodesIo(string $postcode): ?array
    {
        return Cache::remember("postcode_lookup_{$postcode}", now()->addDay(), function () use ($postcode) {
            try {
                $r = Http::timeout(5)->get('https://api.postcodes.io/postcodes/' . $postcode);
                if ($r->successful() && is_array($res = $r->json('result'))) {
                    return [
                        'postcode' => $res['postcode'],
                        'town' => $res['post_town'] ?? $res['admin_district'] ?? null,
                        'county' => $res['admin_county'] ?? ($res['region'] ?? null),
                        'country' => $res['country'] ?? null,
                        'latitude' => $res['latitude'] ?? null,
                        'longitude' => $res['longitude'] ?? null,
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('postcodes.io lookup failed: ' . $e->getMessage());
            }
            return null;
        });
    }

    /**
     * Returns [] when no provider key is configured in admin settings.
     */
    private function addressList(string $postcode, array $area): array
    {
        $key = SiteSetting::getEncrypted('address_lookup_api_key');
        if (empty($key)) {
            return [];
        }

        return Cache::remember("postcode_addresses_{$postcode}", now()->addDay(), function () use ($postcode, $key, $area) {
            try {
                $r = Http::timeout(6)->get("https://api.ideal-postcodes.co.uk/v1/postcodes/{$postcode}", [
                    'api_key' => $key,
                ]);
                if (!$r->successful()) {
                    Log::warning('Ideal Postcodes error ' . $r->status() . ' for ' . $postcode);
                    return [];
                }

                return collect($r->json('result', []))->map(function ($a) use ($area) {
                    $line1 = trim((string) ($a['line_1'] ?? ''));
                    $line2 = trim(implode(', ', array_filter([$a['line_2'] ?? null, $a['line_3'] ?? null])));
                    $town = trim((string) ($a['post_town'] ?? '')) ?: ($area['town'] ?? '');

                    return [
                        'line1' => $line1,
                        'line2' => $line2,
                        'town' => $town,
                        'label' => implode(', ', array_filter([$line1, $line2, $town])),
                    ];
                })->filter(fn ($a) => $a['line1'] !== '')->values()->all();
            } catch (\Throwable $e) {
                Log::warning('Address provider lookup failed: ' . $e->getMessage());
                return [];
            }
        });
    }
}
