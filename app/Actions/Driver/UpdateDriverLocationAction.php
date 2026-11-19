<?php

declare(strict_types=1);

namespace App\Actions\Driver;

use App\Models\DeliveryTask;
use Illuminate\Support\Facades\Cache;

/**
 * Update driver's realtime coordinates, heading, and speed with high performance caching.
 */
class UpdateDriverLocationAction
{
    /**
     * @param  array{latitude: float|string, longitude: float|string, heading?: float|string|null, speed?: float|string|null}  $data
     * @return array<string, mixed>
     */
    public function execute(DeliveryTask $task, array $data): array
    {
        $payload = [
            'latitude' => (float) $data['latitude'],
            'longitude' => (float) $data['longitude'],
            'heading' => isset($data['heading']) ? (float) $data['heading'] : null,
            'speed' => isset($data['speed']) ? (float) $data['speed'] : null,
            'updated_at' => now()->toIso8601String(),
        ];

        // 1. High performance caching for <1ms live polling / retrieval
        $cacheKey = "delivery_task:{$task->id}:driver_location";
        Cache::put($cacheKey, $payload, now()->addMinutes(10));

        // 2. Persist in task delivery_location JSON attribute
        $currentLocation = $task->delivery_location ?? [];
        $currentLocation['driver_live_location'] = $payload;
        $task->update([
            'delivery_location' => $currentLocation,
        ]);

        return $payload;
    }
}

