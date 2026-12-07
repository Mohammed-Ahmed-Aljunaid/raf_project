<?php

declare(strict_types=1);

namespace App\Support;

/**
 * مساعد مركزي لتنسيق الإحداثيات الجغرافية الحقيقية وبناء روابط خرائط Google
 * (Pin Links & Multi-Stop Driving Routes) بدون أي قيم وهمية.
 */
final class GoogleMapsRouteHelper
{
    /**
     * تحويل قيمة الإحداثية إلى float حقيقي أو إرجاع null عند غيابها أو كونها 0.
     */
    public static function parseCoordinate(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $coordinate = (float) $value;

        return $coordinate !== 0.0 ? $coordinate : null;
    }

    /**
     * التحقق من وقوع الإحداثيات ضمن النطاق الجغرافي المعتمد للجمهورية اليمنية.
     */
    public static function isWithinYemenBounds(?float $lat, ?float $lng): bool
    {
        if ($lat === null || $lng === null) {
            return false;
        }

        return $lat >= 12.0 && $lat <= 19.0 && $lng >= 41.5 && $lng <= 54.5;
    }

    /**
     * توليد رابط نقطة مفردة (Pin) في خرائط Google للإحداثيات الحقيقية فقط.
     */
    public static function buildPinUrl(mixed $lat, mixed $lng): ?string
    {
        $parsedLat = self::parseCoordinate($lat);
        $parsedLng = self::parseCoordinate($lng);

        if ($parsedLat === null || $parsedLng === null) {
            return null;
        }

        return "https://maps.google.com/?q={$parsedLat},{$parsedLng}";
    }

    /**
     * بناء رابط مسار قيادة متعدد المحطات في خرائط Google من الإحداثيات الحقيقية المتوفرة فقط:
     * السائق (Origin) -> محطات الصيدليات النشطة (Waypoints) -> العميل (Destination).
     *
     * @param  array<int, array<string, mixed>>  $pickupStops
     */
    public static function buildRouteUrl(
        mixed $driverLat,
        mixed $driverLng,
        array $pickupStops,
        mixed $destLat,
        mixed $destLng,
    ): ?string {
        $dLat = self::parseCoordinate($driverLat);
        $dLng = self::parseCoordinate($driverLng);
        $cLat = self::parseCoordinate($destLat);
        $cLng = self::parseCoordinate($destLng);

        if ($cLat === null || $cLng === null) {
            return null;
        }

        $locatedStops = collect($pickupStops)
            ->map(function (array $stop): ?array {
                $sLat = self::parseCoordinate($stop['latitude'] ?? $stop['lat'] ?? null);
                $sLng = self::parseCoordinate($stop['longitude'] ?? $stop['lng'] ?? null);
                if ($sLat === null || $sLng === null) {
                    return null;
                }

                return [
                    'lat' => $sLat,
                    'lng' => $sLng,
                    'coord' => "{$sLat},{$sLng}",
                    'status' => (string) ($stop['status'] ?? 'pending'),
                ];
            })
            ->filter()
            ->values();

        $activeStops = $locatedStops
            ->filter(fn (array $s) => ! in_array($s['status'], ['completed', 'picked_up'], true))
            ->values();

        $destination = "{$cLat},{$cLng}";

        if ($dLat !== null && $dLng !== null) {
            $origin = "{$dLat},{$dLng}";
            $orderedStops = self::orderStopsForRoute($dLat, $dLng, $activeStops->all(), $cLat, $cLng);
            $waypoints = collect($orderedStops)->pluck('coord')->implode('|');
        } elseif ($locatedStops->isNotEmpty()) {
            $sourceStops = $activeStops->isNotEmpty() ? $activeStops : $locatedStops;
            $firstStop = $sourceStops->first();
            $origin = $firstStop['coord'];
            $remainingOrdered = self::orderStopsForRoute(
                (float) $firstStop['lat'],
                (float) $firstStop['lng'],
                $sourceStops->slice(1)->values()->all(),
                $cLat,
                $cLng,
            );
            $waypoints = collect($remainingOrdered)->pluck('coord')->implode('|');
        } else {
            return null;
        }

        $url = "https://www.google.com/maps/dir/?api=1&travelmode=driving&origin={$origin}&destination={$destination}";

        if ($waypoints !== '') {
            $url .= "&waypoints={$waypoints}";
        }

        return $url;
    }

    /**
     * ترتيب محطات الاستلام حسب أقصر سلسلة جغرافية نحو الوجهة مع إزالة التكرارات المتلاصقة (< 30م)
     * لمنع تداخل المسارات والخطوط الزائدة في خرائط Google.
     *
     * @param  array<int, array{lat: float, lng: float, coord: string, status: string}>  $stops
     * @return array<int, array{lat: float, lng: float, coord: string, status: string}>
     */
    public static function orderStopsForRoute(
        float $startLat,
        float $startLng,
        array $stops,
        ?float $destLat = null,
        ?float $destLng = null,
        float $duplicateThresholdKm = 0.03,
    ): array {
        $unique = [];

        foreach ($stops as $stop) {
            $lat = (float) $stop['lat'];
            $lng = (float) $stop['lng'];

            if (self::distanceKm($startLat, $startLng, $lat, $lng) <= $duplicateThresholdKm) {
                continue;
            }
            if ($destLat !== null && $destLng !== null
                && self::distanceKm($destLat, $destLng, $lat, $lng) <= $duplicateThresholdKm) {
                continue;
            }

            $isDup = false;
            foreach ($unique as $kept) {
                if (self::distanceKm((float) $kept['lat'], (float) $kept['lng'], $lat, $lng) <= $duplicateThresholdKm) {
                    $isDup = true;
                    break;
                }
            }
            if (! $isDup) {
                $unique[] = $stop;
            }
        }

        $count = count($unique);
        if ($count <= 1) {
            return $unique;
        }

        if ($count <= 6) {
            return self::findShortestStopChain($startLat, $startLng, $unique, $destLat, $destLng);
        }

        $ordered = [];
        $remaining = $unique;
        $curLat = $startLat;
        $curLng = $startLng;

        while ($remaining !== []) {
            $bestIdx = 0;
            $bestDist = PHP_FLOAT_MAX;

            foreach ($remaining as $idx => $candidate) {
                $d = self::distanceKm($curLat, $curLng, (float) $candidate['lat'], (float) $candidate['lng']);
                if ($d + 1e-6 < $bestDist) {
                    $bestDist = $d;
                    $bestIdx = $idx;
                }
            }

            $chosen = $remaining[$bestIdx];
            $ordered[] = $chosen;
            $curLat = (float) $chosen['lat'];
            $curLng = (float) $chosen['lng'];
            array_splice($remaining, $bestIdx, 1);
        }

        return $ordered;
    }

    /**
     * المسافة الجغرافية التقريبية بالكيلومتر باستخدام صيغة هافرساين.
     */
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($dLng / 2) ** 2);

        return 2 * $earthRadiusKm * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * @param  array<int, array{lat: float, lng: float, coord: string, status: string}>  $stops
     * @return array<int, array{lat: float, lng: float, coord: string, status: string}>
     */
    private static function findShortestStopChain(
        float $startLat,
        float $startLng,
        array $stops,
        ?float $destLat,
        ?float $destLng,
    ): array {
        $bestOrder = $stops;
        $bestDist = PHP_FLOAT_MAX;
        $n = count($stops);
        $used = array_fill(0, $n, false);
        $current = [];

        $dfs = static function (float $curLat, float $curLng, float $accDist) use (
            &$dfs,
            &$used,
            &$current,
            &$bestOrder,
            &$bestDist,
            $stops,
            $n,
            $destLat,
            $destLng,
        ): void {
            if ($accDist >= $bestDist) {
                return;
            }

            if (count($current) === $n) {
                $tail = ($destLat !== null && $destLng !== null)
                    ? self::distanceKm($curLat, $curLng, $destLat, $destLng)
                    : 0.0;
                $total = $accDist + $tail;
                if ($total + 1e-6 < $bestDist) {
                    $bestDist = $total;
                    $bestOrder = $current;
                }

                return;
            }

            for ($i = 0; $i < $n; $i++) {
                if ($used[$i]) {
                    continue;
                }
                $used[$i] = true;
                $s = $stops[$i];
                $current[] = $s;
                $step = self::distanceKm($curLat, $curLng, (float) $s['lat'], (float) $s['lng']);
                $dfs((float) $s['lat'], (float) $s['lng'], $accDist + $step);
                array_pop($current);
                $used[$i] = false;
            }
        };

        $dfs($startLat, $startLng, 0.0);

        return $bestOrder;
    }
}

